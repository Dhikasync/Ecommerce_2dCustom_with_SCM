<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-02 (8/8): poles UI & state.
 * - CMP-11 skeleton tabel untuk daftar produk, template, dan detail.
 * - Tombol memproses CMP-01: nonaktif, label `Memproses...` + ikon loader-circle.
 * - Aksesibilitas: hint + error tertaut ke field, dialog konfirmasi punya
 *   aria-labelledby + aria-describedby, tabel berada di region berlabel.
 */
class AdminProdukPolishTest extends TestCase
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
        $data = array_merge([
            'category_id' => $this->kategori()->id,
            'nama' => 'Tas Rotan',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'jadi',
            'harga_dasar' => 150000,
        ], $ganti);

        if (($data['tipe'] ?? null) === 'custom' && ! array_key_exists('sla_hari', $data)) {
            $data['sla_hari'] = 7;
        }

        return Product::create($data);
    }

    private function templateUntuk(Product $produk): Template
    {
        return Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Tas',
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'is_aktif' => true,
        ]);
    }

    public function test_komponen_skeleton_menyediakan_varian_tabel(): void
    {
        $html = view('components.skeleton', [
            'type' => 'tabel',
            'jumlah' => 3,
            'label' => 'Memuat daftar produk',
        ])->render();

        $this->assertStringContainsString('data-skeleton-tabel', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('aria-label="Memuat daftar produk"', $html);
        $this->assertSame(3, substr_count($html, 'data-skeleton-baris-tabel'));
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    public function test_halaman_produk_menyertakan_skeleton_tabel_dan_region_tabel(): void
    {
        $this->produk();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-produk-skeleton', false)
            ->assertSee('data-skeleton-tabel', false)
            ->assertSee('aria-label="Memuat daftar produk"', false)
            ->assertSee('data-tabel-produk-wrapper', false)
            ->assertSee('role="region"', false)
            ->assertSee('aria-label="Tabel daftar produk"', false)
            ->assertSee('tabindex="0"', false);
    }

    public function test_halaman_template_menyertakan_skeleton_tabel_dan_region_tabel(): void
    {
        $produk = $this->produk(['tipe' => 'custom', 'nama' => 'Tas Custom']);
        $this->templateUntuk($produk);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/template')
            ->assertOk()
            ->assertSee('data-template-skeleton', false)
            ->assertSee('data-skeleton-tabel', false)
            ->assertSee('aria-label="Memuat daftar template"', false)
            ->assertSee('data-tabel-template-wrapper', false)
            ->assertSee('aria-label="Tabel daftar template"', false);
    }

    public function test_halaman_detail_menyertakan_region_tabel_berlabel(): void
    {
        $produk = $this->produk(['tipe' => 'custom', 'nama' => 'Tas Custom']);
        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);
        $this->templateUntuk($produk);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id)
            ->assertOk()
            ->assertSee('aria-label="Tabel varian produk"', false)
            ->assertSee('aria-label="Tabel template produk"', false);
    }

    public function test_tombol_simpan_admin_memakai_status_memproses_dengan_loader(): void
    {
        $produk = $this->produk();
        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);
        $this->templateUntuk($this->produk(['tipe' => 'custom', 'nama' => 'Tas Custom']));

        $admin = $this->adminEcommerce();

        foreach ([
            route('produk.index'),
            route('produk.create'),
            route('produk.edit', $produk->id),
            route('template.index'),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('data-button-idle', false)
                ->assertSee('data-button-loading', false)
                ->assertSee('Memproses...')
                ->assertSee('loader-circle');
        }
    }

    public function test_input_select_textarea_menautkan_hint_dan_error(): void
    {
        $input = view('components.ui.input', [
            'label' => 'Harga Dasar',
            'name' => 'harga_dasar',
            'hint' => 'Isi angka',
            'error' => 'Harga dasar wajib diisi',
        ])->render();

        $this->assertStringContainsString('aria-invalid="true"', $input);
        $this->assertStringContainsString('aria-describedby="harga_dasar-hint harga_dasar-error"', $input);

        $tanpaError = view('components.ui.input', [
            'label' => 'Nama',
            'name' => 'nama',
            'hint' => 'Nama produk',
        ])->render();

        $this->assertStringContainsString('aria-describedby="nama-hint"', $tanpaError);
        $this->assertStringNotContainsString('aria-invalid', $tanpaError);

        $select = view('components.ui.select', [
            'label' => 'Kategori',
            'name' => 'category_id',
            'options' => ['1' => 'Tas'],
            'hint' => 'Pilih kategori',
            'error' => 'Kategori wajib dipilih',
        ])->render();

        $this->assertStringContainsString('aria-describedby="category_id-hint category_id-error"', $select);

        $textarea = view('components.ui.textarea', [
            'label' => 'Deskripsi',
            'name' => 'deskripsi',
            'hint' => 'Ceritakan produk',
            'error' => 'Deskripsi wajib diisi',
        ])->render();

        $this->assertStringContainsString('aria-describedby="deskripsi-hint deskripsi-error"', $textarea);
    }

    public function test_dialog_konfirmasi_menautkan_judul_dan_deskripsi(): void
    {
        $produk = $this->produk();
        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);
        $this->templateUntuk($this->produk(['tipe' => 'custom', 'nama' => 'Tas Custom']));

        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('aria-describedby="deskripsi-hapus-produk"', false)
            ->assertSee('id="deskripsi-hapus-produk"', false)
            ->assertSee('aria-describedby="deskripsi-hapus-kategori"', false)
            ->assertSee('id="deskripsi-hapus-kategori"', false);

        $this->actingAs($admin)
            ->get('/admin/produk/'.$produk->id.'/edit')
            ->assertOk()
            ->assertSee('aria-describedby="deskripsi-hapus-varian"', false)
            ->assertSee('id="deskripsi-hapus-varian"', false);

        $this->actingAs($admin)
            ->get('/admin/template')
            ->assertOk()
            ->assertSee('aria-describedby="deskripsi-hapus-template"', false)
            ->assertSee('id="deskripsi-hapus-template"', false);
    }

    public function test_halaman_galat_validasi_menandai_field_tidak_valid_dan_ringkasan_error(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->from(route('produk.create'))
            ->followingRedirects()
            ->post('/admin/produk', [])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Periksa kembali isian form.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="harga_dasar-hint harga_dasar-error"', false);
    }

    public function test_field_admin_tidak_menghapus_focus_ring_global(): void
    {
        $input = view('components.ui.input', [
            'label' => 'Nama',
            'name' => 'nama',
        ])->render();
        $select = view('components.ui.select', [
            'label' => 'Kategori',
            'name' => 'category_id',
            'options' => ['1' => 'Tas'],
        ])->render();
        $textarea = view('components.ui.textarea', [
            'label' => 'Deskripsi',
            'name' => 'deskripsi',
        ])->render();

        foreach ([$input, $select, $textarea] as $html) {
            $this->assertStringNotContainsString('focus:outline-none', $html);
            $this->assertStringContainsString('focus:border-maroon', $html);
        }

        $produk = $this->produk();
        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);

        $login = $this->get('/admin/login')->assertOk()->getContent();
        $this->assertStringNotContainsString('focus:outline-none', $login);

        $admin = $this->adminEcommerce();

        foreach ([
            route('produk.index'),
            route('produk.create'),
            route('produk.edit', $produk->id),
            route('template.index'),
        ] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

            $this->assertStringNotContainsString('focus:outline-none', $html, "Halaman {$url} tidak boleh menghapus focus ring global");
        }
    }

    public function test_breadcrumb_admin_menampilkan_ampersand_sekali_escape(): void
    {
        $this->produk();

        $html = $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Produk &amp; Varian', $html);
        $this->assertStringNotContainsString('Produk &amp;amp; Varian', $html);
    }

    public function test_modul_skrip_admin_menangani_skeleton_tabel_memproses_dan_fokus_galat(): void
    {
        $isi = file_get_contents(resource_path('js/admin.js'));

        foreach ([
            'data-produk-skeleton',
            'data-template-skeleton',
            'data-tabel-produk-wrapper',
            'data-tabel-template-wrapper',
            'data-button-idle',
            'data-button-loading',
            'Memproses...',
            '[aria-invalid="true"]',
            'fokusGalatPertama',
            'kurangiGerakan()',
        ] as $penanda) {
            $this->assertStringContainsString($penanda, $isi, "admin.js harus memuat {$penanda}");
        }
    }
}
