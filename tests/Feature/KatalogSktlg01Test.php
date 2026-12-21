<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Kelengkapan S-KTLG-01 sesuai SCREEN-SPECIFICATION bagian 4:
 * filter harga (range), urutan Termahal / Terbaru / Terlaris, kategori
 * multi-pilih, tombol hapus pencarian, dan saran produk saat mengetik.
 */
class KatalogSktlg01Test extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_menampilkan_filter_harga_dan_semua_pilihan_urut(): void
    {
        $this->produk(['nama' => 'Tote Bag']);

        $this->get('/')
            ->assertOk()
            ->assertSee('name="harga_min"', false)
            ->assertSee('name="harga_max"', false)
            ->assertSee('Harga Minimum')
            ->assertSee('Harga Maksimum')
            ->assertSee('Termahal')
            ->assertSee('Terbaru')
            ->assertSee('Terlaris')
            ->assertSee('name="kategori_id[]"', false);
    }

    public function test_filter_harga_memakai_harga_varian_termurah_atau_harga_dasar(): void
    {
        $murah = $this->produk(['nama' => 'Produk Murah', 'harga_dasar' => 10000]);
        $this->varian($murah, ['sku' => 'M-1', 'harga' => 10000]);

        $tengah = $this->produk(['nama' => 'Produk Tengah', 'harga_dasar' => 20000]);

        $mahal = $this->produk(['nama' => 'Produk Mahal', 'harga_dasar' => 30000]);
        $this->varian($mahal, ['sku' => 'H-1', 'harga' => 30000]);

        $this->get('/?harga_min=15000&harga_max=25000')
            ->assertOk()
            ->assertSee('Produk Tengah')
            ->assertDontSee('Produk Murah')
            ->assertDontSee('Produk Mahal');
    }

    public function test_filter_harga_tanpa_hasil_memakai_pesan_filter_dan_reset(): void
    {
        $produk = $this->produk(['nama' => 'Produk Murah', 'harga_dasar' => 10000]);
        $this->varian($produk, ['sku' => 'M-1', 'harga' => 10000]);

        $this->get('/?harga_min=90000')
            ->assertOk()
            ->assertSee('Tidak ada produk yang sesuai dengan filter ini')
            ->assertSee('data-reset-filter', false);
    }

    public function test_filter_kategori_bisa_memilih_lebih_dari_satu(): void
    {
        $tas = Category::firstOrCreate(['nama' => 'Tas']);
        $paperBag = Category::firstOrCreate(['nama' => 'Paper Bag']);
        $box = Category::firstOrCreate(['nama' => 'Box']);

        $this->produk(['nama' => 'Tote Tas', 'category_id' => $tas->id]);
        $this->produk(['nama' => 'Paper Bag Kraft', 'category_id' => $paperBag->id]);
        $this->produk(['nama' => 'Box Kemasan', 'category_id' => $box->id]);

        $this->get('/?kategori_id[]='.$tas->id.'&kategori_id[]='.$paperBag->id)
            ->assertOk()
            ->assertSee('Tote Tas')
            ->assertSee('Paper Bag Kraft')
            ->assertDontSee('Box Kemasan');
    }

    public function test_urut_termahal_menempatkan_harga_tertinggi_dulu(): void
    {
        $mahal = $this->produk(['nama' => 'Produk Mahal', 'harga_dasar' => 30000]);
        $this->varian($mahal, ['sku' => 'M-1', 'harga' => 30000]);
        $murah = $this->produk(['nama' => 'Produk Murah', 'harga_dasar' => 10000]);
        $this->varian($murah, ['sku' => 'U-1', 'harga' => 10000]);
        $tengah = $this->produk(['nama' => 'Produk Tengah', 'harga_dasar' => 20000]);
        $this->varian($tengah, ['sku' => 'T-1', 'harga' => 20000]);

        $this->get('/?urut=harga_desc')
            ->assertOk()
            ->assertSeeInOrder(['Produk Mahal', 'Produk Tengah', 'Produk Murah']);
    }

    public function test_urut_terbaru_menempatkan_produk_baru_dulu(): void
    {
        $lama = $this->produk(['nama' => 'Produk Lama']);
        $baru = $this->produk(['nama' => 'Produk Baru']);

        DB::table('products')->where('id', $lama->id)->update(['created_at' => '2026-01-01 08:00:00']);
        DB::table('products')->where('id', $baru->id)->update(['created_at' => '2026-12-01 08:00:00']);

        $this->get('/?urut=terbaru')
            ->assertOk()
            ->assertSeeInOrder(['Produk Baru', 'Produk Lama']);
    }

    public function test_urut_terlaris_memakai_jumlah_terjual_dari_pesanan_lunas(): void
    {
        $laris = $this->produk(['nama' => 'Produk Laris']);
        $biasa = $this->produk(['nama' => 'Produk Biasa']);
        $belumLunas = $this->produk(['nama' => 'Produk Belum Lunas']);

        $varianLaris = $this->varian($laris, ['sku' => 'L-1']);
        $varianBiasa = $this->varian($biasa, ['sku' => 'B-1']);
        $varianBelum = $this->varian($belumLunas, ['sku' => 'C-1']);

        $this->pesanan($varianLaris->id, 'Produk Laris', 5, 'lunas', 'ORD-001');
        $this->pesanan($varianBiasa->id, 'Produk Biasa', 2, 'lunas', 'ORD-002');
        $this->pesanan($varianBelum->id, 'Produk Belum Lunas', 100, 'belum_dibayar', 'ORD-003');

        $this->get('/?urut=terlaris')
            ->assertOk()
            ->assertSeeInOrder(['Produk Laris', 'Produk Biasa', 'Produk Belum Lunas']);
    }

    public function test_pencarian_punya_tombol_hapus_dan_wadah_saran(): void
    {
        $this->produk(['nama' => 'Tote Bag']);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-hapus-cari', false)
            ->assertSee('data-saran-produk', false)
            ->assertSee('data-saran-url="'.route('katalog.index').'"', false)
            ->assertSee('aria-controls="saran-produk"', false)
            ->assertSee('id="saran-produk"', false);
    }

    public function test_harga_produk_jadi_dengan_varian_berbeda_menampilkan_mulai(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Varian', 'harga_dasar' => 50000]);
        $this->varian($produk, ['sku' => 'V-1', 'harga' => 20000]);
        $this->varian($produk, ['sku' => 'V-2', 'harga' => 15000]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Mulai Rp 15.000');
    }

    public function test_harga_produk_jadi_dengan_satu_harga_tidak_menampilkan_mulai(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Tunggal', 'harga_dasar' => 50000]);
        $this->varian($produk, ['sku' => 'S-1', 'harga' => 50000]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Rp 50.000')
            ->assertDontSee('Mulai Rp 50.000');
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
    private function varian(Product $produk, array $ganti = [])
    {
        return $produk->variants()->create(array_merge([
            'sku' => 'TOTE-1',
            'harga' => 50000,
            'berat' => 250,
            'moq' => 1,
        ], $ganti));
    }

    private function pesanan(int $variantId, string $namaProduk, int $quantity, string $statusBayar, string $nomor): void
    {
        $user = User::factory()->create();

        $order = Order::create([
            'user_id' => $user->id,
            'nomor_pesanan' => $nomor,
            'status' => $statusBayar === 'lunas' ? 'diproses' : 'menunggu_pembayaran',
            'subtotal_barang' => 50000 * $quantity,
            'ongkir' => 0,
            'total' => 50000 * $quantity,
            'nama_penerima' => 'Pembeli',
            'no_hp' => '081234567890',
            'alamat_pengiriman' => 'Jl. Uji No. 1',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'variant_id' => $variantId,
            'nama_produk' => $namaProduk,
            'quantity' => $quantity,
            'harga_satuan' => 50000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'jumlah' => 50000 * $quantity,
            'status' => $statusBayar,
        ]);
    }
}
