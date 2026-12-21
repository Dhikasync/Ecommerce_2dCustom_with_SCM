<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Notification as Notifikasi;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CMP-19 Header Storefront dan CMP-20 Footer Storefront, dipakai S-KTLG-01.
 *
 * Header: announcement bar, wordmark, navigasi, search pill, akun, keranjang,
 * notifikasi, dan drawer mobile. Footer: empat kolom, kontak toko, dan baris
 * pembayaran / pengiriman. Keduanya chrome, bukan FR baru.
 */
class StorefrontChromeTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_menampilkan_announcement_wordmark_dan_navigasi(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-storefront-header', false)
            ->assertSee('Gratis ongkir untuk pembelian pertama')
            ->assertSee('Nichibag.id')
            ->assertSee('Beranda')
            ->assertSee('Katalog')
            ->assertSee('Kustom')
            ->assertSee('Tentang')
            ->assertSee('Bantuan')
            ->assertSee('sticky', false);
    }

    public function test_header_tamu_menampilkan_search_masuk_keranjang_tanpa_notifikasi(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('action="'.route('home').'"', false)
            ->assertSee('name="q"', false)
            ->assertSee('Cari produk')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Masuk')
            ->assertSee('href="'.route('keranjang.index').'"', false)
            ->assertDontSee('href="'.route('notifikasi.index').'"', false);
    }

    public function test_header_user_menampilkan_akun_notifikasi_dan_badge_jumlah(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->keranjang($user, [2, 1]);

        foreach ([false, false, true] as $dibaca) {
            Notifikasi::create([
                'user_id' => $user->id,
                'judul' => 'Pesanan diperbarui',
                'pesan' => 'Status pesanan berubah',
                'tipe' => 'pesanan',
                'is_dibaca' => $dibaca,
            ]);
        }

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('profil.tampil').'"', false)
            ->assertSee('Akun saya')
            ->assertSee('href="'.route('notifikasi.index').'"', false)
            ->assertSee('data-jumlah-keranjang="3"', false)
            ->assertSee('data-jumlah-notifikasi="2"', false);
    }

    public function test_badge_jumlah_nol_tidak_ditampilkan(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertDontSee('data-jumlah-keranjang', false)
            ->assertDontSee('data-jumlah-notifikasi', false);
    }

    public function test_header_mobile_punya_tombol_drawer_dan_menu_tertutup(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-drawer-toggle', false)
            ->assertSee('aria-controls="drawer-storefront"', false)
            ->assertSee('id="drawer-storefront"', false)
            ->assertSee('data-drawer-close', false)
            ->assertSee('data-drawer', false);
    }

    public function test_footer_menampilkan_empat_kolom_tautan_dan_kontak_toko(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-storefront-footer', false)
            ->assertSee('Belanja')
            ->assertSee('Bantuan')
            ->assertSee('Kontak')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('home', ['jenis' => 'custom']).'"', false)
            ->assertSee('href="'.route('keranjang.index').'"', false)
            ->assertSee('href="'.route('pesanan.index').'"', false)
            ->assertSee('Jl. Gadel Sari Madya II No. 45')
            ->assertSee('Midtrans')
            ->assertSee('Toko Nichibag');
    }

    /**
     * @param  array<int, int>  $jumlah
     */
    private function keranjang(User $user, array $jumlah): void
    {
        $kategori = Category::firstOrCreate(['nama' => 'Tas']);
        $produk = Product::create([
            'category_id' => $kategori->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ]);
        $cart = Cart::create(['user_id' => $user->id]);

        foreach ($jumlah as $urutan => $quantity) {
            $varian = Variant::create([
                'product_id' => $produk->id,
                'sku' => 'TOTE-'.($urutan + 1),
                'harga' => 50000,
                'berat' => 250,
                'moq' => 1,
            ]);

            CartItem::create([
                'cart_id' => $cart->id,
                'variant_id' => $varian->id,
                'quantity' => $quantity,
                'harga_satuan' => 50000,
            ]);
        }
    }
}
