<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Profil\Address;
use App\Models\ShopSetting;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-CKOT-02, UC-29 (user-story.md:466-479): User memakai kode voucher saat
 * checkout, ditolak dengan pesan yang ditentukan dokumen, dan pemakaiannya
 * kembali saat pesanan batal/kedaluwarsa sebelum Lunas.
 */
class VoucherCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_TIDAK_VALID = 'Kode voucher tidak valid atau sudah kedaluwarsa';

    private const PESAN_SUDAH_DIPAKAI = 'Voucher sudah pernah digunakan';

    private const PESAN_KUOTA_HABIS = 'Kuota voucher sudah habis';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.rajaongkir.key' => 'kunci-uji',
            'services.rajaongkir.base_url' => 'https://rajaongkir.komerce.id/api/v1',
        ]);

        $this->user = User::factory()->create();
    }

    private function alamatAsal(): void
    {
        ShopSetting::forceCreate([
            'id' => 1,
            'alamat_jalan' => 'Jl. Cibeunying No. 12',
            'kode_lokasi' => '4816',
            'label_lokasi' => 'CIBEUNYING, BANDUNG, JAWA BARAT, 40191',
        ]);
    }

    private function alamat(): Address
    {
        return $this->user->addresses()->create([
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

    private function varian(int $harga = 20000): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => $harga,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => $harga,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 50,
        ]);
    }

    private function item(int $jumlah = 1, int $harga = 20000): CartItem
    {
        $keranjang = Cart::firstOrCreate(['user_id' => $this->user->id]);

        return CartItem::create([
            'cart_id' => $keranjang->id,
            'variant_id' => $this->varian($harga)->id,
            'quantity' => $jumlah,
            'harga_satuan' => $harga,
        ]);
    }

    /** @param  array<string, mixed>  $ganti */
    private function voucher(array $ganti = []): Voucher
    {
        return Voucher::create(array_merge([
            'kode' => 'DISKON10',
            'jenis_potongan' => 'nominal',
            'nilai_potongan' => 5000,
            'batas_maksimal_potongan' => null,
            'minimal_belanja' => 0,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_berakhir' => now()->addDay()->toDateString(),
            'kuota_total' => 10,
            'batas_pemakaian_per_user' => 1,
            'is_aktif' => true,
        ], $ganti));
    }

    /** Pesanan lain yang sudah memakai voucher, untuk menghitung kuota/pemakaian. */
    private function pemakaian(Voucher $voucher, array $ganti = [], ?User $pemilik = null): Order
    {
        return Order::create(array_merge([
            'user_id' => ($pemilik ?? $this->user)->id,
            'voucher_id' => $voucher->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_pembayaran',
            'subtotal_barang' => 20000,
            'ongkir' => 8000,
            'diskon_voucher' => 5000,
            'total' => 23000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ], $ganti));
    }

    private function cek(array $itemIds, string $kode)
    {
        return $this->actingAs($this->user)->postJson('/checkout/voucher', [
            'item_ids' => $itemIds,
            'kode_voucher' => $kode,
        ]);
    }

    private function pesan(array $itemIds, string $kode)
    {
        return $this->actingAs($this->user)->postJson('/checkout', [
            'item_ids' => $itemIds,
            'address_id' => $this->alamat()->id,
            'courier_id' => $this->kurir()->id,
            'kode_voucher' => $kode,
        ]);
    }

    private function palsukanTarif(): void
    {
        $this->alamatAsal();

        Http::fake(['*' => Http::response([
            'meta' => ['message' => 'Success', 'code' => 200, 'status' => 'success'],
            'data' => [[
                'name' => 'JNE',
                'code' => 'jne',
                'service' => 'REG',
                'description' => 'Layanan REG',
                'cost' => 8000,
                'etd' => '2-3 day',
            ]],
        ])]);
    }

    // ---------- Skenario #1: voucher valid ----------

    public function test_voucher_nominal_valid_menampilkan_rincian_potongan(): void
    {
        $this->voucher();
        $item = $this->item();

        $this->cek([$item->id], 'DISKON10')
            ->assertOk()
            ->assertJsonPath('data.kode', 'DISKON10')
            ->assertJsonPath('data.diskon_voucher', 5000)
            ->assertJsonPath('data.subtotal_barang', 20000)
            ->assertJsonPath('data.total_belanja', 15000);
    }

    public function test_voucher_persentase_dibatasi_batas_maksimal(): void
    {
        $this->voucher([
            'jenis_potongan' => 'persentase',
            'nilai_potongan' => 50,
            'batas_maksimal_potongan' => 4000,
        ]);
        $item = $this->item();

        $this->cek([$item->id], 'DISKON10')
            ->assertOk()
            ->assertJsonPath('data.diskon_voucher', 4000);
    }

    public function test_checkout_menyimpan_voucher_dan_total_setelah_potongan(): void
    {
        $voucher = $this->voucher();
        $item = $this->item();
        $this->palsukanTarif();

        $this->pesan([$item->id], 'DISKON10')
            ->assertCreated()
            ->assertJsonPath('data.diskon_voucher', 5000)
            // 20.000 barang + 8.000 ongkir - 5.000 voucher
            ->assertJsonPath('data.total', 23000);

        $this->assertDatabaseHas('orders', [
            'voucher_id' => $voucher->id,
            'diskon_voucher' => 5000,
            'total' => 23000,
        ]);
    }

    // ---------- Skenario #2: voucher tidak valid ----------

    public function test_kode_salah_kedaluwarsa_nonaktif_dan_minimal_belanja_ditolak(): void
    {
        $item = $this->item();

        $this->cek([$item->id], 'TIDAK-ADA')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_TIDAK_VALID);

        $this->voucher([
            'kode' => 'KEDALUWARSA',
            'tanggal_mulai' => now()->subDays(3)->toDateString(),
            'tanggal_berakhir' => now()->subDay()->toDateString(),
        ]);

        $this->cek([$item->id], 'KEDALUWARSA')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_TIDAK_VALID);

        $this->voucher(['kode' => 'NONAKTIF', 'is_aktif' => false]);

        $this->cek([$item->id], 'NONAKTIF')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_TIDAK_VALID);

        $this->voucher(['kode' => 'MINIMAL', 'minimal_belanja' => 50000]);

        $this->cek([$item->id], 'MINIMAL')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_TIDAK_VALID);
    }

    public function test_checkout_dengan_kode_tidak_valid_tidak_membentuk_pesanan(): void
    {
        $item = $this->item();
        $this->palsukanTarif();

        $this->pesan([$item->id], 'TIDAK-ADA')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_TIDAK_VALID);

        $this->assertDatabaseCount('orders', 0);
    }

    // ---------- Skenario #3: sekali pakai per User ----------

    public function test_voucher_yang_sudah_dipakai_user_ditolak(): void
    {
        $voucher = $this->voucher();
        $this->pemakaian($voucher, ['status' => 'menunggu_pembayaran']);
        $item = $this->item();

        $this->cek([$item->id], 'DISKON10')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_SUDAH_DIPAKAI);
    }

    public function test_batas_pemakaian_per_user_dihormati(): void
    {
        $voucher = $this->voucher(['batas_pemakaian_per_user' => 2]);
        $this->pemakaian($voucher);
        $item = $this->item();

        // Pemakaian pertama sudah tercatat, batasnya 2, jadi masih boleh.
        $this->cek([$item->id], 'DISKON10')->assertOk();

        $this->pemakaian($voucher);
        $this->cek([$item->id], 'DISKON10')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_SUDAH_DIPAKAI);
    }

    // ---------- Skenario #5: kuota habis ----------

    public function test_kuota_voucher_habis_ditolak(): void
    {
        $voucher = $this->voucher(['kuota_total' => 1]);
        $lain = User::factory()->create();
        $this->pemakaian($voucher, ['status' => 'diproses'], $lain);
        $item = $this->item();

        $this->cek([$item->id], 'DISKON10')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_KUOTA_HABIS);
    }

    // ---------- Skenario #4: pemakaian kembali saat batal sebelum Lunas ----------

    public function test_voucher_bisa_dipakai_lagi_setelah_pesanan_dibatalkan_sebelum_lunas(): void
    {
        $voucher = $this->voucher();
        $item = $this->item();
        $this->palsukanTarif();

        $nomor = $this->pesan([$item->id], 'DISKON10')
            ->assertCreated()
            ->json('data.nomor_pesanan');

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$nomor.'/batalkan', ['alasan' => 'Berubah pikiran'])
            ->assertOk();

        // Pemakaian dikembalikan: kode yang sama boleh dipakai lagi.
        $lagi = $this->item();
        $this->cek([$lagi->id], 'DISKON10')->assertOk();
    }

    public function test_voucher_tetap_terpakai_bila_pesanan_dibatalkan_setelah_lunas(): void
    {
        $voucher = $this->voucher();
        $pesanan = $this->pemakaian($voucher, ['status' => 'dibatalkan']);

        // FR-ORDR-06: pesanan Lunas yang dibatalkan sudah mengembalikan uang,
        // tetapi pemakaian voucher tidak kembali (AC #4 hanya untuk sebelum Lunas).
        Payment::create([
            'order_id' => $pesanan->id,
            'transaction_id' => 'transaksi-'.strtoupper((string) Str::ulid()),
            'metode' => 'bank_transfer',
            'jumlah' => 23000,
            'status' => 'dikembalikan',
            'dibayar_pada' => now()->subDay(),
            'dikembalikan_pada' => now(),
            'jumlah_dikembalikan' => 23000,
        ]);

        $item = $this->item();

        $this->cek([$item->id], 'DISKON10')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_SUDAH_DIPAKAI);
    }

    public function test_checkout_tanpa_kode_voucher_tetap_berjalan(): void
    {
        $item = $this->item();
        $this->palsukanTarif();

        $this->actingAs($this->user)->postJson('/checkout', [
            'item_ids' => [$item->id],
            'address_id' => $this->alamat()->id,
            'courier_id' => $this->kurir()->id,
        ])->assertCreated()
            ->assertJsonPath('data.diskon_voucher', 0);
    }
}
