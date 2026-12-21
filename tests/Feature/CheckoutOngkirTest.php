<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Courier;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Profil\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-CKOT-01 langkah 2, FR-CKOT-01 #3/#8, CMP-08:
 * memilih alamat dan kurir memanggil POST /checkout/ongkir, memperbarui
 * ongkir dan total, menonaktifkan Buat Pesanan sampai tarif tersedia, dan
 * menampilkan pesan + tombol coba ulang saat ongkir gagal dihitung.
 */
class CheckoutOngkirTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_checkout_menyediakan_state_ongkir_dan_tombol_coba_lagi(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $varian = $this->varian();
        $item = $this->tambahItem($user, $varian, 2);
        $this->alamat($user);
        $this->kurir();

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/checkout?'.http_build_query(['item_ids' => [$item->id]]))
                ->assertOk()
                ->assertViewIs('storefront.checkout.index')
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-checkout]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('checkout.ongkir'), $akar->getAttribute('data-url-ongkir'));

        $ongkir = $xpath->query('.//*[@data-ongkir-nilai]', $akar)->item(0);
        $this->assertNotNull($ongkir);
        $this->assertSame('polite', $ongkir->getAttribute('aria-live'));
        $this->assertStringContainsString('Dihitung setelah alamat dan kurir dipilih', $ongkir->textContent);

        $galat = $xpath->query('.//*[@data-ongkir-error]', $akar)->item(0);
        $this->assertNotNull($galat);
        $this->assertTrue($galat->hasAttribute('hidden'));
        $this->assertSame('alert', $galat->getAttribute('role'));

        $cobaLagi = $xpath->query('.//button[@data-coba-ongkir]', $galat)->item(0);
        $this->assertNotNull($cobaLagi);
        $this->assertStringContainsString('Coba Lagi', $cobaLagi->textContent);
        $this->assertStringContainsString('min-h-[44px]', $cobaLagi->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="refresh-cw"]', $cobaLagi)->item(0));

        $buat = $xpath->query('.//button[@data-buat-pesanan]', $akar)->item(0);
        $this->assertNotNull($buat);
        $this->assertTrue($buat->hasAttribute('disabled'));
    }

    public function test_skrip_checkout_menghitung_ongkir_dan_menangani_error(): void
    {
        $this->assertFileExists(resource_path('js/checkout.js'));

        $js = file_get_contents(resource_path('js/checkout.js'));

        foreach ([
            '[data-checkout]',
            'data-url-ongkir',
            'data-pilih-alamat',
            'data-pilih-kurir',
            'data-ongkir-nilai',
            'data-total-nilai',
            'data-buat-pesanan',
            'data-petunjuk-checkout',
            'data-ongkir-error',
            'data-coba-ongkir',
            'data-item-ids',
            'data-url-login',
            'window.axios.post',
            'address_id',
            'courier_id',
            'item_ids',
            'Ongkir belum dapat dihitung, silakan coba lagi',
            'Alamat dan kurir wajib dipilih',
            '=== 401',
            'tampilkanToast',
            'pasangIkon',
            'aria-busy',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di checkout.js.");
        }

        $app = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import './checkout'", $app);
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

    private function varian(): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.uniqid(),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    private function alamat(User $user): Address
    {
        return Address::create([
            'user_id' => $user->id,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_lengkap' => 'Jl. Sumur Bandung No. 1',
            'kode_lokasi' => '4817',
            'label_lokasi' => 'SUMUR BANDUNG, BANDUNG, JAWA BARAT, 40111',
            'is_utama' => true,
        ]);
    }

    private function kurir(): Courier
    {
        return Courier::firstOrCreate(
            ['kode' => 'jne', 'layanan' => 'REG'],
            ['nama' => 'JNE', 'is_aktif' => true],
        );
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
