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
 * S-CKOT-01 langkah 3, FR-CKOT-02 #1/#2/#3/#5:
 * tombol "Pakai" memanggil POST /checkout/voucher, chip kode + baris diskon
 * tampil, total dihitung ulang (subtotal + ongkir - diskon), voucher bisa
 * dihapus, dan pesan penolakan tampil tanpa mengubah total.
 */
class CheckoutVoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_checkout_menyediakan_state_voucher(): void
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
        $this->assertSame(route('checkout.voucher'), $akar->getAttribute('data-url-voucher'));

        $voucher = $xpath->query('.//*[@data-bagian-voucher]', $akar)->item(0);
        $this->assertNotNull($voucher);

        $input = $xpath->query('.//input[@data-input-voucher][@name="kode_voucher"]', $voucher)->item(0);
        $this->assertNotNull($input);
        $this->assertSame('off', $input->getAttribute('autocomplete'));

        $pakai = $xpath->query('.//button[@data-pakai-voucher]', $voucher)->item(0);
        $this->assertNotNull($pakai);
        $this->assertSame('button', $pakai->getAttribute('type'));
        $this->assertStringContainsString('Pakai', $pakai->textContent);
        $this->assertStringContainsString('min-h-[44px]', $pakai->getAttribute('class'));

        $terpakai = $xpath->query('.//*[@data-voucher-terpakai]', $voucher)->item(0);
        $this->assertNotNull($terpakai);
        $this->assertTrue($terpakai->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-voucher-kode]', $terpakai)->item(0));

        $hapus = $xpath->query('.//button[@data-hapus-voucher]', $terpakai)->item(0);
        $this->assertNotNull($hapus);
        $this->assertSame('button', $hapus->getAttribute('type'));
        $this->assertNotNull($hapus->getAttribute('aria-label'));

        $pesan = $xpath->query('.//*[@data-pesan-voucher]', $voucher)->item(0);
        $this->assertNotNull($pesan);
        $this->assertTrue($pesan->hasAttribute('hidden'));
        $this->assertSame('alert', $pesan->getAttribute('role'));

        $barisDiskon = $xpath->query('.//*[@data-baris-diskon]', $akar)->item(0);
        $this->assertNotNull($barisDiskon);
        $this->assertTrue($barisDiskon->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-diskon-nilai]', $barisDiskon)->item(0));

        $total = $xpath->query('.//*[@data-total-nilai]', $akar)->item(0);
        $this->assertNotNull($total);
        $this->assertSame('polite', $total->getAttribute('aria-live'));
    }

    public function test_skrip_checkout_menerapkan_dan_menghapus_voucher(): void
    {
        $js = file_get_contents(resource_path('js/checkout.js'));

        foreach ([
            'data-url-voucher',
            'data-input-voucher',
            'data-pakai-voucher',
            'data-voucher-terpakai',
            'data-voucher-kode',
            'data-hapus-voucher',
            'data-pesan-voucher',
            'data-baris-diskon',
            'data-diskon-nilai',
            'kode_voucher',
            'diskon_voucher',
            'total_belanja',
            'diskonTerpakai',
            'window.axios.post',
            '=== 401',
            'tampilkanToast',
            'pasangIkon',
            'Gagal memeriksa voucher. Silakan coba lagi.',
            'Gagal menghitung ulang total. Silakan coba lagi.',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di checkout.js.");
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
