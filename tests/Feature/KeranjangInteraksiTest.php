<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-CART-01 langkah 2, FR-CART-01 #3/#4, FR-CART-02, CMP-03, CMP-08:
 * stepper jumlah dan tombol hapus di halaman keranjang bekerja lewat
 * PATCH/DELETE /keranjang/item/{id}, menampilkan skeleton saat menyegarkan
 * tampilan, dan memberi pesan lewat toast.
 */
class KeranjangInteraksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_keranjang_menyediakan_hook_interaksi_dan_toast(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
        ]);
        $varian = $produk->variants()->create([
            'sku' => 'TOTE-M-HTM',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 2,
            'stok_fisik' => 10,
        ]);
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $cart->cartItems()->create([
            'variant_id' => $varian->id,
            'quantity' => 2,
            'harga_satuan' => $varian->harga,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/keranjang')
                ->assertOk()
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-keranjang]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('keranjang.index'), $akar->getAttribute('data-url-keranjang'));

        $this->assertNotNull($xpath->query('.//*[@data-keranjang-konten]', $akar)->item(0));
        $this->assertNotNull($xpath->query('.//*[@data-keranjang-skeleton][@hidden]', $akar)->item(0));
        $this->assertNotNull($xpath->query('.//*[@data-subtotal-item]', $akar)->item(0));
        $this->assertNotNull($xpath->query('//*[@data-toast]')->item(0));
    }

    public function test_skrip_keranjang_mengubah_jumlah_dan_menghapus_item(): void
    {
        $this->assertFileExists(resource_path('js/keranjang.js'));

        $js = file_get_contents(resource_path('js/keranjang.js'));

        foreach ([
            '[data-keranjang]',
            'data-url-item-base',
            'data-url-keranjang',
            'data-jumlah-item',
            'data-kurang-jumlah',
            'data-tambah-jumlah',
            'data-hapus-item',
            'data-keranjang-skeleton',
            'data-keranjang-konten',
            'data-subtotal-item',
            'window.axios.patch',
            'window.axios.delete',
            'Minimal pemesanan untuk varian ini adalah',
            'Stok tidak mencukupi',
            'Item keranjang berhasil dihapus',
            'Gagal memperbarui keranjang. Silakan coba lagi.',
            'tampilkanToast',
            'pasangIkon',
            'animate',
            'DOMParser',
            'aria-busy',
            'window.location.reload',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di keranjang.js.");
        }

        $app = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import './keranjang'", $app);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
