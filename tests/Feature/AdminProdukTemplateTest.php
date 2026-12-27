<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-ADM-E-02 (5/8): kelola template desain lewat halaman admin.
 * FR-CDSN-01, UC-15, NFR-FIL-02: tabel template + form (kanvas, batas area
 * kustomisasi, produk custom, berkas PNG/JPG/SVG maks 10 MB). Endpoint JSON
 * lama tetap membalas JSON lewat content negotiation.
 */
class AdminProdukTemplateTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_FORMAT = 'Format file template harus PNG, JPG, atau SVG';

    private const PESAN_MASIH_DIPAKAI = 'Template masih dipakai desain User. Nonaktifkan saja, jangan dihapus';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function kategori(string $nama = 'Tas'): Category
    {
        return Category::firstOrCreate(['nama' => $nama]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produk(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->kategori()->id,
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => false,
            'sla_hari' => 7,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function template(Product $produk, array $ganti = []): Template
    {
        return Template::create(array_merge([
            'product_id' => $produk->id,
            'nama' => 'Template Paper Bag',
            'file' => 'template/lama.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'area_x' => 50,
            'area_y' => 40,
            'area_lebar' => 300,
            'area_tinggi' => 200,
            'is_aktif' => true,
        ], $ganti));
    }

    private function desain(Template $template): Design
    {
        return Design::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'template_id' => $template->id,
            'data_desain' => ['elemen' => [['tipe' => 'teks', 'isi' => 'Halo']]],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'draft',
            'versi' => 1,
        ]);
    }

    /** GD tidak terpasang; berkas palsu hanya melaporkan ukuran dan MIME. */
    private function berkas(string $nama = 'template.png', int $kb = 200): UploadedFile
    {
        $mime = match (pathinfo($nama, PATHINFO_EXTENSION)) {
            'svg' => 'image/svg+xml',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            default => 'text/plain',
        };

        return UploadedFile::fake()->create($nama, $kb, $mime);
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function dataTemplate(Product $produk, array $ganti = []): array
    {
        return array_merge([
            'product_id' => $produk->id,
            'nama' => 'Template Paper Bag',
            'file' => $this->berkas(),
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'area_x' => 50,
            'area_y' => 40,
            'area_lebar' => 300,
            'area_tinggi' => 200,
        ], $ganti);
    }

    public function test_halaman_template_menampilkan_tabel_form_dan_produk_custom(): void
    {
        $custom = $this->produk(['nama' => 'Tas Rotan Custom']);
        $this->produk([
            'nama' => 'Tote Bag Jadi',
            'tipe' => 'jadi',
            'sla_hari' => null,
        ]);
        $template = $this->template($custom);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/template')
            ->assertOk()
            ->assertViewIs('admin.template.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Kelola Template Desain')
            ->assertSee('data-tabel-template', false)
            ->assertSee('data-baris-template="'.$template->id.'"', false)
            ->assertSee('Template Paper Bag')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('800 x 600')
            ->assertSee('50, 40 (300 x 200)')
            ->assertSee('Aktif')
            ->assertSee('aria-label="Ubah Template Paper Bag"', false)
            ->assertSee('aria-label="Hapus Template Paper Bag"', false)
            ->assertSee('data-template-ubah="'.$template->id.'"', false)
            ->assertSee('data-form-ubah-template="'.$template->id.'"', false)
            ->assertSee('data-terbuka="false"', false)
            ->assertSee('action="'.route('template.update', $template->id).'"', false)
            ->assertSee('data-form-hapus-template', false)
            ->assertSee('action="'.route('template.destroy', $template->id).'"', false)
            ->assertSee('data-dialog-hapus-template', false)
            ->assertSee('Hapus template ini?')
            ->assertSee('Ya, Hapus Template')
            ->assertSee('data-form-template="tambah"', false)
            ->assertSee('action="'.route('template.store').'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="nama"', false)
            ->assertSee('name="product_id"', false)
            ->assertSee('name="file"', false)
            ->assertSee('accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml"', false)
            ->assertSee('name="lebar_kanvas"', false)
            ->assertSee('name="tinggi_kanvas"', false)
            ->assertSee('name="area_x"', false)
            ->assertSee('name="area_y"', false)
            ->assertSee('name="area_lebar"', false)
            ->assertSee('name="area_tinggi"', false)
            ->assertSee('name="is_aktif"', false)
            ->assertSee('Produk Custom')
            ->assertSee('Format PNG, JPG, atau SVG, maksimal 10 MB.')
            ->assertSee('Simpan Template')
            ->assertDontSee('Tote Bag Jadi');
    }

    public function test_halaman_template_menampilkan_empty_state_dan_area_tidak_dibatasi(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->get('/admin/template')
            ->assertOk()
            ->assertSee('data-template-kosong', false)
            ->assertSee('Belum ada template desain')
            ->assertSee('Tambahkan template pertama untuk mulai mengatur kanvas produk custom.');

        $template = $this->template($this->produk(), [
            'nama' => 'Template Lama',
            'area_x' => null,
            'area_y' => null,
            'area_lebar' => null,
            'area_tinggi' => null,
            'is_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->get('/admin/template')
            ->assertOk()
            ->assertDontSee('data-template-kosong', false)
            ->assertSee('data-baris-template="'.$template->id.'"', false)
            ->assertSee('Template Lama')
            ->assertSee('Nonaktif')
            ->assertSee('Tidak dibatasi');
    }

    public function test_halaman_template_hanya_bisa_dibuka_admin_ecommerce(): void
    {
        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get('/admin/template')
                ->assertForbidden();
        }
    }

    public function test_admin_menambah_template_lewat_form_html_mengarahkan_ke_halaman_template_dan_menyimpan(): void
    {
        $produk = $this->produk();

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('template.index'))
            ->post('/admin/template', $this->dataTemplate($produk));

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHas('success', 'Template berhasil ditambahkan');

        $template = Template::sole();

        $this->assertSame($produk->id, $template->product_id);
        $this->assertSame('Template Paper Bag', $template->nama);
        $this->assertSame(800, $template->lebar_kanvas);
        $this->assertSame(600, $template->tinggi_kanvas);
        $this->assertSame(50, $template->area_x);
        $this->assertSame(300, $template->area_lebar);
        $this->assertStringStartsWith('template/', $template->file);
        Storage::disk('public')->assertExists($template->file);
    }

    public function test_form_tambah_template_gagal_validasi_menampilkan_error_field_dan_isian_lama(): void
    {
        $admin = $this->adminEcommerce();
        $produk = $this->produk();

        $response = $this->actingAs($admin)
            ->from(route('template.index'))
            ->post('/admin/template', [
                'product_id' => $produk->id,
                'nama' => '',
                'file' => $this->berkas(),
                'lebar_kanvas' => 900,
                'tinggi_kanvas' => 600,
            ]);

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHasErrors(['nama']);

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/template')
            ->assertOk()
            ->assertSee('data-form-template="tambah"', false)
            ->assertSee('data-field-error="nama"', false)
            ->assertSee('Nama wajib diisi')
            ->assertSee('value="900"', false);

        $this->assertSame(0, Template::count());
    }

    public function test_form_tambah_template_format_tidak_didukung_menampilkan_error_field_lewat_html(): void
    {
        $admin = $this->adminEcommerce();
        $produk = $this->produk();

        $response = $this->actingAs($admin)
            ->from(route('template.index'))
            ->post('/admin/template', $this->dataTemplate($produk, [
                'file' => $this->berkas('template.pdf'),
            ]));

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHasErrors(['file' => self::PESAN_FORMAT]);

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/template')
            ->assertOk()
            ->assertSee('data-form-template="tambah"', false)
            ->assertSee('data-field-error="file"', false)
            ->assertSee(self::PESAN_FORMAT);

        $this->assertSame(0, Template::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_mengubah_template_lewat_form_html_dan_tidak_mengubah_desain_lama(): void
    {
        $produk = $this->produk();
        $template = $this->template($produk);
        $desain = $this->desain($template);

        Storage::disk('public')->put('template/lama.png', 'isi lama');
        Storage::disk('public')->put('desain/preview.png', 'preview');

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('template.index'))
            ->post('/admin/template/'.$template->id, [
                '_method' => 'PUT',
                '_template_id' => $template->id,
                'product_id' => $produk->id,
                'nama' => 'Template Baru',
                'file' => $this->berkas('baru.png'),
                'lebar_kanvas' => 1000,
                'tinggi_kanvas' => 700,
                'area_x' => 10,
                'area_y' => 10,
                'area_lebar' => 400,
                'area_tinggi' => 300,
            ]);

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHas('success', 'Template berhasil diubah');

        $template->refresh();
        $desain->refresh();

        $this->assertSame('Template Baru', $template->nama);
        $this->assertSame(1000, $template->lebar_kanvas);
        $this->assertSame(700, $template->tinggi_kanvas);
        $this->assertStringEndsWith('.png', $template->file);
        $this->assertNotSame('template/lama.png', $template->file);
        Storage::disk('public')->assertExists($template->file);

        // FR-CDSN-01 #3: desain lama dan berkas lama tetap seperti semula.
        $this->assertEquals(['elemen' => [['tipe' => 'teks', 'isi' => 'Halo']]], $desain->data_desain);
        $this->assertSame('desain/preview.png', $desain->preview_gambar);
        $this->assertSame(1, $desain->versi);
        $this->assertSame($template->id, $desain->template_id);
        Storage::disk('public')->assertExists('template/lama.png');
        Storage::disk('public')->assertExists('desain/preview.png');
    }

    public function test_form_ubah_template_gagal_validasi_kembali_dengan_form_terbuka(): void
    {
        $template = $this->template($this->produk());
        $admin = $this->adminEcommerce();

        $response = $this->actingAs($admin)
            ->from(route('template.index'))
            ->put('/admin/template/'.$template->id, [
                '_template_id' => $template->id,
                'product_id' => $template->product_id,
                'nama' => '',
                'lebar_kanvas' => 800,
                'tinggi_kanvas' => 600,
            ]);

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHasErrors(['nama']);

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/template')
            ->assertOk()
            ->assertSee('data-form-ubah-template="'.$template->id.'"', false)
            ->assertSee('data-terbuka="true"', false)
            ->assertSee('Nama wajib diisi');

        $this->assertSame('Template Paper Bag', $template->refresh()->nama);
    }

    public function test_admin_menghapus_template_lewat_form_html_mengarahkan_ke_halaman_template_dan_menghapus(): void
    {
        $template = $this->template($this->produk());
        Storage::disk('public')->put('template/lama.png', 'isi lama');

        $response = $this->actingAs($this->adminEcommerce())
            ->delete('/admin/template/'.$template->id);

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHas('success', 'Template berhasil dihapus');

        $this->assertSame(0, Template::count());
        Storage::disk('public')->assertMissing('template/lama.png');
    }

    public function test_hapus_template_yang_masih_dipakai_lewat_form_html_ditolak_dengan_pesan_dokumen(): void
    {
        $template = $this->template($this->produk());
        $this->desain($template);
        Storage::disk('public')->put('template/lama.png', 'isi lama');

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('template.index'))
            ->delete('/admin/template/'.$template->id);

        $response
            ->assertRedirect(route('template.index'))
            ->assertSessionHas('error', self::PESAN_MASIH_DIPAKAI);

        $this->assertSame(1, Template::count());
        Storage::disk('public')->assertExists('template/lama.png');
    }

    public function test_modul_skrip_admin_menangani_halaman_template(): void
    {
        $isi = file_get_contents(resource_path('js/admin.js'));

        $this->assertStringContainsString('data-template-ubah', $isi);
        $this->assertStringContainsString('data-tutup-ubah-template', $isi);
        $this->assertStringContainsString('data-form-hapus-template', $isi);
        $this->assertStringContainsString('data-dialog-hapus-template', $isi);
    }
}
