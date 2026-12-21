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
 * S-CKOT-01 langkah 4, FR-CKOT-01 #4/#5/#6/#7, FR-CKOT-02 #1:
 * tombol "Buat Pesanan" memanggil POST /checkout/buat dengan alamat, kurir,
 * item_ids, dan kode voucher terpakai; saat berhasil diarahkan ke detail
 * pesanan; saat gagal pesan tampil dan keranjang berubah mengarahkan User
 * memeriksa keranjang.
 */
class CheckoutBuatTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_checkout_menyediakan_tujuan_pesanan_dan_kotak_pesan(): void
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
        $this->assertSame(route('checkout.buat'), $akar->getAttribute('data-url-buat'));
        $this->assertSame(
            route('pesanan.show', '__NOMOR__'),
            $akar->getAttribute('data-url-pesanan')
        );

        $ringkasan = $xpath->query('.//*[@data-ringkasan-checkout]', $akar)->item(0);
        $this->assertNotNull($ringkasan);

        $pesan = $xpath->query('.//*[@data-pesan-pesanan]', $ringkasan)->item(0);
        $this->assertNotNull($pesan);
        $this->assertTrue($pesan->hasAttribute('hidden'));
        $this->assertSame('alert', $pesan->getAttribute('role'));

        $tautan = $xpath->query('.//a[@data-tautan-keranjang]', $pesan)->item(0);
        $this->assertNotNull($tautan);
        $this->assertSame(route('keranjang.index'), $tautan->getAttribute('href'));
        $this->assertStringContainsString('Periksa Keranjang', $tautan->textContent);
        $this->assertStringContainsString('min-h-[44px]', $tautan->getAttribute('class'));

        $buat = $xpath->query('.//button[@data-buat-pesanan]', $ringkasan)->item(0);
        $this->assertNotNull($buat);
        $this->assertStringContainsString('Buat Pesanan', $buat->textContent);
        $this->assertTrue($buat->hasAttribute('disabled'));
    }

    public function test_skrip_checkout_mengirim_pesanan_dan_menangani_galat(): void
    {
        $js = file_get_contents(resource_path('js/checkout.js'));

        foreach ([
            'data-url-buat',
            'data-url-pesanan',
            'data-pesan-pesanan',
            'data-tautan-keranjang',
            'kodeVoucherTerpakai',
            'Memproses Pesanan...',
            'Buat Pesanan',
            'Gagal membuat pesanan. Silakan coba lagi.',
            'data?.items',
            'window.location.assign',
            'encodeURIComponent',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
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
