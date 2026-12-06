<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-ORDR-02 #1-#4 (user-story.md:573-585) dan srs.md:724-726.
 * Pembatalan sebelum Lunas dilakukan User sendiri; setelah Lunas hanya boleh
 * diajukan sebagai permohonan. Dikirim/Selesai tidak dapat dibatalkan.
 * srs.md:729: selama permohonan menunggu, Siap Kirim/Dikirim ditahan.
 */
class PembatalanPesananTest extends TestCase
{
    use RefreshDatabase;

    private const EXPIRE = 'https://api.sandbox.midtrans.com/v2/*/expire';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-kunci-uji',
            'services.midtrans.is_production' => false,
        ]);

        $this->user = User::factory()->create();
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
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
            // Dua unit sudah direservasi oleh pesanan ini, jadi pembatalan
            // sebelum Lunas harus mengembalikan angka ini ke 0.
            'stok_direservasi' => 2,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function pesanan(string $status = 'menunggu_pembayaran', array $ganti = [], ?User $pemilik = null, ?Variant $varian = null): Order
    {
        $pemilik ??= $this->user;
        $varian ??= $this->varian();

        $pesanan = Order::create(array_merge([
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
            'kadaluwarsa_pada' => now()->addHours(20),
        ], $ganti));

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

    private function pembayaran(Order $pesanan, string $status = 'belum_dibayar'): Payment
    {
        return Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-snap-uji',
            'jumlah' => $pesanan->total,
            'status' => $status,
            'kadaluwarsa_pada' => $pesanan->kadaluwarsa_pada,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function permohonan(Order $pesanan, string $status = 'menunggu_persetujuan'): CancellationRequest
    {
        return CancellationRequest::create([
            'order_id' => $pesanan->id,
            'user_id' => $pesanan->user_id,
            'alasan' => 'Berubah pikiran',
            'status' => $status,
            // FR-ORDR-06 #4: penolakan wajib beralasan (dijaga constraint DB).
            'alasan_penolakan' => $status === 'ditolak' ? 'Sudah masuk produksi' : null,
        ]);
    }

    public function test_user_membatalkan_pesanan_sebelum_lunas(): void
    {
        Http::fake();
        $pesanan = $this->pesanan('menunggu_pembayaran');
        $this->pembayaran($pesanan);

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                'alasan' => 'Salah pilih ukuran',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        $segar = $pesanan->refresh();

        $this->assertSame('dibatalkan', $segar->status);
        $this->assertSame('Salah pilih ukuran', $segar->alasan_pembatalan);

        // FR-ORDR-02 #1/#3: reservasi dilepas, Stok Fisik tidak disentuh.
        $varian = Variant::findOrFail($segar->orderItems()->first()->variant_id);
        $this->assertSame(0, $varian->stok_direservasi);
        $this->assertSame(10, $varian->stok_fisik);

        $gerak = StockMovement::query()
            ->where('variant_id', $varian->id)
            ->where('tipe', 'pembatalan')
            ->first();
        $this->assertNotNull($gerak);
        $this->assertSame(0, $gerak->stok_direservasi_setelah);
        $this->assertSame(10, $gerak->stok_fisik_setelah);

        // FR-ORDR-01 #2: riwayat mencatat pelakunya, bukan "Sistem".
        $riwayat = OrderStatusHistory::query()
            ->where('order_id', $segar->id)
            ->where('status_baru', 'dibatalkan')
            ->first();
        $this->assertNotNull($riwayat);
        $this->assertSame('menunggu_pembayaran', $riwayat->status_lama);
        $this->assertSame($this->user->id, $riwayat->diubah_oleh);

        // FR-ORDR-01 #3: User menerima kabar in-app.
        $this->assertSame(
            1,
            Notification::query()
                ->where('user_id', $this->user->id)
                ->where('judul', 'Pesanan dibatalkan')
                ->count(),
        );
    }

    public function test_tautan_pembayaran_ditutup_di_gateway(): void
    {
        Http::fake(['*' => Http::response(['status_code' => '200'])]);

        $pesanan = $this->pesanan('menunggu_pembayaran');
        $this->pembayaran($pesanan);

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                'alasan' => 'Berubah pikiran',
            ])
            ->assertOk();

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), '/expire'));

        // FR-ORDR-02 #1: percobaan bayar yang belum selesai ditutup.
        $this->assertSame('kedaluwarsa', $pesanan->payments()->first()->status);
    }

    public function test_gateway_gagal_tidak_menahan_pembatalan(): void
    {
        Http::fake(['*' => Http::response(['status_message' => 'down'], 500)]);

        $pesanan = $this->pesanan('menunggu_pembayaran');
        $this->pembayaran($pesanan);

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                'alasan' => 'Berubah pikiran',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        // Keputusan User tetap sah; tautan yang sudah mati lokal tidak bisa
        // menghidupkan pesanan karena SinkronPembayaran menguncinya.
        $this->assertSame('kedaluwarsa', $pesanan->payments()->first()->status);
    }

    public function test_sebelum_lunas_bisa_dibatalkan_dari_tiga_tahap_awal(): void
    {
        Http::fake();

        foreach (['menunggu_pembayaran', 'menunggu_validasi', 'menunggu_revisi_desain'] as $status) {
            $pesanan = $this->pesanan($status);

            $this->actingAs($this->user)
                ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                    'alasan' => 'Tidak jadi',
                ])
                ->assertOk()
                ->assertJsonPath('data.status', 'dibatalkan');

            $this->assertSame('dibatalkan', $pesanan->refresh()->status);
        }
    }

    public function test_pesanan_sudah_lunas_tidak_bisa_dibatalkan_mandiri(): void
    {
        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan, 'lunas');

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                'alasan' => 'Berubah pikiran',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pesanan sudah dibayar, ajukan permohonan pembatalan');

        $this->assertSame('diproses', $pesanan->refresh()->status);
    }

    public function test_pesanan_dikirim_atau_selesai_tidak_bisa_dibatalkan_maupun_diajukan(): void
    {
        foreach (['dikirim', 'selesai'] as $status) {
            $pesanan = $this->pesanan($status);

            $this->actingAs($this->user)
                ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                    'alasan' => 'Berubah pikiran',
                ])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan');

            $this->actingAs($this->user)
                ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan', [
                    'alasan' => 'Berubah pikiran',
                ])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan');

            $this->assertSame(0, CancellationRequest::query()->where('order_id', $pesanan->id)->count());
        }
    }

    public function test_alasan_pembatalan_wajib_diisi(): void
    {
        $pesanan = $this->pesanan();

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan')
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan');

        $this->assertSame('menunggu_pembayaran', $pesanan->refresh()->status);
    }

    public function test_tidak_bisa_membatalkan_pesanan_milik_orang_lain(): void
    {
        $pesanan = $this->pesanan('menunggu_pembayaran', [], User::factory()->create());

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan', [
                'alasan' => 'Berubah pikiran',
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Pesanan tidak ditemukan');

        $this->assertSame('menunggu_pembayaran', $pesanan->refresh()->status);
    }

    public function test_tamu_ditolak_di_kedua_endpoint(): void
    {
        $pesanan = $this->pesanan();

        $this->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/batalkan')->assertUnauthorized();
        $this->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan')->assertUnauthorized();
    }

    public function test_user_mengajukan_permohonan_setelah_lunas(): void
    {
        $admin = $this->admin();
        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan, 'lunas');

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan', [
                'alasan' => 'Barang tidak sesuai harapan',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'menunggu_persetujuan')
            ->assertJsonPath('data.alasan', 'Barang tidak sesuai harapan');

        $permohonan = CancellationRequest::query()->where('order_id', $pesanan->id)->first();
        $this->assertNotNull($permohonan);
        $this->assertSame('menunggu_persetujuan', $permohonan->status);
        $this->assertSame($this->user->id, $permohonan->user_id);

        // FR-ORDR-02 #2: pesanan tetap berjalan sampai Admin memutuskan.
        $this->assertSame('diproses', $pesanan->refresh()->status);

        // "memberi tahu Admin Ecommerce" - notifikasi in-app ke seluruh Admin.
        $this->assertSame(
            1,
            Notification::query()
                ->where('user_id', $admin->id)
                ->where('tipe', 'permohonan_pembatalan')
                ->count(),
        );
    }

    public function test_permohonan_bisa_diajukan_pada_tahap_sebelum_kirim(): void
    {
        foreach (['diproses', 'sedang_dicetak', 'siap_kirim'] as $status) {
            $pesanan = $this->pesanan($status);
            $this->pembayaran($pesanan, 'lunas');

            $this->actingAs($this->user)
                ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan', [
                    'alasan' => 'Berubah pikiran',
                ])
                ->assertCreated();

            $this->assertSame(1, CancellationRequest::query()->where('order_id', $pesanan->id)->count());
        }
    }

    public function test_permohonan_ganda_ditolak(): void
    {
        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan, 'lunas');
        $this->permohonan($pesanan);

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan', [
                'alasan' => 'Alasan kedua',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Permohonan pembatalan Anda sedang diproses');

        $this->assertSame(1, CancellationRequest::query()->where('order_id', $pesanan->id)->count());
    }

    public function test_permohonan_tidak_bisa_diajukan_sebelum_lunas(): void
    {
        $pesanan = $this->pesanan('menunggu_pembayaran');

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan', [
                'alasan' => 'Berubah pikiran',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pesanan belum dibayar, gunakan pembatalan pesanan');

        $this->assertSame(0, CancellationRequest::query()->where('order_id', $pesanan->id)->count());
    }

    public function test_alasan_permohonan_wajib_diisi(): void
    {
        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan, 'lunas');

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan')
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan');

        $this->assertSame(0, CancellationRequest::query()->where('order_id', $pesanan->id)->count());
    }

    public function test_tidak_bisa_mengajukan_untuk_pesanan_orang_lain(): void
    {
        $pesanan = $this->pesanan('diproses', [], User::factory()->create());

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/permohonan-pembatalan', [
                'alasan' => 'Berubah pikiran',
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Pesanan tidak ditemukan');
    }

    public function test_detail_pesanan_menampilkan_pilihan_sesuai_tahap(): void
    {
        $sebelumLunas = $this->pesanan('menunggu_pembayaran');
        $setelahLunas = $this->pesanan('diproses');
        $this->pembayaran($setelahLunas, 'lunas');
        $dikirim = $this->pesanan('dikirim');

        $this->actingAs($this->user)
            ->getJson('/pesanan/'.$sebelumLunas->nomor_pesanan)
            ->assertOk()
            ->assertJsonPath('data.pembatalan.bisa_batalkan', true)
            ->assertJsonPath('data.pembatalan.bisa_ajukan', false)
            ->assertJsonPath('data.pembatalan.permohonan', null);

        $this->actingAs($this->user)
            ->getJson('/pesanan/'.$setelahLunas->nomor_pesanan)
            ->assertOk()
            ->assertJsonPath('data.pembatalan.bisa_batalkan', false)
            ->assertJsonPath('data.pembatalan.bisa_ajukan', true);

        $this->actingAs($this->user)
            ->getJson('/pesanan/'.$dikirim->nomor_pesanan)
            ->assertOk()
            ->assertJsonPath('data.pembatalan.bisa_batalkan', false)
            ->assertJsonPath('data.pembatalan.bisa_ajukan', false);

        $this->permohonan($setelahLunas);

        $this->actingAs($this->user)
            ->getJson('/pesanan/'.$setelahLunas->nomor_pesanan)
            ->assertOk()
            ->assertJsonPath('data.pembatalan.bisa_ajukan', false)
            ->assertJsonPath('data.pembatalan.permohonan.status', 'menunggu_persetujuan')
            ->assertJsonPath('data.pembatalan.permohonan.alasan', 'Berubah pikiran');
    }

    public function test_pengiriman_ditahan_selama_permohonan_menunggu(): void
    {
        $admin = $this->admin();
        $pesanan = $this->pesanan('diproses', ['nomor_resi' => null]);
        $this->pembayaran($pesanan, 'lunas');
        $this->permohonan($pesanan);

        // FR-ORDR-03 #6: Siap Kirim ditahan.
        $this->actingAs($admin)
            ->postJson('/admin/pesanan/'.$pesanan->nomor_pesanan.'/siap-kirim')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Selesaikan permohonan pembatalan terlebih dahulu');

        $this->assertSame('diproses', $pesanan->refresh()->status);

        // FR-ORDR-04 #1: input resi juga ditahan.
        $pesanan->update(['status' => 'siap_kirim']);

        $this->actingAs($admin)
            ->postJson('/admin/pesanan/'.$pesanan->nomor_pesanan.'/kirim', [
                'nomor_resi' => 'JNE-123',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Selesaikan permohonan pembatalan terlebih dahulu');

        $this->assertSame('siap_kirim', $pesanan->refresh()->status);
        $this->assertNull($pesanan->nomor_resi);
    }

    public function test_pengiriman_boleh_lagi_setelah_permohonan_ditolak(): void
    {
        $admin = $this->admin();
        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan, 'lunas');
        $this->permohonan($pesanan, 'ditolak');

        $this->actingAs($admin)
            ->postJson('/admin/pesanan/'.$pesanan->nomor_pesanan.'/siap-kirim')
            ->assertOk()
            ->assertJsonPath('data.status', 'siap_kirim');
    }
}
