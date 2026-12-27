<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-ADM-E-02 (2/8): form tambah / ubah produk S-ADM-E-02.
 * FR-PROD-01, FR-CDSN-07: field produk, kategori, jenis, gambar JPG/PNG
 * maks 2 MB, SLA untuk custom, dan tanpa input stok. Submit HTML kembali ke
 * tabel dengan toast; endpoint JSON lama tetap membalas JSON.
 */
class AdminProdukFormTest extends TestCase
{
    use RefreshDatabase;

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
            'nama' => 'Tas Rotan',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'jadi',
            'harga_dasar' => 150000,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function dataForm(array $ganti = []): array
    {
        return array_merge([
            'category_id' => $this->kategori()->id,
            'nama' => 'Tas Rotan',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'jadi',
            'harga_dasar' => 150000,
            'is_aktif' => '1',
        ], $ganti);
    }

    public function test_halaman_tambah_produk_menampilkan_form_dan_pilihan_kategori(): void
    {
        $this->kategori('Tas');
        $this->kategori('Totebag');

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/create')
            ->assertOk()
            ->assertViewIs('admin.produk.form')
            ->assertSee('data-admin-layout', false)
            ->assertSee('Tambah Produk')
            ->assertSee('name="nama"', false)
            ->assertSee('name="deskripsi"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="tipe"', false)
            ->assertSee('name="harga_dasar"', false)
            ->assertSee('name="gambar[]"', false)
            ->assertSee('name="is_aktif"', false)
            ->assertSee('name="sla_hari"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('action="'.route('produk.store').'"', false)
            ->assertSee('data-form-produk', false)
            ->assertSee('data-custom-fields', false)
            ->assertSee('data-field-error="nama"', false)
            ->assertSee('data-field-error="category_id"', false)
            ->assertSee('Tas')
            ->assertSee('Totebag')
            ->assertSee('Produk Jadi')
            ->assertSee('Custom')
            ->assertSee('SLA')
            ->assertSee('Kelola Template Desain')
            ->assertDontSee('name="stok_fisik"', false)
            ->assertDontSee('name="stok_direservasi"', false);
    }

    public function test_halaman_ubah_produk_mengisi_data_produk_yang_ada(): void
    {
        $produk = $this->produk();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id.'/edit')
            ->assertOk()
            ->assertViewIs('admin.produk.form')
            ->assertSee('Ubah Produk')
            ->assertSee('action="'.route('produk.update', $produk->id).'"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="PUT"', false)
            ->assertSee('value="Tas Rotan"', false)
            ->assertSee('Tas anyaman rotan')
            ->assertSee('value="150000"', false);
    }

    public function test_form_produk_custom_menampilkan_sla_dan_status_kelengkapan_template(): void
    {
        $custom = $this->produk([
            'nama' => 'Tas Rotan Custom',
            'tipe' => 'custom',
            'sla_hari' => 7,
            'is_aktif' => false,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$custom->id.'/edit')
            ->assertOk()
            ->assertSee('data-custom-fields', false)
            ->assertSee('value="7"', false)
            ->assertSee('Belum ada template aktif')
            ->assertSee('Produk custom belum bisa diaktifkan sampai template desain aktif tersedia');

        Template::create([
            'product_id' => $custom->id,
            'nama' => 'Template Tas Rotan',
            'file' => 'template/tas-rotan.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'is_aktif' => true,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$custom->id.'/edit')
            ->assertOk()
            ->assertSee('Template aktif: Template Tas Rotan');
    }

    public function test_tombol_tambah_dan_ubah_di_tabel_menaut_ke_halaman_form(): void
    {
        $produk = $this->produk();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('href="'.route('produk.create').'"', false)
            ->assertSee('href="'.route('produk.edit', $produk->id).'"', false);
    }

    public function test_admin_menambah_produk_lewat_form_html_mengarahkan_ke_daftar_dan_menyimpan(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->post('/admin/produk', $this->dataForm());

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('success', 'Produk berhasil ditambahkan');

        $this->assertDatabaseHas('products', [
            'nama' => 'Tas Rotan',
            'tipe' => 'jadi',
            'is_aktif' => true,
        ]);
    }

    public function test_form_html_menerima_unggahan_gambar_produk(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->adminEcommerce())
            ->post('/admin/produk', $this->dataForm([
                'gambar' => [UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')],
            ]));

        $response->assertRedirect(route('produk.index'));

        $produk = Product::sole();
        $this->assertNotNull($produk->gambar);
        Storage::disk('public')->assertExists($produk->gambar);
    }

    public function test_form_tambah_produk_menolak_input_tidak_valid_dengan_redirect_dan_error_field(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.create'))
            ->post('/admin/produk', []);

        $response
            ->assertRedirect(route('produk.create'))
            ->assertSessionHasErrors(['category_id', 'nama', 'deskripsi', 'tipe', 'harga_dasar']);

        $this->assertSame(0, Product::count());
    }

    public function test_admin_mengubah_produk_lewat_form_html_mengarahkan_ke_daftar_dan_menyimpan(): void
    {
        $produk = $this->produk();

        $response = $this->actingAs($this->adminEcommerce())
            ->put('/admin/produk/'.$produk->id, $this->dataForm([
                'nama' => 'Tas Rotan Besar',
                'harga_dasar' => 175000,
                'is_aktif' => '0',
            ]));

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('success', 'Produk berhasil diubah');

        $this->assertDatabaseHas('products', [
            'id' => $produk->id,
            'nama' => 'Tas Rotan Besar',
            'harga_dasar' => 175000,
            'is_aktif' => false,
        ]);
    }

    public function test_form_produk_custom_tanpa_template_kembali_dengan_pesan_kelengkapan(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.create'))
            ->post('/admin/produk', $this->dataForm([
                'nama' => 'Tas Rotan Custom',
                'tipe' => 'custom',
                'sla_hari' => 7,
                'is_aktif' => '1',
            ]));

        $response
            ->assertRedirect(route('produk.create'))
            ->assertSessionHasErrors([
                'is_aktif' => 'Produk custom belum lengkap: template desain',
            ]);

        $this->assertSame(0, Product::count());
    }

    public function test_halaman_ubah_produk_tidak_ditemukan_dijawab_404_untuk_browser(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/999/edit')
            ->assertNotFound();
    }

    public function test_modul_skrip_admin_menangani_form_produk(): void
    {
        $isi = file_get_contents(resource_path('js/admin.js'));

        $this->assertStringContainsString('data-form-produk', $isi);
        $this->assertStringContainsString('data-custom-fields', $isi);
    }
}
