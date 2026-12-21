<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-KTLG-02 Detail Produk, FR-KTLG-02, FR-CDSN-06, FR-PROD-03, UC-13.
 *
 * Step 1: `/katalog/{id}` (route `katalog.show`) membalas JSON untuk permintaan
 * JSON dan merender halaman Blade detail untuk browser. Isi dasar: breadcrumb,
 * nama, rating, harga, MOQ, galeri, varian, stok, SLA custom, CTA, dan 404.
 * Interaksi swatch/stepper/keranjang/tabs menyusul di step berikutnya.
 */
class KatalogDetailStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_produk_merender_halaman_blade_dengan_chrome_storefront(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Kanvas']);

        $this->get("/katalog/{$produk->id}")
            ->assertOk()
            ->assertViewIs('storefront.katalog.show')
            ->assertSee('data-storefront-header', false)
            ->assertSee('data-storefront-footer', false)
            ->assertSee('Lewati ke konten utama')
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Beranda')
            ->assertSee('Tote Bag Kanvas');
    }

    public function test_detail_menampilkan_galeri_deskripsi_harga_moq_varian_dan_stok(): void
    {
        $produk = $this->produk([
            'nama' => 'Tote Bag Kanvas',
            'deskripsi' => 'Tas kanvas tebal untuk belanja harian',
            'gambar' => 'produk/utama.jpg',
        ]);
        $produk->images()->create(['gambar' => 'produk/kedua.jpg', 'urutan' => 2]);
        $produk->images()->create(['gambar' => 'produk/ketiga.jpg', 'urutan' => 1]);

        $this->varian($produk, [
            'sku' => 'TOTE-M-HTM',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 25000,
            'moq' => 4,
            'stok_fisik' => 10,
            'stok_direservasi' => 3,
        ]);
        $this->varian($produk, [
            'sku' => 'TOTE-S-IVR',
            'ukuran' => 'S',
            'warna' => 'Ivory',
            'ketebalan' => '10 oz',
            'harga' => 15000,
            'moq' => 3,
            'stok_fisik' => 5,
        ]);

        $html = $this->get("/katalog/{$produk->id}")->assertOk()->getContent();

        $this->assertStringContainsString('Tas kanvas tebal untuk belanja harian', $html);
        $this->assertStringContainsString('Tas', $html);
        $this->assertStringContainsString('Mulai Rp 15.000', $html);
        $this->assertStringContainsString('MOQ 3 pcs', $html);
        $this->assertStringContainsString('Hitam', $html);
        $this->assertStringContainsString('Ivory', $html);
        $this->assertStringContainsString('12 oz', $html);
        $this->assertStringContainsString('Stok Tersedia', $html);
        $this->assertStringContainsString('data-stok-tersedia="12"', $html);

        $this->assertStringContainsString('data-galeri-utama', $html);
        $this->assertStringContainsString('data-galeri-thumbnail', $html);
        $this->assertStringContainsString('/storage/produk/utama.jpg', $html);
        $this->assertStringContainsString('/storage/produk/ketiga.jpg', $html);
        $this->assertStringContainsString('/storage/produk/kedua.jpg', $html);
    }

    public function test_detail_produk_custom_menampilkan_sla_dan_cta_kustomisasi(): void
    {
        $produk = $this->produk([
            'nama' => 'Paper Bag Custom',
            'tipe' => 'custom',
            'sla_hari' => 3,
        ]);
        $this->varian($produk, ['sku' => 'PBC-1', 'harga' => 17500, 'moq' => 10, 'stok_fisik' => 20]);

        $this->get("/katalog/{$produk->id}")
            ->assertOk()
            ->assertSee('Estimasi Waktu Produksi: 3 hari kerja setelah status desain Disetujui DAN status pembayaran Lunas')
            ->assertSee('Kustomisasi Desain')
            ->assertSee('data-lucide="clock"', false);
    }

    public function test_detail_produk_jadi_menampilkan_cta_tambah_ke_keranjang(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Kanvas']);
        $this->varian($produk, ['sku' => 'TOTE-1', 'stok_fisik' => 5]);

        $this->get("/katalog/{$produk->id}")
            ->assertOk()
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('data-lucide="shopping-cart"', false)
            ->assertDontSee('Kustomisasi Desain');
    }

    public function test_detail_produk_tidak_ditemukan_merender_halaman_404_dengan_aksi_kembali(): void
    {
        $nonaktif = $this->produk(['is_aktif' => false]);

        foreach (['/katalog/999999', "/katalog/{$nonaktif->id}", '/katalog/bukan-angka'] as $url) {
            $this->get($url)
                ->assertNotFound()
                ->assertViewIs('storefront.katalog.tidak-ditemukan')
                ->assertSee('Produk tidak ditemukan')
                ->assertSee('Kembali ke Katalog')
                ->assertSee('href="'.route('home').'"', false);
        }
    }

    public function test_detail_tanpa_foto_menampilkan_placeholder_gambar(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Polos']);

        $html = $this->get("/katalog/{$produk->id}")->assertOk()->getContent();

        $this->assertStringContainsString('data-gambar-kosong', $html);
        $this->assertStringContainsString('Gambar produk tidak tersedia', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_detail_json_tetap_tersedia_dan_membawa_sla(): void
    {
        $produk = $this->produk([
            'nama' => 'Paper Bag Custom',
            'tipe' => 'custom',
            'sla_hari' => 3,
        ]);
        $this->varian($produk, ['sku' => 'PBC-1', 'harga' => 17500, 'moq' => 10]);

        $this->getJson("/katalog/{$produk->id}")
            ->assertOk()
            ->assertJsonPath('data.nama', 'Paper Bag Custom')
            ->assertJsonPath('data.is_custom', true)
            ->assertJsonPath('data.sla_hari', 3)
            ->assertJsonPath('data.harga_mulai', 17500);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produk(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(Product $produk, array $ganti = []): void
    {
        $produk->variants()->create(array_merge([
            'sku' => 'TOTE-1',
            'harga' => 50000,
            'berat' => 250,
            'moq' => 1,
        ], $ganti));
    }
}
