<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-02 (1/8): layout CMP-21 + tabel produk CMP-14.
 * FR-PROD-01, FR-PROD-03 #1: Admin Ecommerce melihat produk, kategori, jenis,
 * harga, Stok Tersedia (hanya-baca), status, dan aksi. Endpoint JSON lama
 * tetap membalas JSON lewat content negotiation.
 */
class AdminProdukPageTest extends TestCase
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

    public function test_halaman_produk_admin_merender_view_dengan_layout_admin(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertViewIs('admin.produk.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Admin Ecommerce')
            ->assertSee('Katalog operasional')
            ->assertSee('Kelola Produk & Varian')
            ->assertSee('Tambah Produk');
    }

    public function test_daftar_produk_json_tetap_dikembalikan_saat_diminta_json(): void
    {
        $this->produk(['nama' => 'Tas Rotan']);

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/produk')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Tas Rotan');
    }

    public function test_tabel_produk_menampilkan_kolom_wajib_dan_stok_tersedia_hanya_baca(): void
    {
        $custom = $this->produk([
            'nama' => 'Tas Rotan Custom',
            'tipe' => 'custom',
            'is_aktif' => true,
            'sla_hari' => 7,
        ]);
        $custom->variants()->create([
            'sku' => 'TAS-C-1',
            'harga' => 15000,
            'berat' => 500,
            'moq' => 2,
            'stok_fisik' => 10,
            'stok_direservasi' => 2,
        ]);
        $custom->variants()->create([
            'sku' => 'TAS-C-2',
            'harga' => 18500,
            'berat' => 500,
            'moq' => 2,
            'stok_fisik' => 5,
            'stok_direservasi' => 0,
        ]);

        $jadi = $this->produk([
            'nama' => 'Totebag Kanvas',
            'category_id' => $this->kategori('Totebag')->id,
            'is_aktif' => false,
        ]);
        $jadi->variants()->create([
            'sku' => 'TOTE-1',
            'harga' => 32000,
            'berat' => 400,
            'moq' => 1,
            'stok_fisik' => 0,
            'stok_direservasi' => 0,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('Nama')
            ->assertSee('Kategori')
            ->assertSee('Jenis')
            ->assertSee('Harga')
            ->assertSee('Stok Tersedia')
            ->assertSee('Status')
            ->assertSee('Aksi')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('Totebag Kanvas')
            ->assertSee('Tas')
            ->assertSee('Totebag')
            ->assertSee('Custom')
            ->assertSee('Produk Jadi')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 18.500')
            ->assertSee('Rp 32.000')
            ->assertSee('13 pcs')
            ->assertSee('0 pcs')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertSee('aria-label="Lihat Tas Rotan Custom"', false)
            ->assertSee('aria-label="Ubah Tas Rotan Custom"', false)
            ->assertSee('aria-label="Hapus Tas Rotan Custom"', false)
            ->assertDontSee('name="stok_fisik"', false)
            ->assertDontSee('name="stok_direservasi"', false);
    }

    public function test_sidebar_admin_memakai_rail_72px_menu_ecommerce_dan_tombol_keluar(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('w-[72px]', false)
            ->assertSee('aria-label="Navigasi Admin Ecommerce"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('produk.index').'"', false)
            ->assertSee('href="'.route('template.index').'"', false)
            ->assertSee('href="'.route('validasi.index').'"', false)
            ->assertSee('href="'.route('admin.pesanan.index').'"', false)
            ->assertSee('href="'.route('admin.permohonan-pembatalan.index').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Keluar')
            ->assertDontSee('Stok Gudang')
            ->assertDontSee('Purchase Order');
    }

    public function test_layout_admin_punya_topbar_dan_drawer_mobile(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-admin-topbar', false)
            ->assertSee('Admin Ecommerce')
            ->assertSee('Produk & Varian')
            ->assertSee('data-admin-drawer-toggle', false)
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('data-admin-drawer', false)
            ->assertSee('aria-label="Menu navigasi admin"', false)
            ->assertSee('data-admin-drawer-close', false);
    }

    public function test_halaman_produk_kosong_menampilkan_empty_state_dengan_aksi_tambah(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('Belum ada produk')
            ->assertSee('Tambahkan produk pertama untuk mulai mengisi katalog.')
            ->assertSee('Tambah Produk');
    }

    public function test_modul_skrip_admin_terpasang_di_app_js(): void
    {
        $this->assertFileExists(resource_path('js/admin.js'));
        $this->assertStringContainsString("import './admin';", file_get_contents(resource_path('js/app.js')));
        $this->assertStringContainsString('data-admin-drawer-toggle', file_get_contents(resource_path('js/admin.js')));
    }
}
