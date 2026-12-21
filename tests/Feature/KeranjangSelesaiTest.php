<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-CART-01 langkah 4: penyelesaian aksesibilitas dan state error.
 * - tombol checkout nonaktif terhubung ke petunjuk lewat aria-describedby;
 * - CTA sticky mobile berlabel region;
 * - produk nonaktif ditandai dan disarankan dihapus;
 * - skrip menangani sesi berakhir (401) dengan mengarahkan ke login,
 *   memakai ulang skeleton setelah konten diganti, dan memulihkan fokus.
 */
class KeranjangSelesaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombol_checkout_nonaktif_terhubung_ke_petunjuk_dan_cta_sticky_berlabel(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkJadi();
        $varian = $this->varian($produk, ['stok_fisik' => 5]);
        $this->tambahItem($user, $varian, 3);
        $varian->update(['stok_direservasi' => 4]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/keranjang')->assertOk()->getContent()
        );

        $tombol = $xpath->query('//*[@data-ringkasan-jadi]//button[@data-checkout-jadi]')->item(0);
        $this->assertNotNull($tombol);
        $this->assertTrue($tombol->hasAttribute('disabled'));

        $deskripsi = $tombol->getAttribute('aria-describedby');
        $this->assertNotSame('', $deskripsi);

        $petunjuk = $xpath->query('//*[@id="'.$deskripsi.'"]')->item(0);
        $this->assertNotNull($petunjuk);
        $this->assertStringContainsString('Hapus', $petunjuk->textContent);

        $sticky = $xpath->query('//*[@data-cta-keranjang]')->item(0);
        $this->assertNotNull($sticky);
        $this->assertSame('region', $sticky->getAttribute('role'));
        $this->assertNotSame('', trim($sticky->getAttribute('aria-label')));

        $stickyJadi = $xpath->query('.//button[@data-checkout-jadi]', $sticky)->item(0);
        $this->assertNotNull($stickyJadi);
        $this->assertTrue($stickyJadi->hasAttribute('disabled'));
        $this->assertSame($deskripsi, $stickyJadi->getAttribute('aria-describedby'));
    }

    public function test_produk_nonaktif_ditandai_tidak_tersedia_dan_disarankan_dihapus(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkJadi();
        $varian = $this->varian($produk);
        $this->tambahItem($user, $varian, 1);
        $produk->update(['is_aktif' => false]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/keranjang')->assertOk()->getContent()
        );

        $label = $xpath->query('//*[@data-label-masalah]')->item(0);
        $this->assertNotNull($label);
        $this->assertSame('Produk tidak tersedia', trim($label->textContent));

        $petunjuk = $xpath->query('//*[@id="petunjuk-checkout-jadi"]')->item(0);
        $this->assertNotNull($petunjuk);
        $this->assertStringContainsString('Hapus', $petunjuk->textContent);
    }

    public function test_keranjang_kosong_tidak_menampilkan_cta_sticky(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/keranjang')->assertOk()->getContent()
        );

        $this->assertSame(0, $xpath->query('//*[@data-cta-keranjang]')->length);
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertNotNull($xpath->query('//*[@data-keranjang-konten]')->item(0));
    }

    public function test_skrip_keranjang_menangani_sesi_berakhir_dan_fokus_setelah_hapus(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkJadi();
        $varian = $this->varian($produk);
        $this->tambahItem($user, $varian, 1);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/keranjang')->assertOk()->getContent()
        );

        $akar = $xpath->query('//*[@data-keranjang]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));

        $js = file_get_contents(resource_path('js/keranjang.js'));

        foreach ([
            'data-url-login',
            '=== 401',
            'window.location.assign',
            'const skeleton = () =>',
            'data-jenis',
            'data-hapus-item',
            'aria-busy',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di keranjang.js.");
        }
    }

    private function tambahItem(User $user, Variant $varian, int $jumlah): CartItem
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        return $cart->cartItems()->create([
            'variant_id' => $varian->id,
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
