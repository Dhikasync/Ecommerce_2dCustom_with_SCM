<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Interaksi S-KTLG-02 step 2: swatch varian CMP-04 memperbarui harga, stok,
 * MOQ, dan status CTA tanpa reload halaman; thumbnail galeri mengganti foto
 * utama. Server menyediakan hook data-* dan detail-produk.js mengikatnya.
 */
class KatalogDetailInteraksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_swatch_varian_punya_hook_harga_stok_moq_dan_ikon_cek(): void
    {
        $produk = $this->produk();
        $this->varian($produk, [
            'sku' => 'TOTE-M',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'harga' => 25000,
            'moq' => 4,
            'stok_fisik' => 10,
            'stok_direservasi' => 3,
        ]);
        $this->varian($produk, [
            'sku' => 'TOTE-S',
            'ukuran' => 'S',
            'warna' => 'Ivory',
            'harga' => 15000,
            'moq' => 3,
            'stok_fisik' => 5,
        ]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $input = $xpath->query('//input[@data-varian-produk]');

        $this->assertSame(2, $input->length);

        $pertama = $input->item(0);
        $this->assertSame('25000', $pertama->getAttribute('data-harga'));
        $this->assertSame('4', $pertama->getAttribute('data-moq'));
        $this->assertSame('7', $pertama->getAttribute('data-stok-tersedia'));

        $pill = $xpath->query('following-sibling::span[1]', $pertama)->item(0);
        $this->assertNotNull($pill);
        $this->assertStringContainsString('peer-checked:ring-2', $pill->getAttribute('class'));

        $ikonCek = $xpath->query('.//i[@data-lucide="check"]', $pill)->item(0);
        $this->assertNotNull($ikonCek);
        $this->assertStringContainsString('ikon-cek', $ikonCek->getAttribute('class'));
    }

    public function test_varian_stok_habis_tidak_bisa_dipilih_dan_berlabel_stok_habis(): void
    {
        $produk = $this->produk();
        $this->varian($produk, [
            'sku' => 'TOTE-HABIS',
            'ukuran' => 'L',
            'stok_fisik' => 2,
            'stok_direservasi' => 2,
        ]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $input = $xpath->query('//input[@data-varian-produk]')->item(0);

        $this->assertNotNull($input);
        $this->assertTrue($input->hasAttribute('disabled'));
        $this->assertStringContainsString('Stok habis', $input->getAttribute('aria-label'));

        $pill = $xpath->query('following-sibling::span[1]', $input)->item(0);
        $this->assertNotNull($pill);
        $this->assertStringContainsString('line-through', $pill->getAttribute('class'));
    }

    public function test_cta_awal_nonaktif_dan_semua_varian_habis_menampilkan_stok_habis(): void
    {
        $tersedia = $this->produk(['nama' => 'Tote Bag Tersedia']);
        $this->varian($tersedia, ['sku' => 'ADA', 'stok_fisik' => 5]);

        $this->get("/katalog/{$tersedia->id}")
            ->assertOk()
            ->assertSee('data-cta-produk', false)
            ->assertSee('data-label-aktif="Tambah ke Keranjang"', false)
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('disabled', false);

        $habis = $this->produk(['nama' => 'Tote Bag Habis']);
        $this->varian($habis, ['sku' => 'NOL', 'stok_fisik' => 0]);

        $html = $this->get("/katalog/{$habis->id}")->assertOk()->getContent();
        $xpath = $this->xpath($html);
        $cta = $xpath->query('//button[@data-cta-produk]')->item(0);

        $this->assertNotNull($cta);
        $this->assertTrue($cta->hasAttribute('disabled'));
        $this->assertStringContainsString('Stok Habis', $cta->textContent);
    }

    public function test_harga_stok_dan_moq_punya_hook_untuk_pembaruan_tanpa_reload(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1', 'harga' => 25000, 'moq' => 4, 'stok_fisik' => 7]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $harga = $xpath->query('//*[@data-harga-produk]')->item(0);
        $this->assertNotNull($harga);
        $this->assertSame('polite', $harga->getAttribute('aria-live'));

        $this->assertNotNull($xpath->query('//*[@data-moq-produk]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-stok-tersedia]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-chip-stok]')->item(0));
    }

    public function test_galeri_thumbnail_punya_status_aktif_dan_url_gambar(): void
    {
        $produk = $this->produk(['gambar' => 'produk/utama.jpg']);
        $produk->images()->create(['gambar' => 'produk/kedua.jpg', 'urutan' => 2]);
        $produk->images()->create(['gambar' => 'produk/ketiga.jpg', 'urutan' => 1]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $thumbnail = $xpath->query('//button[@data-galeri-thumbnail]');

        $this->assertSame(3, $thumbnail->length);
        $this->assertSame('true', $thumbnail->item(0)->getAttribute('aria-pressed'));
        $this->assertStringContainsString('border-maroon', $thumbnail->item(0)->getAttribute('class'));
        $this->assertSame('false', $thumbnail->item(1)->getAttribute('aria-pressed'));
        $this->assertStringContainsString('border-border', $thumbnail->item(1)->getAttribute('class'));
        $this->assertStringEndsWith('/storage/produk/ketiga.jpg', $thumbnail->item(1)->getAttribute('data-gambar-url'));
    }

    public function test_detail_memuat_skrip_interaksi_varian_dan_galeri(): void
    {
        $berkas = resource_path('js/detail-produk.js');

        $this->assertFileExists($berkas);
        $this->assertStringContainsString("import './detail-produk';", file_get_contents(resource_path('js/app.js')));

        $js = file_get_contents($berkas);

        $this->assertStringContainsString('[data-detail-produk]', $js);
        $this->assertStringContainsString('[data-varian-produk]', $js);
        $this->assertStringContainsString('[data-harga-produk]', $js);
        $this->assertStringContainsString('[data-moq-produk]', $js);
        $this->assertStringContainsString('[data-stok-tersedia]', $js);
        $this->assertStringContainsString('[data-cta-produk]', $js);
        $this->assertStringContainsString('dataset.harga', $js);
        $this->assertStringContainsString('dataset.moq', $js);
        $this->assertStringContainsString('dataset.stokTersedia', $js);
        $this->assertStringContainsString("toLocaleString('id-ID')", $js);
        $this->assertStringContainsString('kurangiGerakan', $js);
        $this->assertStringContainsString('duration: 0.2', $js);
        $this->assertStringContainsString('[data-galeri-thumbnail]', $js);
        $this->assertStringContainsString('[data-galeri-utama]', $js);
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
        ], $ganti));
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
