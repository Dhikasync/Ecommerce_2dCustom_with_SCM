<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-ORDR-05, user-story.md:619-630: ulasan hanya untuk pesanan Selesai,
 * rating wajib, satu ulasan per item, dan ulasan boleh diedit User sendiri.
 */
class UlasanProdukTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Andhi']);
    }

    private function produk(): Product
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

    private function varian(Product $produk): Variant
    {
        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    private function pesanan(string $status = 'selesai', ?User $pemilik = null, ?Variant $varian = null): Order
    {
        $pemilik ??= $this->user;
        $varian ??= $this->varian($this->produk());

        $pesanan = Order::create([
            'user_id' => $pemilik->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'diskon_voucher' => 0,
            'total' => 48000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'TOTE-1',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 20000,
        ]);

        return $pesanan;
    }

    private function kirim(Order $pesanan, array $ganti = [])
    {
        return $this->actingAs($this->user)->postJson(
            '/pesanan/'.$pesanan->nomor_pesanan.'/ulasan',
            array_merge([
                'order_item_id' => $pesanan->orderItems()->first()->id,
                'rating' => 5,
                'komentar' => 'Jahitannya rapi dan bahan tebal.',
            ], $ganti),
        );
    }

    // ---------- Skenario #1: memberikan ulasan ----------

    public function test_ulasan_tersimpan_dan_tampil_di_detail_produk(): void
    {
        $produk = $this->produk();
        $pesanan = $this->pesanan('selesai', null, $this->varian($produk));

        $this->kirim($pesanan)
            ->assertCreated()
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.is_edited', false);

        $this->assertDatabaseHas('reviews', [
            'order_item_id' => $pesanan->orderItems()->first()->id,
            'user_id' => $this->user->id,
            'rating' => 5,
        ]);

        $this->getJson('/katalog/'.$produk->id)
            ->assertOk()
            ->assertJsonPath('data.jumlah_ulasan', 1)
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.ulasan.0.rating', 5)
            ->assertJsonPath('data.ulasan.0.komentar', 'Jahitannya rapi dan bahan tebal.')
            ->assertJsonPath('data.ulasan.0.user.name', 'Andhi');

        // Detail pesanan memberi id ulasan agar User dapat membuka mode edit.
        $this->actingAs($this->user)
            ->getJson('/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertJsonPath('data.item.0.ulasan.rating', 5)
            ->assertJsonPath('data.item.0.ulasan.is_edited', false);
    }

    // ---------- Skenario #2: validasi ulasan ----------

    public function test_rating_wajib_dipilih(): void
    {
        $pesanan = $this->pesanan();

        $this->kirim($pesanan, ['rating' => null])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Rating wajib dipilih');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_ulasan_wajib_diisi(): void
    {
        $pesanan = $this->pesanan();

        $this->kirim($pesanan, ['komentar' => '   '])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Ulasan wajib diisi');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rating_di_luar_rentang_ditolak(): void
    {
        $pesanan = $this->pesanan();

        $this->kirim($pesanan, ['rating' => 6])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Rating harus antara 1 sampai 5');

        $this->assertDatabaseCount('reviews', 0);
    }

    // ---------- Skenario #3: satu ulasan per item, boleh diedit ----------

    public function test_satu_item_hanya_boleh_diulas_sekali(): void
    {
        $pesanan = $this->pesanan();

        $this->kirim($pesanan)->assertCreated();

        $this->kirim($pesanan)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Anda sudah mengulas produk ini');

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_ulasan_boleh_diedit_dan_ditandai(): void
    {
        $pesanan = $this->pesanan();
        $ulasan = $this->kirim($pesanan)->assertCreated()->json('data');

        $this->actingAs($this->user)
            ->putJson('/pesanan/'.$pesanan->nomor_pesanan.'/ulasan/'.$ulasan['id'], [
                'rating' => 3,
                'komentar' => 'Setelah dipakai seminggu, warnanya agak pudar.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Ulasan diperbarui')
            ->assertJsonPath('data.rating', 3)
            ->assertJsonPath('data.is_edited', true);

        $this->assertDatabaseHas('reviews', [
            'id' => $ulasan['id'],
            'rating' => 3,
            'is_edited' => true,
        ]);
    }

    // ---------- Batasan pesanan ----------

    public function test_hanya_pesanan_selesai_yang_boleh_diulas(): void
    {
        $pesanan = $this->pesanan('dikirim');

        $this->kirim($pesanan)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_pesanan_user_lain_dijawab_404(): void
    {
        $milikOrangLain = User::factory()->create();
        $pesanan = $this->pesanan('selesai', $milikOrangLain);

        $this->kirim($pesanan)
            ->assertNotFound()
            ->assertJsonPath('message', 'Pesanan tidak ditemukan');
    }

    public function test_item_dari_pesanan_lain_dijawab_404(): void
    {
        $pesanan = $this->pesanan();
        $pesananLain = $this->pesanan();

        $this->kirim($pesanan, [
            'order_item_id' => $pesananLain->orderItems()->first()->id,
        ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Item pesanan tidak ditemukan');
    }

    public function test_ulasan_tidak_boleh_diedit_user_lain(): void
    {
        $pesanan = $this->pesanan();
        $ulasan = $this->kirim($pesanan)->assertCreated()->json('data');

        $orangLain = User::factory()->create();

        $this->actingAs($orangLain)
            ->putJson('/pesanan/'.$pesanan->nomor_pesanan.'/ulasan/'.$ulasan['id'], [
                'rating' => 1,
                'komentar' => 'Bukan milik saya.',
            ])
            ->assertNotFound();
    }

    public function test_guest_tidak_bisa_mengirim_ulasan(): void
    {
        $pesanan = $this->pesanan();

        $this->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/ulasan', [
            'order_item_id' => $pesanan->orderItems()->first()->id,
            'rating' => 5,
            'komentar' => 'Mantap',
        ])->assertUnauthorized();
    }
}
