<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Review;
use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-KTLG-02 step 5: tab CMP-13 (Deskripsi / Detail / Pengiriman) di bawah fold
 * dan bagian ulasan FR-ORDR-05 (nama User, rating, komentar, tanda diedit).
 */
class KatalogDetailTabsUlasanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tab_cmp13_menampilkan_deskripsi_detail_dan_pengiriman(): void
    {
        $produk = $this->produk();
        $this->varian($produk);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $this->assertNotNull($xpath->query('//*[@data-tabs]')->item(0));
        $this->assertNotNull($xpath->query('//*[@role="tablist"]')->item(0));

        $tab = $xpath->query('//button[@role="tab"]');
        $this->assertSame(3, $tab->length);
        $this->assertSame('Deskripsi', trim($tab->item(0)->textContent));
        $this->assertSame('Detail', trim($tab->item(1)->textContent));
        $this->assertSame('Pengiriman', trim($tab->item(2)->textContent));

        $this->assertSame('true', $tab->item(0)->getAttribute('aria-selected'));
        $this->assertSame('0', $tab->item(0)->getAttribute('tabindex'));
        $this->assertStringContainsString('border-maroon', $tab->item(0)->getAttribute('class'));
        $this->assertStringContainsString('min-h-[44px]', $tab->item(0)->getAttribute('class'));
        $this->assertStringContainsString('px-4', $tab->item(0)->getAttribute('class'));

        $this->assertSame('false', $tab->item(1)->getAttribute('aria-selected'));
        $this->assertSame('-1', $tab->item(1)->getAttribute('tabindex'));
        $this->assertStringContainsString('border-transparent', $tab->item(1)->getAttribute('class'));

        $panel = $xpath->query('//*[@role="tabpanel"]');
        $this->assertSame(3, $panel->length);
        $this->assertSame($tab->item(0)->getAttribute('aria-controls'), $panel->item(0)->getAttribute('id'));
        $this->assertSame($tab->item(0)->getAttribute('id'), $panel->item(0)->getAttribute('aria-labelledby'));
        $this->assertFalse($panel->item(0)->hasAttribute('hidden'));
        $this->assertTrue($panel->item(1)->hasAttribute('hidden'));
        $this->assertTrue($panel->item(2)->hasAttribute('hidden'));
    }

    public function test_tab_detail_menampilkan_kategori_jenis_dan_spesifikasi_varian(): void
    {
        $produk = $this->produk(['tipe' => 'custom', 'sla_hari' => 3]);
        $this->varian($produk, [
            'sku' => 'TOTE-M',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '2 mm',
            'berat' => 250,
            'moq' => 4,
        ]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $panel = $xpath->query('//*[@data-tab-panel="detail"]')->item(0);

        $this->assertNotNull($panel);
        $teks = $panel->textContent;

        $this->assertStringContainsString('Kategori', $teks);
        $this->assertStringContainsString('Tas', $teks);
        $this->assertStringContainsString('Jenis Produk', $teks);
        $this->assertStringContainsString('Produk Custom', $teks);
        $this->assertStringContainsString('SKU', $teks);
        $this->assertStringContainsString('TOTE-M', $teks);
        $this->assertStringContainsString('Ukuran', $teks);
        $this->assertStringContainsString('Hitam', $teks);
        $this->assertStringContainsString('2 mm', $teks);
        $this->assertStringContainsString('250 gram', $teks);
        $this->assertStringContainsString('MOQ', $teks);
        $this->assertStringContainsString('4 pcs', $teks);
    }

    public function test_tab_pengiriman_menampilkan_alamat_asal_dan_cara_ongkir_dihitung(): void
    {
        $produk = $this->produk();
        $this->varian($produk);

        ShopSetting::forceCreate([
            'alamat_jalan' => 'Jl. Sumur Bandung No. 1',
            'kode_lokasi' => '4816',
            'label_lokasi' => 'Sumur Bandung, Bandung',
        ]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $panel = $xpath->query('//*[@data-tab-panel="pengiriman"]')->item(0);

        $this->assertNotNull($panel);
        $this->assertStringContainsString('Jl. Sumur Bandung No. 1', $panel->textContent);
        $this->assertStringContainsString('Sumur Bandung, Bandung', $panel->textContent);
        $this->assertStringContainsString(
            'Ongkir dihitung saat checkout berdasarkan berat total, alamat tujuan, dan layanan kurir yang dipilih.',
            $panel->textContent
        );
    }

    public function test_tab_pengiriman_tetap_tampil_tanpa_alamat_asal_toko(): void
    {
        $produk = $this->produk();
        $this->varian($produk);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $panel = $xpath->query('//*[@data-tab-panel="pengiriman"]')->item(0);

        $this->assertNotNull($panel);
        $this->assertStringContainsString(
            'Ongkir dihitung saat checkout berdasarkan berat total, alamat tujuan, dan layanan kurir yang dipilih.',
            $panel->textContent
        );
    }

    public function test_tab_deskripsi_kosong_memakai_empty_state_cmp10(): void
    {
        $produk = $this->produk(['deskripsi' => '']);
        $this->varian($produk);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $panel = $xpath->query('//*[@data-tab-panel="deskripsi"]')->item(0);

        $this->assertNotNull($panel);
        $this->assertNotNull($xpath->query('.//*[@data-empty-state-illustration]', $panel)->item(0));
        $this->assertStringContainsString('Belum ada deskripsi untuk produk ini', $panel->textContent);
    }

    public function test_ulasan_tampil_dengan_nama_rating_komentar_dan_tanda_diedit(): void
    {
        $produk = $this->produk();
        $this->varian($produk);
        $this->ulasan($produk, 'Andhi', 4, 'Jahitannya rapi dan bahan tebal.', true);
        $this->ulasan($produk, 'Sari', 5, 'Mantap, cepat sampai.', false);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $seksi = $xpath->query('//*[@data-ulasan]')->item(0);

        $this->assertNotNull($seksi);
        $teks = $seksi->textContent;

        $this->assertStringContainsString('Ulasan', $teks);
        $this->assertStringContainsString('Andhi', $teks);
        $this->assertStringContainsString('Sari', $teks);
        $this->assertStringContainsString('Jahitannya rapi dan bahan tebal.', $teks);
        $this->assertStringContainsString('Mantap, cepat sampai.', $teks);

        $this->assertNotNull($xpath->query('.//*[@aria-label="Rating 4 dari 5"]', $seksi)->item(0));
        $this->assertNotNull($xpath->query('.//*[@aria-label="Rating 5 dari 5"]', $seksi)->item(0));

        $daftar = $xpath->query('.//*[@data-ulasan-item]', $seksi);
        $this->assertSame(2, $daftar->length);

        $diedit = null;
        $tidakDiedit = null;

        foreach ($daftar as $item) {
            if (str_contains($item->textContent, 'Andhi')) {
                $diedit = $item->textContent;
            }

            if (str_contains($item->textContent, 'Sari')) {
                $tidakDiedit = $item->textContent;
            }
        }

        $this->assertNotNull($diedit);
        $this->assertNotNull($tidakDiedit);
        $this->assertStringContainsString('Diedit', $diedit);
        $this->assertStringNotContainsString('Diedit', $tidakDiedit);
    }

    public function test_ulasan_kosong_menampilkan_pesan_belum_ada_ulasan(): void
    {
        $produk = $this->produk();
        $this->varian($produk);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $seksi = $xpath->query('//*[@data-ulasan]')->item(0);

        $this->assertNotNull($seksi);
        $this->assertStringContainsString('Belum ada ulasan untuk produk ini', $seksi->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-ulasan-item]', $seksi)->length);
    }

    public function test_skrip_tabs_cmp13_tersedia_dan_diimpor(): void
    {
        $berkas = resource_path('js/tabs.js');
        $this->assertFileExists($berkas);
        $this->assertStringContainsString("import './tabs';", file_get_contents(resource_path('js/app.js')));

        $js = file_get_contents($berkas);

        $this->assertStringContainsString('[data-tabs]', $js);
        $this->assertStringContainsString('[data-tab]', $js);
        $this->assertStringContainsString('[data-tab-panel]', $js);
        $this->assertStringContainsString('aria-selected', $js);
        $this->assertStringContainsString('ArrowRight', $js);
        $this->assertStringContainsString('ArrowLeft', $js);
        $this->assertStringContainsString('Home', $js);
        $this->assertStringContainsString('End', $js);
        $this->assertStringContainsString('hidden', $js);
        $this->assertStringContainsString('kurangiGerakan', $js);
        $this->assertStringContainsString('duration: 0.2', $js);
        $this->assertStringNotContainsString('window.location.reload', $js);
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
            'stok_fisik' => 5,
        ], $ganti));
    }

    private function ulasan(
        Product $produk,
        string $nama,
        int $rating,
        string $komentar,
        bool $diedit
    ): void {
        $user = User::factory()->create(['name' => $nama]);

        $pesanan = Order::create([
            'user_id' => $user->id,
            'nomor_pesanan' => 'INV-'.uniqid(),
            'status' => 'selesai',
            'subtotal_barang' => 50000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'total' => 50000,
            'nama_penerima' => $nama,
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Contoh 1',
        ]);

        $item = OrderItem::create([
            'order_id' => $pesanan->id,
            'nama_produk' => $produk->nama,
            'sku' => 'TOTE-1',
            'quantity' => 1,
            'harga_satuan' => 50000,
        ]);

        Review::create([
            'user_id' => $user->id,
            'product_id' => $produk->id,
            'order_item_id' => $item->id,
            'rating' => $rating,
            'komentar' => $komentar,
            'is_edited' => $diedit,
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument;
        $sebelum = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return new \DOMXPath($dom);
    }
}
