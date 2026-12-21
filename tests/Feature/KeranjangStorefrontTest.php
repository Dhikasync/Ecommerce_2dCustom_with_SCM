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
 * S-CART-01, FR-CART-01, FR-CART-02, FR-PROD-03: halaman keranjang Blade.
 * Step 1: negosiasi konten JSON/HTML, chrome storefront, stepper checkout,
 * dua bagian terpisah (Produk Jadi & Produk Custom), ringkasan per bagian,
 * empty state CMP-10, skeleton CMP-11, dan data item untuk tampilan.
 */
class KeranjangStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_keranjang_blade_menampilkan_dua_bagian_item_dan_ringkasan(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jadi = $this->produkJadi();
        $varianJadi = $this->varian($jadi, [
            'sku' => 'TOTE-M-HTM',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 20000,
            'moq' => 2,
            'stok_fisik' => 10,
        ]);
        $custom = $this->produkCustom();
        $varianCustom = $this->varian($custom, [
            'sku' => 'TAS-CST-L',
            'ukuran' => 'L',
            'warna' => 'Natural',
            'ketebalan' => '12 oz',
            'harga' => 30000,
            'moq' => 1,
            'stok_fisik' => 5,
        ]);
        $desain = Design::create([
            'user_id' => $user->id,
            'variant_id' => $varianCustom->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'draft',
        ]);

        $this->tambahItem($user, $varianJadi, 2);
        $this->tambahItem($user, $varianCustom, 1, $desain->id);

        $html = $this->actingAs($user)
            ->get('/keranjang')
            ->assertOk()
            ->assertViewIs('storefront.keranjang.index')
            ->getContent();

        $xpath = $this->xpath($html);

        $this->assertNotNull($xpath->query('//*[@data-storefront-header]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-storefront-footer]')->item(0));
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertStringContainsString('Keranjang Belanja', $xpath->query('//h1')->item(0)->textContent);

        $stepper = $xpath->query('//*[@data-stepper-checkout]')->item(0);
        $this->assertNotNull($stepper);
        $this->assertStringContainsString('Keranjang', $stepper->textContent);
        $this->assertStringContainsString('Data & Pengiriman', $stepper->textContent);
        $langkahAktif = $xpath->query('.//*[@aria-current="step"]', $stepper)->item(0);
        $this->assertNotNull($langkahAktif);
        $this->assertStringContainsString('Keranjang', $langkahAktif->textContent);

        $akar = $xpath->query('//*[@data-keranjang]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(url('/keranjang/item'), $akar->getAttribute('data-url-item-base'));

        $skeleton = $xpath->query('.//*[@data-keranjang-skeleton]', $akar)->item(0);
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-cart]', $skeleton)->item(0));

        $bagianJadi = $xpath->query('.//*[@data-bagian-jadi]', $akar)->item(0);
        $bagianCustom = $xpath->query('.//*[@data-bagian-custom]', $akar)->item(0);
        $this->assertNotNull($bagianJadi);
        $this->assertNotNull($bagianCustom);
        $this->assertStringContainsString('Produk Jadi', $bagianJadi->textContent);
        $this->assertStringContainsString('Produk Custom', $bagianCustom->textContent);

        $itemJadi = $xpath->query('.//*[@data-item-keranjang]', $bagianJadi)->item(0);
        $this->assertNotNull($itemJadi);
        $this->assertStringContainsString('Tote Bag', $itemJadi->textContent);
        $this->assertStringContainsString('M / Hitam / 12 oz', $itemJadi->textContent);
        $this->assertStringContainsString('Rp 20.000', $itemJadi->textContent);
        $this->assertStringContainsString('Rp 40.000', $itemJadi->textContent);

        $inputJumlah = $xpath->query('.//input[@data-jumlah-item]', $itemJadi)->item(0);
        $this->assertNotNull($inputJumlah);
        $this->assertSame('2', $inputJumlah->getAttribute('value'));
        $this->assertNotNull($xpath->query('.//button[@data-kurang-jumlah]', $itemJadi)->item(0));
        $this->assertNotNull($xpath->query('.//button[@data-tambah-jumlah]', $itemJadi)->item(0));

        $hapusJadi = $xpath->query('.//button[@data-hapus-item]', $itemJadi)->item(0);
        $this->assertNotNull($hapusJadi);
        $this->assertStringContainsString('Hapus Tote Bag', $hapusJadi->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $hapusJadi->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="trash-2"]', $hapusJadi)->item(0));

        $itemCustom = $xpath->query('.//*[@data-item-keranjang]', $bagianCustom)->item(0);
        $this->assertNotNull($itemCustom);
        $this->assertStringContainsString('Tas Custom', $itemCustom->textContent);
        $this->assertStringContainsString('Rp 30.000', $itemCustom->textContent);
        $this->assertSame(0, $xpath->query('.//input[@type="checkbox"]', $akar)->length);

        $preview = $xpath->query('.//img[@data-preview-custom]', $itemCustom)->item(0);
        $this->assertNotNull($preview);
        $this->assertStringContainsString('/storage/desain/preview.png', $preview->getAttribute('src'));

        $editDesain = $xpath->query('.//a[@data-edit-desain]', $itemCustom)->item(0);
        $this->assertNotNull($editDesain);
        $this->assertStringContainsString('Edit Desain', $editDesain->textContent);
        $this->assertStringContainsString('/desain/editor/'.$custom->id, $editDesain->getAttribute('href'));
        $this->assertStringContainsString('variant_id='.$varianCustom->id, $editDesain->getAttribute('href'));
        $this->assertStringContainsString('quantity=1', $editDesain->getAttribute('href'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="pencil"]', $editDesain)->item(0));

        $ringkasanJadi = $xpath->query('.//*[@data-ringkasan-jadi]', $akar)->item(0);
        $ringkasanCustom = $xpath->query('.//*[@data-ringkasan-custom]', $akar)->item(0);
        $this->assertNotNull($ringkasanJadi);
        $this->assertNotNull($ringkasanCustom);
        $this->assertStringContainsString('Subtotal', $ringkasanJadi->textContent);
        $this->assertStringContainsString('Rp 40.000', $ringkasanJadi->textContent);
        $this->assertStringContainsString('Dihitung saat checkout', $ringkasanJadi->textContent);
        $this->assertStringContainsString('Total', $ringkasanJadi->textContent);
        $this->assertStringContainsString('Rp 30.000', $ringkasanCustom->textContent);

        $checkoutJadi = $xpath->query('.//button[@data-checkout-jadi]', $ringkasanJadi)->item(0);
        $checkoutCustom = $xpath->query('.//button[@data-checkout-custom]', $ringkasanCustom)->item(0);
        $this->assertNotNull($checkoutJadi);
        $this->assertNotNull($checkoutCustom);
        $this->assertStringContainsString('Checkout Produk Jadi', $checkoutJadi->textContent);
        $this->assertStringContainsString('Checkout Produk Custom', $checkoutCustom->textContent);
        $this->assertFalse($checkoutJadi->hasAttribute('disabled'));
        $this->assertFalse($checkoutCustom->hasAttribute('disabled'));

        // JSON tetap tersedia dengan bentuk yang sama.
        $this->actingAs($user)
            ->getJson('/keranjang')
            ->assertOk()
            ->assertJsonPath('data.jadi.items.0.quantity', 2)
            ->assertJsonPath('data.custom.items.0.design_id', $desain->id);
    }

    public function test_keranjang_kosong_menampilkan_empty_state_cmp10(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/keranjang')
                ->assertOk()
                ->assertViewIs('storefront.keranjang.index')
                ->getContent()
        );

        $kosong = $xpath->query('//*[@data-keranjang-kosong]')->item(0);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Keranjang masih kosong', $kosong->textContent);
        $this->assertStringContainsString('Yuk, cari hadiah yang pas buat orang tersayang.', $kosong->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-empty-state-illustration]', $kosong)->item(0));

        $jelajahi = $xpath->query('.//a[@data-jelajahi-katalog]', $kosong)->item(0);
        $this->assertNotNull($jelajahi);
        $this->assertStringContainsString('Jelajahi Katalog', $jelajahi->textContent);
        $this->assertSame(route('home'), $jelajahi->getAttribute('href'));

        $this->assertSame(0, $xpath->query('//*[@data-bagian-jadi]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-bagian-custom]')->length);
    }

    public function test_item_bermasalah_menampilkan_pesan_dan_menonaktifkan_checkout_bagian(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkJadi();
        $varian = $this->varian($produk, ['stok_fisik' => 5]);
        $item = $this->tambahItem($user, $varian, 3);

        $varian->update(['stok_direservasi' => 4]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/keranjang')->assertOk()->getContent()
        );

        $label = $xpath->query('//*[@data-label-masalah]')->item(0);
        $this->assertNotNull($label);
        $this->assertSame('Stok tidak mencukupi', trim($label->textContent));

        $checkoutJadi = $xpath->query('//button[@data-checkout-jadi]')->item(0);
        $this->assertNotNull($checkoutJadi);
        $this->assertTrue($checkoutJadi->hasAttribute('disabled'));
        $this->assertStringContainsString((string) $item->id, $xpath->query('//*[@data-item-keranjang]')->item(0)->getAttribute('data-item-id'));
    }

    public function test_guest_browser_diarahkan_ke_login(): void
    {
        $this->get('/keranjang')->assertRedirect(route('login'));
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
            'sku' => 'SKU-1',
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
