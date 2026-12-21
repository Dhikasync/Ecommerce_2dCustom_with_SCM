<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-KTLG-02 step 3: quantity stepper CMP-03 dan penegakan MOQ per varian
 * (FR-PROD-03, C-PRD-03). Tombol minus tertahan di MOQ, plus tertahan di
 * Stok Tersedia, input manual di bawah MOQ dikoreksi dan diberi peringatan.
 */
class KatalogDetailStepperTest extends TestCase
{
    use RefreshDatabase;

    public function test_stepper_jumlah_punya_label_tombol_44px_dan_input_number(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1', 'harga' => 25000, 'moq' => 3, 'stok_fisik' => 5]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $label = $xpath->query('//label[@for="jumlah-produk"]')->item(0);
        $this->assertNotNull($label);
        $this->assertStringContainsString('Jumlah', $label->textContent);

        $input = $xpath->query('//input[@data-jumlah-produk]')->item(0);
        $this->assertNotNull($input);
        $this->assertSame('number', $input->getAttribute('type'));
        $this->assertSame('jumlah-produk', $input->getAttribute('id'));
        $this->assertSame('3', $input->getAttribute('value'));
        $this->assertSame('3', $input->getAttribute('min'));
        $this->assertSame('5', $input->getAttribute('max'));
        $this->assertSame('numeric', $input->getAttribute('inputmode'));
        $this->assertSame('peringatan-moq', $input->getAttribute('aria-describedby'));

        $kurang = $xpath->query('//button[@data-jumlah-kurang]')->item(0);
        $tambah = $xpath->query('//button[@data-jumlah-tambah]')->item(0);
        $this->assertNotNull($kurang);
        $this->assertNotNull($tambah);
        $this->assertSame('button', $kurang->getAttribute('type'));
        $this->assertSame('Kurangi jumlah', $kurang->getAttribute('aria-label'));
        $this->assertSame('Tambah jumlah', $tambah->getAttribute('aria-label'));
        $this->assertStringContainsString('h-11', $kurang->getAttribute('class'));
        $this->assertStringContainsString('w-11', $kurang->getAttribute('class'));
        $this->assertTrue($kurang->hasAttribute('disabled'));
        $this->assertFalse($tambah->hasAttribute('disabled'));

        $this->assertNotNull($xpath->query('.//i[@data-lucide="minus"]', $kurang)->item(0));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="plus"]', $tambah)->item(0));
    }

    public function test_stepper_memakai_moq_terkecil_dan_stok_total_sebagai_batas_awal(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'A', 'moq' => 4, 'stok_fisik' => 10]);
        $this->varian($produk, ['sku' => 'B', 'moq' => 3, 'stok_fisik' => 5]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $input = $xpath->query('//input[@data-jumlah-produk]')->item(0);

        $this->assertSame('3', $input->getAttribute('value'));
        $this->assertSame('3', $input->getAttribute('min'));
        $this->assertSame('15', $input->getAttribute('max'));
    }

    public function test_tombol_minus_nonaktif_di_moq_dan_plus_nonaktif_di_stok(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'PAS', 'moq' => 5, 'stok_fisik' => 5]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $this->assertTrue($xpath->query('//button[@data-jumlah-kurang]')->item(0)->hasAttribute('disabled'));
        $this->assertTrue($xpath->query('//button[@data-jumlah-tambah]')->item(0)->hasAttribute('disabled'));
    }

    public function test_peringatan_moq_tampil_terhubung_dan_berisi_teks_dokumen(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1', 'moq' => 3, 'stok_fisik' => 5]);

        $html = $this->get("/katalog/{$produk->id}")->assertOk()->getContent();
        $xpath = $this->xpath($html);

        $peringatan = $xpath->query('//*[@data-peringatan-moq]')->item(0);
        $this->assertNotNull($peringatan);
        $this->assertSame('peringatan-moq', $peringatan->getAttribute('id'));
        $this->assertSame('alert', $peringatan->getAttribute('role'));
        $this->assertTrue($peringatan->hasAttribute('hidden'));
        $this->assertStringContainsString('Minimal pemesanan untuk varian ini adalah 3 pcs', $peringatan->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="triangle-alert"]', $peringatan)->item(0));
    }

    public function test_skrip_stepper_menegakkan_moq_stok_dan_status_cta(): void
    {
        $js = file_get_contents(resource_path('js/detail-produk.js'));

        $this->assertStringContainsString('[data-jumlah-produk]', $js);
        $this->assertStringContainsString('[data-jumlah-kurang]', $js);
        $this->assertStringContainsString('[data-jumlah-tambah]', $js);
        $this->assertStringContainsString('[data-peringatan-moq]', $js);
        $this->assertStringContainsString('Minimal pemesanan untuk varian ini adalah', $js);
        $this->assertStringContainsString('Math.min', $js);
        $this->assertStringContainsString('Math.max', $js);
        $this->assertStringContainsString('inputJumlah.min', $js);
        $this->assertStringContainsString('inputJumlah.max', $js);
        $this->assertStringContainsString('tombolKurang.disabled', $js);
        $this->assertStringContainsString('tombolTambah.disabled', $js);
        $this->assertStringContainsString('jumlah < moqAktif', $js);
        $this->assertStringContainsString("aturCta('nonaktif')", $js);
        $this->assertStringContainsString("aturCta('habis')", $js);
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
