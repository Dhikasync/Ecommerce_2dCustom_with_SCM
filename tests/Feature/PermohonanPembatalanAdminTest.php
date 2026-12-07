<?php

namespace Tests\Feature;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\AuditLog;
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
 * FR-ORDR-06 #1-#4 (user-story.md:632-646), srs.md:731-732 dan Lampiran A:
 * Admin Ecommerce melihat permohonan pembatalan, menyetujui dengan pilihan
 * perlakuan stok, atau menolak dengan alasan wajib. #5 (penahanan pengiriman)
 * dan #6 (permohonan ganda) sudah dibuktikan di PembatalanPesananTest.
 */
class PermohonanPembatalanAdminTest extends TestCase
{
    use RefreshDatabase;

    private const REFUND = 'https://api.sandbox.midtrans.com/v2/*/refund';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-kunci-uji',
            'services.midtrans.is_production' => false,
        ]);

        $this->user = User::factory()->create(['role' => 'user', 'name' => 'Pembeli Uji']);
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Ecommerce']);
    }

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function varian(int $stokFisik = 8): Variant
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
            'stok_fisik' => $stokFisik,
            // Lunas sudah mengonversi reservasi, jadi pembatalan setelah Lunas
            // tidak menyentuh Stok Direservasi lagi.
            'stok_direservasi' => 0,
        ]);
    }

    /** @param array<string, mixed> $ganti */
    private function pesanan(
        string $status = 'diproses',
        ?Variant $varian = null,
        array $ganti = [],
    ): Order {
        $varian ??= $this->varian();

        $pesanan = Order::create(array_merge([
            'user_id' => $this->user->id,
            'nomor_pesanan' => 'INV-ADM-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'diskon_voucher' => 0,
            'total' => 48000,
            'nama_penerima' => 'Pembeli Uji',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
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

    private function pembayaran(Order $pesanan, string $status = 'lunas'): Payment
    {
        return Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-snap-uji',
            'transaction_id' => 'transaksi-'.strtoupper((string) Str::ulid()),
            'metode' => 'bank_transfer',
            'jumlah' => $pesanan->total,
            'status' => $status,
            'dibayar_pada' => $status === 'lunas' ? now()->subDay() : null,
        ]);
    }

    /** @param array<string, mixed> $ganti */
    private function permohonan(Order $pesanan, string $status = 'menunggu_persetujuan', array $ganti = []): CancellationRequest
    {
        return CancellationRequest::create(array_merge([
            'order_id' => $pesanan->id,
            'user_id' => $pesanan->user_id,
            'alasan' => 'Berubah pikiran',
            'status' => $status,
            // Constraint DB: ditolak wajib punya alasan, disetujui wajib punya
            // pilihan perlakuan stok.
            'alasan_penolakan' => $status === 'ditolak' ? 'Sudah masuk produksi' : null,
            'stok_dikembalikan' => $status === 'disetujui' ? true : null,
        ], $ganti));
    }

    private function fakedRefundBerhasil(): void
    {
        Http::fake(['*' => Http::response([
            'status_code' => '200',
            'transaction_status' => 'refunded',
        ])]);
    }

    // ---------------------------------------------------------------
    // FR-ORDR-06 #1: daftar permohonan untuk Admin Ecommerce
    // ---------------------------------------------------------------

    public function test_admin_melihat_permohonan_menunggu_urut_terlama(): void
    {
        $lama = $this->permohonan($this->pesanan());
        $baru = $this->permohonan($this->pesanan());

        CancellationRequest::query()->whereKey($lama->id)->update(['created_at' => now()->subDays(2)]);
        CancellationRequest::query()->whereKey($baru->id)->update(['created_at' => now()->subDay()]);

        // Permohonan yang sudah diputuskan bukan lagi antrean.
        $this->permohonan($this->pesanan(), 'ditolak');

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/permohonan-pembatalan')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $lama->id)
            ->assertJsonPath('data.0.nomor_pesanan', $lama->order->nomor_pesanan)
            ->assertJsonPath('data.0.user.name', 'Pembeli Uji')
            ->assertJsonPath('data.0.alasan', 'Berubah pikiran')
            ->assertJsonPath('data.0.tahap_pesanan', 'diproses')
            ->assertJsonPath('data.1.id', $baru->id);
    }

    public function test_daftar_permohonan_hanya_untuk_admin_ecommerce(): void
    {
        $this->actingAs($this->user)
            ->getJson('/admin/permohonan-pembatalan')
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->getJson('/admin/permohonan-pembatalan')
            ->assertForbidden();
    }

    public function test_guest_tidak_bisa_membuka_permohonan_pembatalan(): void
    {
        $this->getJson('/admin/permohonan-pembatalan')->assertUnauthorized();

        $this->postJson('/admin/permohonan-pembatalan/1/setujui', [
            'stok_dikembalikan' => true,
        ])->assertUnauthorized();

        $this->postJson('/admin/permohonan-pembatalan/1/tolak', [
            'alasan_penolakan' => 'Tidak ada',
        ])->assertUnauthorized();
    }

    public function test_setujui_dan_tolak_permohonan_tidak_ada_dijawab_404(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->postJson('/admin/permohonan-pembatalan/999/setujui', ['stok_dikembalikan' => true])
            ->assertNotFound()
            ->assertJsonPath('message', 'Permohonan pembatalan tidak ditemukan');

        $this->actingAs($admin)
            ->postJson('/admin/permohonan-pembatalan/999/tolak', ['alasan_penolakan' => 'Tidak ada'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Permohonan pembatalan tidak ditemukan');
    }

    // ---------------------------------------------------------------
    // FR-ORDR-06 #2: menyetujui + perlakuan stok + refund + notifikasi
    // ---------------------------------------------------------------

    public function test_setujui_dengan_stok_dikembalikan(): void
    {
        $this->fakedRefundBerhasil();

        $varian = $this->varian();
        $pesanan = $this->pesanan('diproses', $varian);
        $bayar = $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Permohonan pembatalan disetujui')
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.stok_dikembalikan', true)
            ->assertJsonPath('data.status_pesanan', 'dibatalkan');

        // Lampiran A: Disetujui adalah status akhir permohonan.
        $segar = $permohonan->refresh();
        $this->assertSame('disetujui', $segar->status);
        $this->assertTrue($segar->stok_dikembalikan);
        $this->assertNotNull($segar->diputuskan_oleh);

        // Pesanan Dibatalkan dan alasannya bisa dibaca User.
        $pesananSegar = $pesanan->refresh();
        $this->assertSame('dibatalkan', $pesananSegar->status);
        $this->assertSame('Berubah pikiran', $pesananSegar->alasan_pembatalan);

        // NFR-SEC-07: keputusan Admin tercatat dengan pelaku dan waktu.
        $riwayat = OrderStatusHistory::query()
            ->where('order_id', $pesanan->id)
            ->where('status_baru', 'dibatalkan')
            ->first();
        $this->assertNotNull($riwayat);
        $this->assertSame('diproses', $riwayat->status_lama);
        $this->assertSame($segar->diputuskan_oleh, $riwayat->diubah_oleh);

        // FR-SCM-01 #3 + #5: Stok Fisik bertambah dan tercatat di kartu stok.
        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $gerak = StockMovement::query()
            ->where('variant_id', $varian->id)
            ->where('tipe', 'pembatalan')
            ->first();
        $this->assertNotNull($gerak);
        $this->assertSame(2, $gerak->jumlah_masuk);
        $this->assertSame(0, $gerak->jumlah_keluar);
        $this->assertSame(10, $gerak->stok_fisik_setelah);

        // FR-PAYM-04 #2: refund penuh sebesar nominal yang dibayar.
        $bayarSegar = $bayar->refresh();
        $this->assertSame('dikembalikan', $bayarSegar->status);
        $this->assertSame(48000, $bayarSegar->jumlah_dikembalikan);
        $this->assertNotNull($bayarSegar->dikembalikan_pada);

        Http::assertSent(fn (HttpRequest $request) => $request->method() === 'POST'
            && str_contains($request->url(), '/refund')
            && $request['amount'] === 48000
            && $request['refund_key'] === 'refund-'.$pesanan->nomor_pesanan);

        // AC #2: User menerima notifikasi.
        $this->assertSame(
            1,
            Notification::query()
                ->where('user_id', $this->user->id)
                ->where('judul', 'Permohonan pembatalan disetujui')
                ->count(),
        );
        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => $mail->hasTo($this->user->email));
    }

    public function test_setujui_dengan_stok_tidak_dikembalikan(): void
    {
        $this->fakedRefundBerhasil();

        $varian = $this->varian();
        $pesanan = $this->pesanan('sedang_dicetak', $varian);
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_dikembalikan', false);

        $this->assertSame(8, $varian->refresh()->stok_fisik);

        // SRS: keputusan "tidak dikembalikan" tetap tercatat di histori stok.
        $gerak = StockMovement::query()
            ->where('variant_id', $varian->id)
            ->where('tipe', 'pembatalan')
            ->first();
        $this->assertNotNull($gerak);
        $this->assertSame(0, $gerak->jumlah_masuk);
        $this->assertSame(8, $gerak->stok_fisik_setelah);
        $this->assertStringContainsString('tidak dikembalikan', $gerak->alasan);

        // Kebijakan stok tidak membatalkan hak refund.
        $this->assertSame('dikembalikan', $pesanan->payments()->first()->status);
    }

    public function test_setujui_pesanan_siap_kirim_tetap_boleh(): void
    {
        $this->fakedRefundBerhasil();

        $pesanan = $this->pesanan('siap_kirim');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertOk();

        $this->assertSame('dibatalkan', $pesanan->refresh()->status);
    }

    public function test_setujui_wajib_memilih_perlakuan_stok(): void
    {
        Http::fake();

        $pesanan = $this->pesanan();
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Perlakuan stok wajib dipilih')
            ->assertJsonPath('errors.stok_dikembalikan.0', 'Perlakuan stok wajib dipilih');

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        $this->assertSame('diproses', $pesanan->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_setujui_ditolak_bila_pesanan_sudah_dikirim_atau_selesai(): void
    {
        Http::fake();

        foreach (['dikirim', 'selesai'] as $status) {
            $pesanan = $this->pesanan($status);
            $this->pembayaran($pesanan);
            $permohonan = $this->permohonan($pesanan);

            $this->actingAs($this->adminEcommerce())
                ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                    'stok_dikembalikan' => true,
                ])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan');

            $this->assertSame($status, $pesanan->refresh()->status);
            $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        }

        Http::assertNothingSent();
    }

    public function test_permohonan_yang_sudah_diputuskan_tidak_bisa_disetujui_lagi(): void
    {
        Http::fake();

        $pesanan = $this->pesanan();
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan, 'ditolak');

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Permohonan pembatalan sudah diputuskan');

        $this->assertSame('ditolak', $permohonan->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_refund_gagal_membuat_persetujuan_tidak_berlaku(): void
    {
        Http::fake(['*' => Http::response(['status_message' => 'Refund rejected'], 500)]);

        $varian = $this->varian();
        $pesanan = $this->pesanan('diproses', $varian);
        $bayar = $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertStatus(502)
            ->assertJsonPath('message', 'Refund belum dapat diproses, silakan coba lagi');

        // Tidak ada keputusan setengah jadi: pesanan, stok, kartu stok, dan
        // pembayaran tetap seperti sebelum Admin menekan Setujui.
        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        $this->assertSame('diproses', $pesanan->refresh()->status);
        $this->assertSame(8, $varian->refresh()->stok_fisik);
        $this->assertSame('lunas', $bayar->refresh()->status);
        $this->assertNull($bayar->dikembalikan_pada);
        $this->assertSame(0, StockMovement::query()->where('tipe', 'pembatalan')->count());
        $this->assertSame(0, OrderStatusHistory::query()->where('status_baru', 'dibatalkan')->count());
        $this->assertSame(0, Notification::query()->count());
        Mail::assertNothingSent();
    }

    // ---------------------------------------------------------------
    // FR-ORDR-06 #3/#4: menolak dengan alasan wajib
    // ---------------------------------------------------------------

    public function test_tolak_menyimpan_alasan_dan_tidak_mengubah_pesanan(): void
    {
        Http::fake();

        $varian = $this->varian();
        $pesanan = $this->pesanan('diproses', $varian);
        $bayar = $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/tolak', [
                'alasan_penolakan' => 'Barang sudah masuk produksi',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Permohonan pembatalan ditolak')
            ->assertJsonPath('data.status', 'ditolak')
            ->assertJsonPath('data.status_pesanan', 'diproses');

        $segar = $permohonan->refresh();
        $this->assertSame('ditolak', $segar->status);
        $this->assertSame('Barang sudah masuk produksi', $segar->alasan_penolakan);
        $this->assertSame($admin->id, $segar->diputuskan_oleh);

        // AC #3: pesanan tetap pada tahap sebelumnya.
        $this->assertSame('diproses', $pesanan->refresh()->status);
        $this->assertSame(8, $varian->refresh()->stok_fisik);
        $this->assertSame('lunas', $bayar->refresh()->status);
        $this->assertSame(0, StockMovement::query()->where('tipe', 'pembatalan')->count());
        Http::assertNothingSent();

        // AC #3: notifikasi berisi alasan penolakan.
        $notifikasi = Notification::query()
            ->where('user_id', $this->user->id)
            ->where('judul', 'Permohonan pembatalan ditolak')
            ->first();
        $this->assertNotNull($notifikasi);
        $this->assertStringContainsString('Barang sudah masuk produksi', $notifikasi->pesan);

        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => $mail->hasTo($this->user->email));
    }

    /** NFR-SEC-07: persetujuan pembatalan adalah aksi sensitif Admin. */
    public function test_setujui_mencatat_jejak_audit(): void
    {
        $this->fakedRefundBerhasil();

        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertOk();

        $jejak = AuditLog::sole();
        $this->assertSame($admin->id, $jejak->user_id);
        $this->assertSame('persetujuan_pembatalan', $jejak->aksi);
        $this->assertSame('cancellation_requests', $jejak->entitas);
        $this->assertSame($permohonan->id, $jejak->entitas_id);
        $this->assertSame([
            'status' => 'menunggu_persetujuan',
            'status_pesanan' => 'diproses',
            'stok_dikembalikan' => null,
        ], $jejak->data_lama);
        $this->assertSame([
            'status' => 'disetujui',
            'status_pesanan' => 'dibatalkan',
            'stok_dikembalikan' => true,
        ], $jejak->data_baru);
    }

    /** Penolakan juga keputusan sensitif, jadi ikut berjejak. */
    public function test_tolak_mencatat_jejak_audit(): void
    {
        Http::fake();

        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/tolak', [
                'alasan_penolakan' => 'Barang sudah masuk produksi',
            ])
            ->assertOk();

        $jejak = AuditLog::sole();
        $this->assertSame($admin->id, $jejak->user_id);
        $this->assertSame('penolakan_pembatalan', $jejak->aksi);
        $this->assertSame('cancellation_requests', $jejak->entitas);
        $this->assertSame($permohonan->id, $jejak->entitas_id);
        $this->assertSame(['status' => 'menunggu_persetujuan'], $jejak->data_lama);
        $this->assertSame([
            'status' => 'ditolak',
            'alasan_penolakan' => 'Barang sudah masuk produksi',
        ], $jejak->data_baru);
    }

    public function test_refund_gagal_tidak_meninggalkan_jejak_audit(): void
    {
        Http::fake(['*' => Http::response(['status_message' => 'Refund rejected'], 500)]);

        $pesanan = $this->pesanan('diproses');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertStatus(502);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_alasan_penolakan_wajib_diisi(): void
    {
        $pesanan = $this->pesanan();
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/tolak')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Alasan penolakan wajib diisi')
            ->assertJsonPath('errors.alasan_penolakan.0', 'Alasan penolakan wajib diisi');

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        $this->assertNull($permohonan->alasan_penolakan);
    }

    public function test_alasan_penolakan_spasi_saja_ditolak(): void
    {
        $pesanan = $this->pesanan();
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/tolak', [
                'alasan_penolakan' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Alasan penolakan wajib diisi');

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
    }

    public function test_permohonan_yang_sudah_diputuskan_tidak_bisa_ditolak_lagi(): void
    {
        $pesanan = $this->pesanan();
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan, 'disetujui');

        $this->actingAs($this->adminEcommerce())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/tolak', [
                'alasan_penolakan' => 'Terlambat',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Permohonan pembatalan sudah diputuskan');

        $this->assertSame('disetujui', $permohonan->refresh()->status);
    }

    public function test_keputusan_hanya_bisa_dilakukan_admin_ecommerce(): void
    {
        $pesanan = $this->pesanan();
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->user)
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/setujui', [
                'stok_dikembalikan' => true,
            ])
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->postJson('/admin/permohonan-pembatalan/'.$permohonan->id.'/tolak', [
                'alasan_penolakan' => 'Bukan wewenang saya',
            ])
            ->assertForbidden();

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
    }
}
