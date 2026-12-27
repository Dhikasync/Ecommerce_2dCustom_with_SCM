<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\ProductImage;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-02 (6/8): halaman detail produk admin (aksi `Lihat` / ikon eye).
 * FR-PROD-01, FR-PROD-03, FR-CDSN-01, FR-CDSN-06: Admin Ecommerce melihat
 * informasi produk, galeri, varian (stok hanya-baca), SLA, dan template
 * desain untuk produk custom tanpa bisa mengubah stok dari halaman ini.
 */
class AdminProdukDetailTest extends TestCase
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

    public function test_halaman_detail_produk_menampilkan_informasi_varian_dan_template_hanya_baca(): void
    {
        $produk = $this->produk([
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas custom anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
            'gambar' => 'produk/utama.jpg',
        ]);

        ProductImage::create([
            'product_id' => $produk->id,
            'gambar' => 'produk/galeri.jpg',
            'urutan' => 1,
        ]);

        $produk->variants()->create([
            'sku' => 'TAS-C-1',
            'ukuran' => '30x40',
            'warna' => 'Hitam',
            'ketebalan' => '2 mm',
            'harga' => 175000,
            'berat' => 500,
            'moq' => 2,
            'stok_fisik' => 10,
            'stok_direservasi' => 3,
        ]);

        Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Tas Rotan',
            'file' => 'template/tas-rotan.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'area_x' => 50,
            'area_y' => 40,
            'area_lebar' => 300,
            'area_tinggi' => 200,
            'is_aktif' => true,
        ]);

        Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Bebas',
            'file' => 'template/bebas.png',
            'lebar_kanvas' => 1000,
            'tinggi_kanvas' => 700,
            'is_aktif' => false,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id)
            ->assertOk()
            ->assertViewIs('admin.produk.detail')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-halaman-detail-produk', false)
            ->assertSee('Detail Produk')
            ->assertSee('Kembali ke Daftar Produk')
            ->assertSee('href="'.route('produk.index').'"', false)
            ->assertSee('href="'.route('produk.edit', $produk->id).'"', false)
            ->assertSee('Ubah Produk')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('Tas custom anyaman rotan')
            ->assertSee('Tas')
            ->assertSee('Custom')
            ->assertSee('Rp 150.000')
            ->assertSee('Aktif')
            ->assertSee('7 hari kerja')
            ->assertSee('Template aktif: Template Tas Rotan')
            ->assertSee('produk/utama.jpg')
            ->assertSee('produk/galeri.jpg')
            ->assertSee('data-tabel-varian-detail', false)
            ->assertSee('TAS-C-1')
            ->assertSee('30x40')
            ->assertSee('Hitam')
            ->assertSee('2 mm')
            ->assertSee('Rp 175.000')
            ->assertSee('500 g')
            ->assertSee('2 pcs')
            ->assertSee('7 pcs')
            ->assertSee('data-bagian-template-produk', false)
            ->assertSee('Template Tas Rotan')
            ->assertSee('800 x 600')
            ->assertSee('50, 40 (300 x 200)')
            ->assertSee('Template Bebas')
            ->assertSee('1000 x 700')
            ->assertSee('Tidak dibatasi')
            ->assertSee('Nonaktif')
            ->assertSee('href="'.route('template.index').'"', false)
            ->assertDontSee('name="stok_fisik"', false)
            ->assertDontSee('name="stok_direservasi"', false);
    }

    public function test_halaman_detail_produk_custom_menampilkan_state_kosong(): void
    {
        $produk = $this->produk([
            'nama' => 'Tas Rotan Custom',
            'tipe' => 'custom',
            'is_aktif' => false,
            'sla_hari' => null,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id)
            ->assertOk()
            ->assertSee('Nonaktif')
            ->assertSee('Belum diatur')
            ->assertSee('Belum ada template aktif')
            ->assertSee('Belum ada gambar')
            ->assertSee('data-varian-kosong', false)
            ->assertSee('Belum ada varian')
            ->assertSee('data-template-produk-kosong', false)
            ->assertSee('Belum ada template desain');
    }

    public function test_halaman_detail_produk_jadi_tidak_menampilkan_seksi_custom(): void
    {
        $produk = $this->produk([
            'nama' => 'Totebag Kanvas',
            'tipe' => 'jadi',
            'is_aktif' => true,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id)
            ->assertOk()
            ->assertSee('Totebag Kanvas')
            ->assertSee('Produk Jadi')
            ->assertSee('Aktif')
            ->assertDontSee('data-bagian-custom', false)
            ->assertDontSee('data-bagian-template-produk', false);
    }

    public function test_halaman_detail_produk_tidak_ditemukan_dijawab_404_untuk_browser(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/999')
            ->assertNotFound();
    }

    public function test_halaman_detail_produk_hanya_bisa_dibuka_admin_ecommerce(): void
    {
        $produk = $this->produk();

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get('/admin/produk/'.$produk->id)
                ->assertForbidden();
        }
    }

    public function test_tombol_lihat_di_tabel_produk_menaut_ke_halaman_detail(): void
    {
        $produk = $this->produk(['nama' => 'Tas Rotan']);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('href="'.route('produk.show', $produk->id).'"', false)
            ->assertSee('aria-label="Lihat Tas Rotan"', false);
    }
}
