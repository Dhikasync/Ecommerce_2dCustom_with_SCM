<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-CKOT-03, UC-30 (user-story.md:481-497): Admin Ecommerce membuat,
 * mengubah, menonaktifkan, menghapus, dan melihat pemakaian voucher.
 */
class KelolaVoucherTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin_ecommerce']);
        $this->user = User::factory()->create();
    }

    /** @param  array<string, mixed>  $ganti */
    private function payload(array $ganti = []): array
    {
        return array_merge([
            'kode' => 'DISKON10',
            'jenis_potongan' => 'nominal',
            'nilai_potongan' => 5000,
            'batas_maksimal_potongan' => null,
            'minimal_belanja' => 0,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_berakhir' => now()->addMonth()->toDateString(),
            'kuota_total' => 10,
            'batas_pemakaian_per_user' => 1,
        ], $ganti);
    }

    /** @param  array<string, mixed>  $ganti */
    private function voucher(array $ganti = []): Voucher
    {
        return Voucher::create(array_merge($this->payload(), ['is_aktif' => true], $ganti));
    }

    private function simpan(array $payload)
    {
        return $this->actingAs($this->admin)->postJson('/admin/voucher', $payload);
    }

    // ---------- Skenario #1: membuat voucher ----------

    public function test_admin_membuat_voucher_aktif(): void
    {
        $this->simpan($this->payload([
            'jenis_potongan' => 'persentase',
            'nilai_potongan' => 10,
            'batas_maksimal_potongan' => 15000,
        ]))
            ->assertCreated()
            ->assertJsonPath('data.kode', 'DISKON10')
            ->assertJsonPath('data.is_aktif', true)
            ->assertJsonPath('data.sisa_kuota', 10);

        $this->assertDatabaseHas('vouchers', [
            'kode' => 'DISKON10',
            'jenis_potongan' => 'persentase',
            'nilai_potongan' => 10,
            'batas_maksimal_potongan' => 15000,
            'is_aktif' => true,
        ]);
    }

    // ---------- Skenario #2: kode duplikat ----------

    public function test_kode_duplikat_ditolak(): void
    {
        $this->voucher();

        $this->simpan($this->payload(['kode' => 'DISKON10']))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Kode voucher sudah digunakan');

        $this->assertDatabaseCount('vouchers', 1);
    }

    // ---------- Skenario #3: validasi isian ----------

    public function test_persentase_di_atas_seratus_ditolak(): void
    {
        $this->simpan($this->payload([
            'jenis_potongan' => 'persentase',
            'nilai_potongan' => 150,
            'batas_maksimal_potongan' => 10000,
        ]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Persentase potongan maksimal 100');

        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_nominal_nol_ditolak(): void
    {
        $this->simpan($this->payload(['nilai_potongan' => 0]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Nilai potongan harus lebih dari 0');

        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_tanggal_berakhir_sebelum_mulai_ditolak(): void
    {
        $this->simpan($this->payload([
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_berakhir' => now()->toDateString(),
        ]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tanggal berakhir tidak boleh sebelum tanggal mulai');

        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_persentase_wajib_punya_batas_maksimal(): void
    {
        $this->simpan($this->payload([
            'jenis_potongan' => 'persentase',
            'nilai_potongan' => 10,
            'batas_maksimal_potongan' => null,
        ]))
            ->assertStatus(422);

        $this->assertDatabaseCount('vouchers', 0);
    }

    // ---------- Skenario #4: mengubah voucher ----------

    public function test_perubahan_voucher_tidak_mengubah_pesanan_lama(): void
    {
        $voucher = $this->voucher();
        $pesanan = Order::create([
            'user_id' => $this->user->id,
            'voucher_id' => $voucher->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'diproses',
            'subtotal_barang' => 20000,
            'ongkir' => 8000,
            'diskon_voucher' => 5000,
            'total' => 23000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        $this->actingAs($this->admin)
            ->putJson('/admin/voucher/'.$voucher->id, $this->payload(['nilai_potongan' => 9000]))
            ->assertOk()
            ->assertJsonPath('data.nilai_potongan', 9000);

        $this->assertSame(9000, $voucher->refresh()->nilai_potongan);
        $this->assertSame(5000, $pesanan->refresh()->diskon_voucher);
    }

    // ---------- Skenario #5: menonaktifkan voucher ----------

    public function test_voucher_nonaktif_ditolak_saat_dipakai(): void
    {
        $voucher = $this->voucher();

        $this->actingAs($this->admin)
            ->putJson('/admin/voucher/'.$voucher->id, ['is_aktif' => false])
            ->assertOk()
            ->assertJsonPath('data.is_aktif', false);

        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        $varian = $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);

        $item = CartItem::create([
            'cart_id' => Cart::firstOrCreate(['user_id' => $this->user->id])->id,
            'variant_id' => $varian->id,
            'quantity' => 1,
            'harga_satuan' => 20000,
        ]);

        $this->actingAs($this->user)
            ->postJson('/checkout/voucher', [
                'item_ids' => [$item->id],
                'kode_voucher' => $voucher->kode,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Kode voucher tidak valid atau sudah kedaluwarsa');
    }

    // ---------- Skenario #6 dan #7: menghapus voucher ----------

    public function test_voucher_belum_dipakai_boleh_dihapus(): void
    {
        $voucher = $this->voucher();

        $this->actingAs($this->admin)
            ->deleteJson('/admin/voucher/'.$voucher->id)
            ->assertOk()
            ->assertJsonPath('message', 'Voucher dihapus');

        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_voucher_yang_sudah_dipakai_tidak_boleh_dihapus(): void
    {
        $voucher = $this->voucher();
        Order::create([
            'user_id' => $this->user->id,
            'voucher_id' => $voucher->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'diproses',
            'subtotal_barang' => 20000,
            'ongkir' => 8000,
            'diskon_voucher' => 5000,
            'total' => 23000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        $this->actingAs($this->admin)
            ->deleteJson('/admin/voucher/'.$voucher->id)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Voucher sudah pernah dipakai, nonaktifkan saja');

        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
    }

    // ---------- Skenario #8: melihat pemakaian ----------

    public function test_detail_voucher_menampilkan_sisa_kuota_dan_pemakaian(): void
    {
        $voucher = $this->voucher(['kuota_total' => 5]);
        $pembeli = User::factory()->create(['name' => 'Siti']);
        $pesanan = Order::create([
            'user_id' => $pembeli->id,
            'voucher_id' => $voucher->id,
            'nomor_pesanan' => 'INV-PEMAKAIAN-1',
            'status' => 'diproses',
            'subtotal_barang' => 20000,
            'ongkir' => 8000,
            'diskon_voucher' => 5000,
            'total' => 23000,
            'nama_penerima' => 'Siti',
            'no_hp' => '+628111111111',
            'alamat_pengiriman' => 'Jl. Merdeka No. 2',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/admin/voucher/'.$voucher->id)
            ->assertOk()
            ->assertJsonPath('data.sisa_kuota', 4)
            ->assertJsonPath('data.terpakai', 1)
            ->assertJsonPath('data.pemakaian.0.nomor_pesanan', $pesanan->nomor_pesanan)
            ->assertJsonPath('data.pemakaian.0.user.name', 'Siti')
            ->assertJsonPath('data.pemakaian.0.nominal_potongan', 5000);

        // Pesanan yang dibatalkan sebelum Lunas tidak mengurangi sisa kuota.
        $pesanan->update(['status' => 'dibatalkan']);

        $this->actingAs($this->admin)
            ->getJson('/admin/voucher/'.$voucher->id)
            ->assertOk()
            ->assertJsonPath('data.sisa_kuota', 5)
            ->assertJsonPath('data.terpakai', 0);
    }

    public function test_voucher_tidak_ditemukan_dijawab_404(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/admin/voucher/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Voucher tidak ditemukan');
    }

    // ---------- NFR-SEC-03: hanya Admin Ecommerce ----------

    public function test_kelola_voucher_hanya_untuk_admin_ecommerce(): void
    {
        $this->getJson('/admin/voucher')->assertUnauthorized();

        $this->actingAs($this->user)
            ->getJson('/admin/voucher')
            ->assertForbidden();

        $adminScm = User::factory()->create(['role' => 'admin_scm']);

        $this->actingAs($adminScm)
            ->postJson('/admin/voucher', $this->payload())
            ->assertForbidden();
    }
}
