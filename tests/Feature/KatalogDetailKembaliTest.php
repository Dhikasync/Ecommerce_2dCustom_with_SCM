<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Permintaan pengguna: halaman detail produk punya tombol `Kembali ke Katalog`
 * yang jelas di atas breadcrumb, dengan ikon `arrow-left` dan target 44 px.
 */
class KatalogDetailKembaliTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_produk_menampilkan_tombol_kembali_ke_katalog(): void
    {
        $produk = $this->produk();

        $xpath = $this->xpath($this->get('/katalog/'.$produk->id)->assertOk()->getContent());

        $kembali = $xpath->query('//a[@data-kembali-katalog]')->item(0);
        $this->assertNotNull($kembali);
        $this->assertSame(route('home'), $kembali->getAttribute('href'));
        $this->assertStringContainsString('Kembali ke Katalog', $kembali->textContent);
        $this->assertStringContainsString('min-h-[44px]', $kembali->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="arrow-left"]', $kembali)->item(0));

        // Tombol kembali muncul sebelum breadcrumb.
        $posisiKembali = strpos($this->get('/katalog/'.$produk->id)->getContent(), 'data-kembali-katalog');
        $posisiBreadcrumb = strpos($this->get('/katalog/'.$produk->id)->getContent(), 'aria-label="Breadcrumb"');
        $this->assertNotFalse($posisiKembali);
        $this->assertNotFalse($posisiBreadcrumb);
        $this->assertLessThan($posisiBreadcrumb, $posisiKembali);
    }

    public function test_detail_produk_custom_juga_menampilkan_tombol_kembali(): void
    {
        $produk = $this->produk(['nama' => 'Tas Custom', 'tipe' => 'custom', 'sla_hari' => 5]);

        $this->get('/katalog/'.$produk->id)
            ->assertOk()
            ->assertSee('data-kembali-katalog', false)
            ->assertSee('Kembali ke Katalog')
            ->assertSee('data-lucide="arrow-left"', false);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produk(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag Kanvas',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ], $ganti));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
