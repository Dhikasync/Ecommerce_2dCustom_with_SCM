<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CMP-19 Header Storefront: indikator menu aktif mengikuti halaman/filter
 * yang sedang dibuka, bukan hardcode di Katalog.
 */
class StorefrontHeaderNavigasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_aktif_di_halaman_utama_tanpa_filter(): void
    {
        $xpath = $this->xpath($this->get('/')->assertOk()->getContent());

        $this->assertMenuAktif($xpath, 'Beranda');
        $this->assertMenuTidakAktif($xpath, 'Katalog');
        $this->assertMenuTidakAktif($xpath, 'Kustom');
    }

    public function test_kustom_aktif_saat_filter_jenis_custom(): void
    {
        $xpath = $this->xpath($this->get('/?jenis=custom')->assertOk()->getContent());

        $this->assertMenuAktif($xpath, 'Kustom');
        $this->assertMenuTidakAktif($xpath, 'Beranda');
        $this->assertMenuTidakAktif($xpath, 'Katalog');
    }

    public function test_katalog_aktif_saat_filter_katalog_lain(): void
    {
        $xpath = $this->xpath($this->get('/?q=tas')->assertOk()->getContent());

        $this->assertMenuAktif($xpath, 'Katalog');
        $this->assertMenuTidakAktif($xpath, 'Beranda');
        $this->assertMenuTidakAktif($xpath, 'Kustom');
    }

    public function test_katalog_aktif_di_halaman_detail_produk(): void
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag Kanvas',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ]);

        $xpath = $this->xpath($this->get('/katalog/'.$produk->id)->assertOk()->getContent());

        $this->assertMenuAktif($xpath, 'Katalog');
        $this->assertMenuTidakAktif($xpath, 'Beranda');
        $this->assertMenuTidakAktif($xpath, 'Kustom');
    }

    public function test_drawer_mobile_mengikuti_menu_aktif_yang_sama(): void
    {
        $xpath = $this->xpath($this->get('/?jenis=custom')->assertOk()->getContent());

        $aktif = $xpath->query('//nav[@aria-label="Navigasi mobile"]//a[@aria-current="page"]');
        $this->assertSame(1, $aktif->length);
        $this->assertStringContainsString('Kustom', $aktif->item(0)->textContent);
    }

    private function assertMenuAktif(\DOMXPath $xpath, string $label): void
    {
        $tautan = $this->menuDesktop($xpath, $label);
        $this->assertNotNull($tautan, "Menu desktop '{$label}' tidak ditemukan.");
        $this->assertSame('page', $tautan->getAttribute('aria-current'), "Menu '{$label}' harus aktif.");
        $this->assertStringContainsString('border-gold', $tautan->getAttribute('class'));
        $this->assertStringContainsString('text-maroon', $tautan->getAttribute('class'));
    }

    private function assertMenuTidakAktif(\DOMXPath $xpath, string $label): void
    {
        $tautan = $this->menuDesktop($xpath, $label);
        $this->assertNotNull($tautan, "Menu desktop '{$label}' tidak ditemukan.");
        $this->assertFalse($tautan->hasAttribute('aria-current'), "Menu '{$label}' tidak boleh aktif.");
        $this->assertStringContainsString('border-transparent', $tautan->getAttribute('class'));
    }

    private function menuDesktop(\DOMXPath $xpath, string $label): ?\DOMElement
    {
        foreach ($xpath->query('//nav[@aria-label="Navigasi utama"]//a') as $tautan) {
            if (str_contains($tautan->textContent, $label)) {
                return $tautan;
            }
        }

        return null;
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
