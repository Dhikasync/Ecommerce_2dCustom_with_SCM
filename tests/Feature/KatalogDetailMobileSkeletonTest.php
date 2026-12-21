<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * S-KTLG-02 step 6: CTA bar sticky mobile 64 px (harga + tombol utama, konten
 * diberi padding bawah 80 px) dan state loading skeleton detail CMP-11
 * (galeri kiri + info kanan) sesuai SCREEN-SPECIFICATION bagian 5 dan
 * RESPONSIVE-GUIDELINES.
 */
class KatalogDetailMobileSkeletonTest extends TestCase
{
    use RefreshDatabase;

    public function test_cta_bar_sticky_mobile_64px_dengan_harga_dan_tombol_utama(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1', 'harga' => 50000, 'moq' => 2, 'stok_fisik' => 5]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $bar = $xpath->query('//*[@data-cta-bar]')->item(0);
        $this->assertNotNull($bar);

        $kelas = $bar->getAttribute('class');
        $this->assertStringContainsString('fixed', $kelas);
        $this->assertStringContainsString('bottom-0', $kelas);
        $this->assertStringContainsString('h-16', $kelas);
        $this->assertStringContainsString('lg:hidden', $kelas);

        $harga = $xpath->query('.//*[@data-harga-sticky]', $bar)->item(0);
        $this->assertNotNull($harga);
        $this->assertStringContainsString('Rp 50.000', $harga->textContent);

        $tombol = $xpath->query('.//button[@data-cta-produk-sticky]', $bar)->item(0);
        $this->assertNotNull($tombol);
        $this->assertTrue($tombol->hasAttribute('disabled'));
        $this->assertStringContainsString('min-h-[44px]', $tombol->getAttribute('class'));
        $this->assertStringContainsString('Tambah ke Keranjang', $tombol->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="shopping-cart"]', $tombol)->item(0));

        $akar = $xpath->query('//*[@data-detail-produk]')->item(0);
        $this->assertStringContainsString('pb-20', $akar->getAttribute('class'));
    }

    public function test_cta_bar_mobile_aktif_saat_varian_dipilih_dan_menampilkan_harga_varian(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk, ['sku' => 'TOTE-1', 'harga' => 18000, 'moq' => 2, 'stok_fisik' => 5]);

        $xpath = $this->xpath(
            $this->get("/katalog/{$produk->id}?varian={$varian->id}&jumlah=3")->assertOk()->getContent()
        );

        $bar = $xpath->query('//*[@data-cta-bar]')->item(0);
        $this->assertNotNull($bar);

        $harga = $xpath->query('.//*[@data-harga-sticky]', $bar)->item(0);
        $this->assertNotNull($harga);
        $this->assertStringContainsString('Rp 18.000', $harga->textContent);
        $this->assertStringNotContainsString('Mulai', $harga->textContent);

        $tombol = $xpath->query('.//button[@data-cta-produk-sticky]', $bar)->item(0);
        $this->assertNotNull($tombol);
        $this->assertFalse($tombol->hasAttribute('disabled'));
        $this->assertStringContainsString('bg-maroon', $tombol->getAttribute('class'));
        $this->assertStringContainsString('Tambah ke Keranjang', $tombol->textContent);
    }

    public function test_cta_bar_mobile_produk_custom_memakai_label_dan_ikon_kustomisasi(): void
    {
        $produk = $this->produk(['tipe' => 'custom', 'sla_hari' => 3]);
        $this->varian($produk, ['sku' => 'PBC-1', 'harga' => 17500, 'moq' => 10, 'stok_fisik' => 20]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $bar = $xpath->query('//*[@data-cta-bar]')->item(0);
        $this->assertNotNull($bar);

        $harga = $xpath->query('.//*[@data-harga-sticky]', $bar)->item(0);
        $this->assertNotNull($harga);
        $this->assertStringContainsString('Mulai Rp 17.500', $harga->textContent);

        $tombol = $xpath->query('.//button[@data-cta-produk-sticky]', $bar)->item(0);
        $this->assertNotNull($tombol);
        $this->assertStringContainsString('Kustomisasi Desain', $tombol->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="pencil"]', $tombol)->item(0));
    }

    public function test_cta_bar_mobile_stok_habis_nonaktif_berlabel_stok_habis(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1', 'stok_fisik' => 0]);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $bar = $xpath->query('//*[@data-cta-bar]')->item(0);
        $this->assertNotNull($bar);

        $tombol = $xpath->query('.//button[@data-cta-produk-sticky]', $bar)->item(0);
        $this->assertNotNull($tombol);
        $this->assertTrue($tombol->hasAttribute('disabled'));
        $this->assertStringContainsString('Stok Habis', $tombol->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="circle-x"]', $tombol)->item(0));
    }

    public function test_skrip_detail_menyinkronkan_cta_mobile_dan_harga(): void
    {
        $js = file_get_contents(resource_path('js/detail-produk.js'));

        $this->assertStringContainsString('[data-cta-produk-sticky]', $js);
        $this->assertStringContainsString('[data-cta-label-sticky]', $js);
        $this->assertStringContainsString('[data-harga-sticky]', $js);
        $this->assertStringContainsString("aturCta('habis')", $js);
        $this->assertStringNotContainsString('window.location.reload', $js);
    }

    public function test_skeleton_detail_cmp11_meniru_galeri_dan_info_produk(): void
    {
        $xpath = $this->xpath(Blade::render('<x-skeleton type="detail" />'));

        $wadah = $xpath->query('//*[@data-skeleton-detail]')->item(0);
        $this->assertNotNull($wadah);
        $this->assertSame('status', $wadah->getAttribute('role'));
        $this->assertSame('true', $wadah->getAttribute('aria-busy'));
        $this->assertSame('Memuat detail produk', $wadah->getAttribute('aria-label'));
        $this->assertStringContainsString('lg:grid-cols-5', $wadah->getAttribute('class'));

        $galeri = $xpath->query('.//*[@data-skeleton-detail-galeri]', $wadah)->item(0);
        $info = $xpath->query('.//*[@data-skeleton-detail-info]', $wadah)->item(0);
        $this->assertNotNull($galeri);
        $this->assertNotNull($info);
        $this->assertStringContainsString('lg:col-span-3', $galeri->getAttribute('class'));
        $this->assertStringContainsString('lg:col-span-2', $info->getAttribute('class'));

        $this->assertNotNull($xpath->query('.//*[contains(@class, "aspect-square")]', $galeri)->item(0));
        $this->assertNotNull($xpath->query('.//*[contains(@class, "rounded-pill")]', $info)->item(0));
        $this->assertGreaterThanOrEqual(8, $xpath->query('.//*[contains(@class, "skeleton-shimmer")]', $wadah)->length);
        $this->assertSame(0, $xpath->query('.//*[contains(@class, "animate-spin")]', $wadah)->length);
    }

    public function test_halaman_detail_memuat_state_skeleton_detail_tersembunyi(): void
    {
        $produk = $this->produk();
        $this->varian($produk);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());

        $wadah = $xpath->query('//*[@data-detail-skeleton]')->item(0);
        $this->assertNotNull($wadah);
        $this->assertTrue($wadah->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-detail]', $wadah)->item(0));
    }

    public function test_shimmer_skeleton_dimatikan_saat_reduced_motion(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $posisi = strpos($css, '@media (prefers-reduced-motion: reduce)');

        $this->assertNotFalse($posisi);

        $blok = substr($css, $posisi);

        $this->assertMatchesRegularExpression(
            '/\.skeleton-shimmer\s*\{[^}]*animation:\s*none/s',
            $blok
        );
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
    private function varian(Product $produk, array $ganti = []): Variant
    {
        return $produk->variants()->create(array_merge([
            'sku' => 'TOTE-1',
            'harga' => 50000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 5,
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
