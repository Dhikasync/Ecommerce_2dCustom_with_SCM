<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-CART-01 langkah 3: CTA checkout per bagian membawa item_ids bagian itu
 * ke halaman checkout, CTA sticky mobile terpisah per bagian, dan gambar
 * yang gagal dimuat diganti placeholder CMP-18.
 */
class KeranjangCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cta_checkout_per_bagian_dan_sticky_mobile_tersedia(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jadi = $this->produkJadi();
        $varianJadi = $this->varian($jadi, ['harga' => 20000, 'moq' => 2, 'stok_fisik' => 10]);
        $custom = $this->produkCustom();
        $varianCustom = $this->varian($custom, ['harga' => 30000, 'moq' => 1, 'stok_fisik' => 5]);
        $desain = Design::create([
            'user_id' => $user->id,
            'variant_id' => $varianCustom->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'draft',
        ]);

        $this->tambahItem($user, $varianJadi, 2);
        $this->tambahItem($user, $varianCustom, 1, $desain->id);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/keranjang')
                ->assertOk()
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-keranjang]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('checkout.tampil'), $akar->getAttribute('data-url-checkout'));

        $ringkasanJadi = $xpath->query('.//*[@data-ringkasan-jadi]', $akar)->item(0);
        $ringkasanCustom = $xpath->query('.//*[@data-ringkasan-custom]', $akar)->item(0);
        $this->assertSame('jadi', $xpath->query('.//button[@data-checkout-jadi]', $ringkasanJadi)->item(0)->getAttribute('data-checkout-jenis'));
        $this->assertSame('custom', $xpath->query('.//button[@data-checkout-custom]', $ringkasanCustom)->item(0)->getAttribute('data-checkout-jenis'));

        $sticky = $xpath->query('.//*[@data-cta-keranjang]', $akar)->item(0);
        $this->assertNotNull($sticky);
        $this->assertStringContainsString('lg:hidden', $sticky->getAttribute('class'));

        $stickyJadi = $xpath->query('.//button[@data-checkout-jadi]', $sticky)->item(0);
        $stickyCustom = $xpath->query('.//button[@data-checkout-custom]', $sticky)->item(0);
        $this->assertNotNull($stickyJadi);
        $this->assertNotNull($stickyCustom);
        $this->assertStringContainsString('Checkout Produk Jadi', $stickyJadi->textContent);
        $this->assertStringContainsString('Checkout Produk Custom', $stickyCustom->textContent);
        $this->assertSame('jadi', $stickyJadi->getAttribute('data-checkout-jenis'));
        $this->assertSame('custom', $stickyCustom->getAttribute('data-checkout-jenis'));
        $this->assertFalse($stickyJadi->hasAttribute('disabled'));
        $this->assertFalse($stickyCustom->hasAttribute('disabled'));

        $gambar = $xpath->query('.//*[@data-bagian-jadi]//img[@data-gambar-item]')->item(0);
        $this->assertNotNull($gambar);
    }

    public function test_cta_sticky_mobile_ikut_nonaktif_saat_item_bermasalah(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkJadi();
        $varian = $this->varian($produk, ['stok_fisik' => 5]);
        $this->tambahItem($user, $varian, 3);
        $varian->update(['stok_direservasi' => 4]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/keranjang')->assertOk()->getContent()
        );

        $stickyJadi = $xpath->query('//*[@data-cta-keranjang]//button[@data-checkout-jadi]')->item(0);
        $this->assertNotNull($stickyJadi);
        $this->assertTrue($stickyJadi->hasAttribute('disabled'));
        $this->assertSame(0, $xpath->query('//*[@data-cta-keranjang]//button[@data-checkout-custom]')->length);
    }

    public function test_skrip_keranjang_menghubungkan_checkout_dan_fallback_gambar(): void
    {
        $js = file_get_contents(resource_path('js/keranjang.js'));

        foreach ([
            'data-url-checkout',
            'item_ids[]',
            'data-checkout-jadi',
            'data-checkout-custom',
            'data-checkout-jenis',
            'window.location.assign',
            'data-item-keranjang',
            "addEventListener('error'",
            'data-gambar-item',
            'data-gambar-kosong',
            'Gambar produk tidak tersedia',
            'Preview desain tidak tersedia',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di keranjang.js.");
        }
    }

    private function tambahItem(User $user, Variant $varian, int $jumlah, ?int $designId = null): CartItem
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        return $cart->cartItems()->create([
            'variant_id' => $varian->id,
            'design_id' => $designId,
            'quantity' => $jumlah,
            'harga_satuan' => $varian->harga,
        ]);
    }

    private function produkJadi(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);
    }

    private function produkCustom(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Custom',
            'deskripsi' => 'Tas custom',
            'tipe' => 'custom',
            'harga_dasar' => 30000,
            'gambar' => 'produk/custom.jpg',
            'sla_hari' => 5,
            'is_aktif' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(Product $produk, array $ganti = []): Variant
    {
        return $produk->variants()->create(array_merge([
            'sku' => 'SKU-'.uniqid(),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ], $ganti));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
