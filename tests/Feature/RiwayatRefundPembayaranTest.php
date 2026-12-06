<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Services\Pembayaran\RefundPembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-PAYM-04 #1/#2/#3 (user-story.md:544-555), srs.md:694 dan Lampiran A:
 * User melihat riwayat transaksi + status refund, mengunduh bukti bayar untuk
 * transaksi Lunas, dan refund atas pembatalan yang disetujui sebesar nominal
 * yang dibayar. FR-SCM-05 #6: koreksi negatif pada periode refund.
 */
class RiwayatRefundPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private const REFUND = 'https://api.sandbox.midtrans.com/v2/*/refund';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-kunci-uji',
            'services.midtrans.is_production' => false,
        ]);

        $this->user = User::factory()->create(['role' => 'user']);
    }

    private function pesanan(string $nomor = 'INV-1', ?User $pemilik = null, string $status = 'selesai'): Order
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        $varian = $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => 50000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 20,
            'stok_direservasi' => 0,
        ]);

        $pesanan = Order::create([
            'user_id' => ($pemilik ?? $this->user)->id,
            'nomor_pesanan' => $nomor,
            'status' => $status,
            'subtotal_barang' => 100000,
            'ongkir' => 10000,
            'diskon_voucher' => 0,
            'total' => 110000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
            'dibayar_pada' => null,
        ]);

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'TOTE-1',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 50000,
        ]);

        return $pesanan;
    }

    /** @param array<string, mixed> $ganti */
    private function bayar(Order $pesanan, string $status = 'lunas', array $ganti = []): Payment
    {
        return Payment::create(array_merge([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-snap-uji',
            'jumlah' => 110000,
            'metode' => 'bank_transfer',
            'status' => $status,
            'dibayar_pada' => $status === 'lunas' ? '2026-12-01 09:00:00' : null,
        ], $ganti));
    }

    private function lunasDikembalikan(Order $pesanan, int $jumlah, string $waktuRefund): Payment
    {
        return $this->bayar($pesanan, 'dikembalikan', [
            'dibayar_pada' => '2026-12-01 09:00:00',
            'dikembalikan_pada' => $waktuRefund,
            'jumlah_dikembalikan' => $jumlah,
        ]);
    }

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    // ---------------------------------------------------------------
    // FR-PAYM-04 #1: riwayat transaksi milik User sendiri
    // ---------------------------------------------------------------

    public function test_riwayat_menampilkan_transaksi_milik_sendiri_terbaru_dulu(): void
    {
        $lunas = $this->pesanan('INV-1');
        $this->travelTo(now()->subDay());
        $satu = $this->bayar($lunas);

        $belum = $this->pesanan('INV-2', status: 'menunggu_pembayaran');
        $this->travelBack();
        $dua = $this->bayar($belum, 'belum_dibayar', ['dibayar_pada' => null]);

        // Milik orang lain tidak boleh muncul.
        $this->bayar($this->pesanan('INV-3', User::factory()->create()));

        $res = $this->actingAs($this->user)
            ->getJson('/riwayat-pembayaran')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $dua->id)
            ->assertJsonPath('data.0.nomor_pesanan', 'INV-2')
            ->assertJsonPath('data.0.status', 'belum_dibayar')
            ->assertJsonPath('data.0.bisa_unduh_bukti', false)
            ->assertJsonPath('data.1.id', $satu->id)
            ->assertJsonPath('data.1.nomor_pesanan', 'INV-1')
            ->assertJsonPath('data.1.metode', 'bank_transfer')
            ->assertJsonPath('data.1.nominal', 110000)
            ->assertJsonPath('data.1.status', 'lunas')
            ->assertJsonPath('data.1.bisa_unduh_bukti', true)
            ->assertJsonPath('data.1.refund', null);

        $this->assertNotContains('INV-3', collect($res->json('data'))->pluck('nomor_pesanan')->all());
    }

    public function test_riwayat_menampilkan_status_refund_bila_ada(): void
    {
        $pesanan = $this->pesanan('INV-1');
        $this->lunasDikembalikan($pesanan, 110000, '2026-12-20 10:00:00');

        $this->actingAs($this->user)
            ->getJson('/riwayat-pembayaran')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'dikembalikan')
            ->assertJsonPath('data.0.refund.jumlah_dikembalikan', 110000)
            ->assertJsonPath('data.0.bisa_unduh_bukti', false);
    }

    public function test_riwayat_dan_bukti_ditolak_untuk_tamu(): void
    {
        $this->getJson('/riwayat-pembayaran')->assertUnauthorized();
        $this->getJson('/riwayat-pembayaran/1/bukti')->assertUnauthorized();
    }

    // ---------------------------------------------------------------
    // FR-PAYM-04 #3: unduh bukti bayar untuk transaksi Lunas
    // ---------------------------------------------------------------

    public function test_bukti_bayar_diunduh_sebagai_pdf_untuk_transaksi_lunas(): void
    {
        $pesanan = $this->pesanan('INV-1');
        $bayar = $this->bayar($pesanan);

        $res = $this->actingAs($this->user)
            ->get('/riwayat-pembayaran/'.$bayar->id.'/bukti')
            ->assertOk();

        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringContainsString(
            'attachment; filename=bukti-bayar-INV-1.pdf',
            $res->headers->get('content-disposition'),
        );
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_bukti_bayar_hanya_untuk_status_lunas(): void
    {
        $pesanan = $this->pesanan('INV-1', status: 'menunggu_pembayaran');
        $bayar = $this->bayar($pesanan, 'belum_dibayar', ['dibayar_pada' => null]);

        $this->actingAs($this->user)
            ->getJson('/riwayat-pembayaran/'.$bayar->id.'/bukti')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Bukti bayar hanya tersedia untuk pembayaran Lunas');
    }

    public function test_bukti_bayar_milik_orang_lain_dijawab_404(): void
    {
        $bayar = $this->bayar($this->pesanan('INV-1', User::factory()->create()));

        $this->actingAs($this->user)
            ->getJson('/riwayat-pembayaran/'.$bayar->id.'/bukti')
            ->assertNotFound()
            ->assertJsonPath('message', 'Pembayaran tidak ditemukan');
    }

    // ---------------------------------------------------------------
    // FR-PAYM-04 #2: mesin refund (dipanggil FR-ORDR-06 saat menyetujui)
    // ---------------------------------------------------------------

    public function test_refund_memanggil_gateway_lalu_menandai_pembayaran(): void
    {
        Http::fake(['*' => Http::response(['status_code' => '200', 'transaction_status' => 'refunded'])]);

        $pesanan = $this->pesanan('INV-1', status: 'dibatalkan');
        $bayar = $this->bayar($pesanan);

        $hasil = app(RefundPembayaran::class)->proses($pesanan, 'Permohonan pembatalan disetujui');

        $this->assertTrue($hasil['berhasil']);

        Http::assertSent(fn (HttpRequest $request) => $request->method() === 'POST'
            && str_contains($request->url(), '/refund')
            && $request['amount'] === 110000
            && $request['refund_key'] === 'refund-INV-1');

        $segar = $bayar->refresh();
        $this->assertSame('dikembalikan', $segar->status);
        $this->assertSame(110000, $segar->jumlah_dikembalikan);
        $this->assertNotNull($segar->dikembalikan_pada);
    }

    public function test_refund_tanpa_pembayaran_lunas_ditolak_tanpa_memanggil_gateway(): void
    {
        Http::fake();

        $pesanan = $this->pesanan('INV-1', status: 'dibatalkan');
        $bayar = $this->bayar($pesanan, 'belum_dibayar', ['dibayar_pada' => null]);

        $hasil = app(RefundPembayaran::class)->proses($pesanan, 'Disetujui');

        $this->assertFalse($hasil['berhasil']);
        $this->assertSame('Pembayaran Lunas tidak ditemukan', $hasil['pesan']);
        Http::assertNothingSent();
        $this->assertSame('belum_dibayar', $bayar->refresh()->status);
    }

    public function test_refund_kedua_kali_ditolak_tanpa_memanggil_gateway(): void
    {
        Http::fake();

        $pesanan = $this->pesanan('INV-1', status: 'dibatalkan');
        $this->lunasDikembalikan($pesanan, 110000, '2026-12-20 10:00:00');

        $hasil = app(RefundPembayaran::class)->proses($pesanan, 'Disetujui');

        $this->assertFalse($hasil['berhasil']);
        $this->assertSame('Pembayaran sudah dikembalikan', $hasil['pesan']);
        Http::assertNothingSent();
    }

    public function test_gateway_gagal_tidak_menandai_pembayaran_dikembalikan(): void
    {
        Http::fake(['*' => Http::response(['status_message' => 'Refund rejected'], 500)]);

        $pesanan = $this->pesanan('INV-1', status: 'dibatalkan');
        $bayar = $this->bayar($pesanan);

        $hasil = app(RefundPembayaran::class)->proses($pesanan, 'Disetujui');

        $this->assertFalse($hasil['berhasil']);
        $this->assertNotNull($hasil['pesan']);

        $segar = $bayar->refresh();
        $this->assertSame('lunas', $segar->status);
        $this->assertNull($segar->dikembalikan_pada);
        $this->assertNull($segar->jumlah_dikembalikan);
    }

    // ---------------------------------------------------------------
    // FR-SCM-05 #6: koreksi negatif pada periode refund
    // ---------------------------------------------------------------

    public function test_laporan_memuat_koreksi_negatif_pada_periode_refund(): void
    {
        $this->lunasDikembalikan($this->pesanan('INV-1'), 110000, '2026-12-20 10:00:00');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            // Pemasukan asli tetap tercatat pada periode pembayarannya.
            ->assertJsonPath('data.pemasukan.0.nominal', 110000)
            ->assertJsonPath('data.total_pemasukan', 110000)
            // Koreksi negatif jatuh pada periode refund.
            ->assertJsonPath('data.koreksi.0.nominal', -110000)
            ->assertJsonPath('data.koreksi.0.nomor_pesanan', 'INV-1')
            ->assertJsonPath('data.total_koreksi', -110000)
            ->assertJsonPath('data.laba_kotor', 0);
    }

    public function test_koreksi_tidak_ikut_di_periode_sebelum_refund(): void
    {
        $this->lunasDikembalikan($this->pesanan('INV-1'), 110000, '2026-12-20 10:00:00');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-10')
            ->assertOk()
            ->assertJsonPath('data.total_pemasukan', 110000)
            ->assertJsonPath('data.koreksi', [])
            ->assertJsonPath('data.total_koreksi', 0)
            ->assertJsonPath('data.laba_kotor', 110000);
    }

    public function test_ekspor_csv_memuat_baris_koreksi(): void
    {
        $this->lunasDikembalikan($this->pesanan('INV-1'), 110000, '2026-12-20 10:00:00');

        $isi = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan/ekspor?format=csv&dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Koreksi;20/12/2026 10:00;INV-1;', $isi);
        $this->assertStringContainsString('-110000', $isi);
        $this->assertStringContainsString('Total Koreksi;;;;-110000', $isi);
        $this->assertStringContainsString('Laba Kotor;;;;0', $isi);
    }
}
