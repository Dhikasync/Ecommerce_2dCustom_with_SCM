<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ORDR-01 langkah 3: timer batas bayar CMP-17 + aksi pembayaran di detail.
 * - Timer hanya saat Menunggu Pembayaran: sisa waktu, tanggal tenggat WIB,
 *   status normal / mendesak (< 1 jam) / kedaluwarsa (bukan 00:00:00 diam).
 * - Tombol Bayar Sekarang (Primary, credit-card) + Cek Status Pembayaran
 *   (Secondary, refresh-cw); Snap.js dimuat dengan client_key dari server.
 * - Tombol dan timer tidak tampil untuk status pesanan lain.
 */
class PesananPembayaranStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'user']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_detail_menunggu_pembayaran_menampilkan_timer_tombol_dan_konfigurasi_snap(): void
    {
        config([
            'services.midtrans.client_key' => 'client-uji',
            'services.midtrans.is_production' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 10, 28, 16, 0, 0, 'Asia/Jakarta'));

        $pesanan = $this->pesanan([
            'nomor_pesanan' => 'INV-BAYAR',
            'status' => 'menunggu_pembayaran',
            'kadaluwarsa_pada' => Carbon::create(2026, 10, 29, 15, 52, 0, 'Asia/Jakarta'),
        ]);

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-BAYAR')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $akar = $xpath->query('//*[@data-pesanan-detail]')->item(0);
        $this->assertNotNull($akar);

        $this->assertSame(route('pembayaran.buat', 'INV-BAYAR'), $akar->getAttribute('data-url-pembayaran'));
        $this->assertSame(route('pembayaran.cek', 'INV-BAYAR'), $akar->getAttribute('data-url-cek-pembayaran'));
        $this->assertSame('https://app.sandbox.midtrans.com/snap/snap.js', $akar->getAttribute('data-snap-url'));
        $this->assertSame('client-uji', $akar->getAttribute('data-client-key'));
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));

        $timer = $xpath->query('.//*[@data-countdown-pembayaran]', $akar)->item(0);
        $this->assertNotNull($timer);
        $this->assertSame($pesanan->kadaluwarsa_pada->toIso8601String(), $timer->getAttribute('data-kadaluwarsa'));
        $this->assertSame('normal', $timer->getAttribute('data-status-countdown'));
        $this->assertStringContainsString('Sisa waktu pembayaran:', $timer->textContent);
        $this->assertStringContainsString('23:52:00', $timer->textContent);
        $this->assertStringContainsString('Berakhir 29 Oktober 2026, 15:52 WIB', $timer->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="clock"]', $timer)->item(0));
        $this->assertSame(0, $xpath->query('.//i[@data-lucide="triangle-alert"]', $timer)->length);
        $this->assertSame(0, $xpath->query('.//i[@data-lucide="circle-x"]', $timer)->length);

        $statusLabel = $xpath->query('.//*[@data-label-status-countdown]', $timer)->item(0);
        $this->assertNotNull($statusLabel);
        $this->assertTrue($statusLabel->hasAttribute('hidden'));

        $aksi = $xpath->query('.//*[@data-aksi-pembayaran]', $akar)->item(0);
        $this->assertNotNull($aksi);

        $bayar = $xpath->query('.//button[@data-bayar-sekarang]', $aksi)->item(0);
        $this->assertNotNull($bayar);
        $this->assertSame('button', $bayar->tagName);
        $this->assertSame('button', $bayar->getAttribute('type'));
        $this->assertStringContainsString('Bayar Sekarang', $bayar->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="credit-card"]', $bayar)->item(0));

        $cek = $xpath->query('.//button[@data-cek-status-pembayaran]', $aksi)->item(0);
        $this->assertNotNull($cek);
        $this->assertSame('button', $cek->getAttribute('type'));
        $this->assertStringContainsString('Cek Status Pembayaran', $cek->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="refresh-cw"]', $cek)->item(0));

        $pesan = $xpath->query('.//*[@data-pesan-pembayaran]', $aksi)->item(0);
        $this->assertNotNull($pesan);
        $this->assertTrue($pesan->hasAttribute('hidden'));
        $this->assertSame('alert', $pesan->getAttribute('role'));

        // Mode produksi memakai URL Snap produksi.
        config(['services.midtrans.is_production' => true]);

        $xpathProduksi = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/INV-BAYAR')->getContent()
        );
        $this->assertSame(
            'https://app.midtrans.com/snap/snap.js',
            $xpathProduksi->query('//*[@data-pesanan-detail]')->item(0)->getAttribute('data-snap-url')
        );
    }

    public function test_timer_mendesak_dan_kedaluwarsa_sesuai_status(): void
    {
        $pesanan = $this->pesanan([
            'nomor_pesanan' => 'INV-TIMER',
            'status' => 'menunggu_pembayaran',
            'kadaluwarsa_pada' => Carbon::create(2026, 10, 29, 15, 52, 0, 'Asia/Jakarta'),
        ]);

        // Mendesak: sisa 22 menit (< 1 jam).
        Carbon::setTestNow(Carbon::create(2026, 10, 29, 15, 30, 0, 'Asia/Jakarta'));

        $xpath = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/INV-TIMER')->getContent()
        );
        $timer = $xpath->query('//*[@data-countdown-pembayaran]')->item(0);
        $this->assertNotNull($timer);
        $this->assertSame('mendesak', $timer->getAttribute('data-status-countdown'));
        $this->assertStringContainsString('Sisa waktu pembayaran:', $timer->textContent);
        $this->assertStringContainsString('00:22:00', $timer->textContent);
        $this->assertStringContainsString('Segera berakhir', $timer->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="triangle-alert"]', $timer)->item(0));
        $label = $xpath->query('.//*[@data-label-status-countdown]', $timer)->item(0);
        $this->assertNotNull($label);
        $this->assertFalse($label->hasAttribute('hidden'));

        // Kedaluwarsa: bukan 00:00:00 diam-diam.
        Carbon::setTestNow(Carbon::create(2026, 10, 29, 16, 0, 0, 'Asia/Jakarta'));

        $xpath = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/INV-TIMER')->getContent()
        );
        $timer = $xpath->query('//*[@data-countdown-pembayaran]')->item(0);
        $this->assertNotNull($timer);
        $this->assertSame('kedaluwarsa', $timer->getAttribute('data-status-countdown'));
        $this->assertStringContainsString('Waktu habis', $timer->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="circle-x"]', $timer)->item(0));
        $angka = $xpath->query('.//*[@data-angka-countdown]', $timer)->item(0);
        $this->assertNotNull($angka);
        $this->assertTrue($angka->hasAttribute('hidden'));

        $this->assertSame($pesanan->nomor_pesanan, 'INV-TIMER');
    }

    public function test_timer_dan_tombol_bayar_tidak_tampil_untuk_status_lain(): void
    {
        $diproses = $this->pesanan([
            'nomor_pesanan' => 'INV-DIPROSES',
            'status' => 'diproses',
        ]);
        $this->tagihan($diproses, 'lunas');

        $xpath = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/INV-DIPROSES')->getContent()
        );
        $this->assertSame(0, $xpath->query('//*[@data-countdown-pembayaran]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-aksi-pembayaran]')->length);
        $this->assertSame(0, $xpath->query('//button[@data-bayar-sekarang]')->length);
        $this->assertSame(0, $xpath->query('//button[@data-cek-status-pembayaran]')->length);

        // Pesanan custom yang desainnya belum disetujui tidak boleh dibayar.
        $varian = $this->varian('custom');
        $desain = Design::create([
            'user_id' => $this->user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => null,
            'status' => 'menunggu_validasi',
        ]);
        $validasi = $this->pesanan([
            'nomor_pesanan' => 'INV-VALIDASI',
            'status' => 'menunggu_validasi',
        ], $varian, $desain->id);

        $xpath = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/INV-VALIDASI')->getContent()
        );
        $this->assertSame(0, $xpath->query('//*[@data-countdown-pembayaran]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-aksi-pembayaran]')->length);
        $this->assertSame($validasi->nomor_pesanan, 'INV-VALIDASI');
    }

    public function test_skrip_pesanan_menangani_countdown_snap_dan_cek_status(): void
    {
        $this->assertFileExists(resource_path('js/pesanan.js'));

        $js = file_get_contents(resource_path('js/pesanan.js'));

        foreach ([
            'data-countdown-pembayaran',
            'data-kadaluwarsa',
            'data-url-pembayaran',
            'data-url-cek-pembayaran',
            'data-url-login',
            'data-bayar-sekarang',
            'data-cek-status-pembayaran',
            'data-pesan-pembayaran',
            'data-snap-url',
            'data-client-key',
            'snap.pay',
            'onSuccess',
            'onPending',
            'onClose',
            'Sisa waktu pembayaran:',
            'Segera berakhir',
            'Waktu habis',
            '1000',
            'window.axios.post',
            'Memproses Pembayaran...',
            'Bayar Sekarang',
            'Cek Status Pembayaran',
            'window.location.reload',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di pesanan.js.");
        }

        $this->assertStringContainsString(
            "import './pesanan'",
            file_get_contents(resource_path('js/app.js'))
        );
    }

    private function varian(string $tipe = 'jadi'): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $tipe === 'custom' ? 'Tote Bag Custom' : 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => $tipe,
            'harga_dasar' => 20000,
            'sla_hari' => $tipe === 'custom' ? 5 : null,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function pesanan(array $ganti = [], ?Variant $varian = null, ?int $designId = null): Order
    {
        $varian ??= $this->varian();

        $pesanan = Order::create(array_merge([
            'user_id' => $this->user->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_pembayaran',
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'diskon_voucher' => 0,
            'total' => 48000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
            'kadaluwarsa_pada' => now()->addDay(),
        ], $ganti));

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'design_id' => $designId,
            'nama_produk' => $varian->product->nama,
            'nama_varian' => 'M / Hitam',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 20000,
        ]);

        OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => null,
            'status_baru' => $pesanan->status,
            'diubah_oleh' => $this->user->id,
        ]);

        return $pesanan;
    }

    private function tagihan(Order $pesanan, string $status): Payment
    {
        return Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-snap-uji',
            'jumlah' => $pesanan->total,
            'status' => $status,
            'kadaluwarsa_pada' => $pesanan->kadaluwarsa_pada,
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
