<?php

namespace Tests\Feature;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-04 (6/7): halaman Permohonan Pembatalan untuk Admin Ecommerce.
 * FR-ORDR-06 #1-#4 + UC-42: daftar terpisah diurutkan dari yang terlama,
 * modal CMP-09 berisi persetujuan dengan perlakuan stok dan penolakan dengan
 * alasan wajib. Kontrak JSON lama tetap utuh lewat content negotiation.
 */
class AdminPermohonanPembatalanPageTest extends TestCase
{
    use RefreshDatabase;

    private const REFUND = 'https://api.sandbox.midtrans.com/v2/*/refund';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-kunci-uji',
            'services.midtrans.is_production' => false,
        ]);
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Ecommerce']);
    }

    private function pembeli(string $nama = 'Pembeli Uji'): User
    {
        return User::factory()->create(['role' => 'user', 'name' => $nama]);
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
            'stok_direservasi' => 0,
        ]);
    }

    /** @param array<string, mixed> $ganti */
    private function pesanan(
        string $status = 'diproses',
        ?Variant $varian = null,
        ?User $user = null,
        ?string $nomor = null,
        array $ganti = [],
    ): Order {
        $varian ??= $this->varian();
        $user ??= $this->pembeli();

        $pesanan = Order::create(array_merge([
            'user_id' => $user->id,
            'nomor_pesanan' => $nomor ?? 'INV-ADM-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'diskon_voucher' => 0,
            'total' => 48000,
            'nama_penerima' => $user->name,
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
    private function permohonan(
        Order $pesanan,
        string $status = 'menunggu_persetujuan',
        array $ganti = [],
    ): CancellationRequest {
        return CancellationRequest::create(array_merge([
            'order_id' => $pesanan->id,
            'user_id' => $pesanan->user_id,
            'alasan' => 'Berubah pikiran',
            'status' => $status,
            'alasan_penolakan' => $status === 'ditolak' ? 'Sudah masuk produksi' : null,
            'stok_dikembalikan' => $status === 'disetujui' ? true : null,
        ], $ganti));
    }

    private function fakedRefundBerhasil(): void
    {
        Http::fake([self::REFUND => Http::response([
            'status_code' => '200',
            'transaction_status' => 'refunded',
        ])]);
    }

    // ---------------------------------------------------------------
    // FR-ORDR-06 #1: halaman daftar permohonan
    // ---------------------------------------------------------------

    public function test_halaman_permohonan_merender_layout_admin_daftar_urut_terlama_dan_sidebar_aktif(): void
    {
        $pembeli = $this->pembeli('Siti Aminah');
        $lama = $this->permohonan($this->pesanan(
            user: $pembeli,
            nomor: 'INV-PB-LAMA',
        ), ganti: ['alasan' => 'Salah pilih varian']);
        $baru = $this->permohonan($this->pesanan(
            user: $this->pembeli('Budi Santoso'),
            nomor: 'INV-PB-BARU',
        ), ganti: ['alasan' => 'Ingin ganti warna']);

        CancellationRequest::query()->whereKey($lama->id)->update([
            'created_at' => Carbon::parse('2026-12-05 09:15'),
        ]);
        CancellationRequest::query()->whereKey($baru->id)->update([
            'created_at' => Carbon::parse('2026-12-06 14:30'),
        ]);

        $ditolak = $this->permohonan($this->pesanan(
            user: $pembeli,
            nomor: 'INV-PB-DITOLAK',
        ), 'ditolak');

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/permohonan-pembatalan')
            ->assertOk()
            ->assertViewIs('admin.permohonan-pembatalan.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-halaman-permohonan-pembatalan', false)
            ->assertSee('Permohonan Pembatalan')
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('admin.permohonan-pembatalan.index').'"', false)
            ->assertSeeInOrder(['INV-PB-LAMA', 'INV-PB-BARU'])
            ->assertDontSee('INV-PB-DITOLAK')
            ->assertSee('Siti Aminah')
            ->assertSee('Budi Santoso')
            ->assertSee('Salah pilih varian')
            ->assertSee('Ingin ganti warna')
            ->assertSee('05/12/2026 09:15 WIB')
            ->assertSee('06/12/2026 14:30 WIB')
            ->assertSee('data-permohonan-item', false)
            ->assertSee('data-permohonan-id="'.$lama->id.'"', false)
            ->assertSee('data-permohonan-id="'.$baru->id.'"', false)
            ->assertSee('data-permohonan-skeleton', false)
            ->assertSee('data-daftar-permohonan', false)
            ->assertSee('data-status-chip', false)
            ->assertSee('data-domain="pesanan"', false)
            ->assertSee('data-status="diproses"', false)
            ->assertSee('Diproses')
            ->assertSee('href="'.route('admin.pesanan.show', 'INV-PB-LAMA').'"', false)
            ->assertSee('data-buka-dialog-pembatalan="'.$lama->id.'"', false)
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertDontSee('data-dialog-pembatalan="'.$ditolak->id.'"', false);
    }

    public function test_halaman_permohonan_kosong_menampilkan_empty_state_tanpa_modal(): void
    {
        $this->permohonan($this->pesanan(nomor: 'INV-PB-SELESAI'), 'ditolak');

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/permohonan-pembatalan')
            ->assertOk()
            ->assertSee('data-permohonan-kosong', false)
            ->assertSee('Tidak ada permohonan pembatalan')
            ->assertDontSee('INV-PB-SELESAI')
            ->assertDontSee('data-permohonan-item', false)
            ->assertDontSee('data-dialog-pembatalan', false)
            ->assertDontSee('data-buka-dialog-pembatalan', false);
    }

    public function test_setiap_permohonan_menampilkan_modal_cmp_09_dengan_pilihan_stok_dan_form_tolak(): void
    {
        $pembeli = $this->pembeli('Siti Aminah');
        $pesanan = $this->pesanan(user: $pembeli, nomor: 'INV-PB-MODAL');
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/permohonan-pembatalan')
            ->assertOk()
            ->assertSee('data-dialog-pembatalan="'.$permohonan->id.'"', false)
            ->assertSee('aria-labelledby="judul-dialog-pembatalan-'.$permohonan->id.'"', false)
            ->assertSee('id="judul-dialog-pembatalan-'.$permohonan->id.'"', false)
            ->assertSee('m-auto', false)
            ->assertSee('INV-PB-MODAL')
            ->assertSee('Siti Aminah')
            ->assertSee('Berubah pikiran')
            ->assertSee('data-form-setujui-pembatalan', false)
            ->assertSee('action="'.route('admin.permohonan-pembatalan.setujui', $permohonan->id).'"', false)
            ->assertSee('data-form-tolak-pembatalan', false)
            ->assertSee('action="'.route('admin.permohonan-pembatalan.tolak', $permohonan->id).'"', false)
            ->assertSee('novalidate', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="permohonan_id"', false)
            ->assertSee('name="stok_dikembalikan"', false)
            ->assertSee('id="stok-dikembalikan-'.$permohonan->id.'-1"', false)
            ->assertSee('id="stok-dikembalikan-'.$permohonan->id.'-0"', false)
            ->assertSee('Barang masih utuh')
            ->assertSee('Stok dikembalikan ke gudang')
            ->assertSee('Sudah dicetak atau terpakai')
            ->assertSee('Stok tidak dikembalikan')
            ->assertSee('name="alasan_penolakan"', false)
            ->assertSee('id="alasan-penolakan-'.$permohonan->id.'"', false)
            ->assertSee('Alasan Penolakan')
            ->assertSee('Batal')
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertSee('aria-label="Tutup"', false)
            ->assertSee('data-tutup-dialog-pembatalan', false)
            ->assertSee('data-lucide="circle-check"', false)
            ->assertSee('data-lucide="circle-x"', false)
            ->assertDontSee('data-buka-otomatis', false)
            ->assertSee('Buka halaman pesanan')
            ->assertSee('href="'.route('admin.pesanan.show', 'INV-PB-MODAL').'"', false);
    }

    // ---------------------------------------------------------------
    // FR-ORDR-06 #2: persetujuan lewat browser
    // ---------------------------------------------------------------

    public function test_browser_setujui_dengan_stok_dikembalikan_mengubah_status_dan_kembali_dengan_toast(): void
    {
        $this->fakedRefundBerhasil();

        $admin = $this->adminEcommerce();
        $pembeli = $this->pembeli();
        $varian = $this->varian(8);
        $pesanan = $this->pesanan('diproses', $varian, $pembeli, 'INV-PB-SETUJU');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'stok_dikembalikan' => '1',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHas('success', 'Permohonan pembatalan disetujui');

        $segar = $permohonan->refresh();
        $this->assertSame('disetujui', $segar->status);
        $this->assertTrue($segar->stok_dikembalikan);
        $this->assertSame($admin->id, $segar->diputuskan_oleh);
        $this->assertSame('dibatalkan', $pesanan->refresh()->status);
        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $this->assertDatabaseHas('stock_movements', [
            'variant_id' => $varian->id,
            'tipe' => 'pembatalan',
            'jumlah_masuk' => 2,
        ]);
        $this->assertSame(1, Notification::query()->where('user_id', $pembeli->id)->count());
        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => $mail->hasTo($pembeli->email));
        Http::assertSent(fn (HttpRequest $request) => $request->method() === 'POST'
            && str_contains($request->url(), '/refund'));

        $this->actingAs($admin)
            ->get('/admin/permohonan-pembatalan')
            ->assertOk()
            ->assertSee('Tidak ada permohonan pembatalan')
            ->assertDontSee('INV-PB-SETUJU');
    }

    public function test_browser_setujui_dengan_stok_tidak_dikembalikan_mengirim_nilai_false(): void
    {
        $this->fakedRefundBerhasil();

        $admin = $this->adminEcommerce();
        $varian = $this->varian(8);
        $pesanan = $this->pesanan('sedang_dicetak', $varian, $this->pembeli(), 'INV-PB-TIDAK-STOK');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'stok_dikembalikan' => '0',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHas('success', 'Permohonan pembatalan disetujui');

        $segar = $permohonan->refresh();
        $this->assertSame('disetujui', $segar->status);
        $this->assertFalse($segar->stok_dikembalikan);
        $this->assertSame('dibatalkan', $pesanan->refresh()->status);
        $this->assertSame(8, $varian->refresh()->stok_fisik);

        $gerak = StockMovement::query()
            ->where('variant_id', $varian->id)
            ->where('tipe', 'pembatalan')
            ->sole();
        $this->assertSame(0, $gerak->jumlah_masuk);
        $this->assertStringContainsString('tidak dikembalikan', $gerak->alasan);
    }

    public function test_browser_setujui_tanpa_perlakuan_stok_kembali_dengan_galat_dan_modal_terbuka_otomatis(): void
    {
        Http::fake();

        $admin = $this->adminEcommerce();
        $varian = $this->varian(8);
        $pesanan = $this->pesanan('diproses', $varian, $this->pembeli(), 'INV-PB-STOK-KOSONG');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHasErrors(['stok_dikembalikan' => 'Perlakuan stok wajib dipilih']);

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        $this->assertSame('diproses', $pesanan->refresh()->status);
        $this->assertSame(8, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::query()->where('tipe', 'pembatalan')->count());
        Http::assertNothingSent();

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('admin.permohonan-pembatalan.index'))
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
            ])
            ->assertOk()
            ->assertSee('data-buka-otomatis', false)
            ->assertSee('data-dialog-pembatalan="'.$permohonan->id.'"', false)
            ->assertSee('data-field-error="stok_dikembalikan"', false)
            ->assertSee('Perlakuan stok wajib dipilih');
    }

    // ---------------------------------------------------------------
    // FR-ORDR-06 #3/#4: penolakan lewat browser
    // ---------------------------------------------------------------

    public function test_browser_tolak_menyimpan_alasan_dan_kembali_dengan_toast(): void
    {
        Http::fake();

        $admin = $this->adminEcommerce();
        $pembeli = $this->pembeli();
        $varian = $this->varian(8);
        $pesanan = $this->pesanan('diproses', $varian, $pembeli, 'INV-PB-TOLAK');
        $this->pembayaran($pesanan);
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.tolak', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'alasan_penolakan' => 'Barang sudah masuk produksi',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHas('success', 'Permohonan pembatalan ditolak');

        $segar = $permohonan->refresh();
        $this->assertSame('ditolak', $segar->status);
        $this->assertSame('Barang sudah masuk produksi', $segar->alasan_penolakan);
        $this->assertSame($admin->id, $segar->diputuskan_oleh);
        $this->assertSame('diproses', $pesanan->refresh()->status);
        $this->assertSame(8, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::query()->where('tipe', 'pembatalan')->count());

        $notifikasi = Notification::query()
            ->where('user_id', $pembeli->id)
            ->where('judul', 'Permohonan pembatalan ditolak')
            ->sole();
        $this->assertStringContainsString('Barang sudah masuk produksi', $notifikasi->pesan);
        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => $mail->hasTo($pembeli->email));
        Http::assertNothingSent();

        $this->actingAs($admin)
            ->get('/admin/permohonan-pembatalan')
            ->assertOk()
            ->assertSee('Tidak ada permohonan pembatalan')
            ->assertDontSee('INV-PB-TOLAK');
    }

    public function test_browser_tolak_tanpa_alasan_atau_spasi_saja_kembali_dengan_galat_dan_modal_terbuka(): void
    {
        $admin = $this->adminEcommerce();
        $pesanan = $this->pesanan(nomor: 'INV-PB-ALASAN-KOSONG');
        $permohonan = $this->permohonan($pesanan);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.tolak', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'alasan_penolakan' => '',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHasErrors(['alasan_penolakan' => 'Alasan penolakan wajib diisi']);
        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('admin.permohonan-pembatalan.index'))
            ->post(route('admin.permohonan-pembatalan.tolak', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'alasan_penolakan' => '   ',
            ])
            ->assertOk()
            ->assertSee('data-buka-otomatis', false)
            ->assertSee('data-dialog-pembatalan="'.$permohonan->id.'"', false)
            ->assertSee('data-field-error="alasan_penolakan"', false)
            ->assertSee('Alasan penolakan wajib diisi');

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        $this->assertNull($permohonan->alasan_penolakan);
    }

    public function test_browser_tolak_alasan_terlalu_panjang_kembali_dengan_galat_dan_mempertahankan_isian(): void
    {
        $admin = $this->adminEcommerce();
        $pesanan = $this->pesanan(nomor: 'INV-PB-ALASAN-PANJANG');
        $permohonan = $this->permohonan($pesanan);
        $isian = str_repeat('A', 501);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.tolak', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'alasan_penolakan' => $isian,
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHasErrors('alasan_penolakan');

        $this->assertSame('menunggu_persetujuan', $permohonan->refresh()->status);
        $this->assertNull($permohonan->alasan_penolakan);

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('admin.permohonan-pembatalan.index'))
            ->post(route('admin.permohonan-pembatalan.tolak', $permohonan->id), [
                'permohonan_id' => (string) $permohonan->id,
                'alasan_penolakan' => $isian,
            ])
            ->assertOk()
            ->assertSee('data-buka-otomatis', false)
            ->assertSee($isian);
    }

    // ---------------------------------------------------------------
    // Error, 404, dan akses browser
    // ---------------------------------------------------------------

    public function test_browser_keputusan_menangani_galat_bisnis_dan_permohonan_tidak_ada(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->post('/admin/permohonan-pembatalan/999999/setujui', [
                'stok_dikembalikan' => '1',
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/admin/permohonan-pembatalan/999999/tolak', [
                'alasan_penolakan' => 'Tidak ada',
            ])
            ->assertNotFound();

        // Refund gateway gagal: tetap Menunggu Persetujuan dan Admin melihat pesan galat.
        Http::fake([self::REFUND => Http::response(['status_message' => 'Refund rejected'], 500)]);

        $varianGagal = $this->varian(8);
        $pesananGagal = $this->pesanan('diproses', $varianGagal, $this->pembeli(), 'INV-PB-REFUND-GAGAL');
        $this->pembayaran($pesananGagal);
        $permohonanGagal = $this->permohonan($pesananGagal);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonanGagal->id), [
                'stok_dikembalikan' => '1',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHas('error', 'Refund belum dapat diproses, silakan coba lagi');

        $this->assertSame('menunggu_persetujuan', $permohonanGagal->refresh()->status);
        $this->assertSame('diproses', $pesananGagal->refresh()->status);
        $this->assertSame(8, $varianGagal->refresh()->stok_fisik);

        // Pesanan sudah dikirim tidak bisa dibatalkan lewat keputusan Admin.
        Http::fake();

        $pesananDikirim = $this->pesanan('dikirim', $this->varian(8), $this->pembeli(), 'INV-PB-DIKIRIM');
        $this->pembayaran($pesananDikirim);
        $permohonanDikirim = $this->permohonan($pesananDikirim);

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonanDikirim->id), [
                'stok_dikembalikan' => '1',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHas('error', 'Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan');

        $this->assertSame('dikirim', $pesananDikirim->refresh()->status);
        $this->assertSame('menunggu_persetujuan', $permohonanDikirim->refresh()->status);

        // Permohonan yang sudah diputuskan tidak bisa diproses ulang.
        $pesananDitolak = $this->pesanan('diproses', $this->varian(8), $this->pembeli(), 'INV-PB-SUDAH-DITOLAK');
        $permohonanDitolak = $this->permohonan($pesananDitolak, 'ditolak');

        $this->actingAs($admin)
            ->post(route('admin.permohonan-pembatalan.setujui', $permohonanDitolak->id), [
                'stok_dikembalikan' => '1',
            ])
            ->assertRedirect(route('admin.permohonan-pembatalan.index'))
            ->assertSessionHas('error', 'Permohonan pembatalan sudah diputuskan');

        $this->assertSame('ditolak', $permohonanDitolak->refresh()->status);
    }

    public function test_browser_halaman_dan_keputusan_hanya_untuk_admin_ecommerce_dan_guest_diarahkan_login(): void
    {
        $adminScm = User::factory()->create(['role' => 'admin_scm']);
        $user = $this->pembeli();

        foreach ([$user, $adminScm] as $bukanAdmin) {
            $this->actingAs($bukanAdmin)
                ->get('/admin/permohonan-pembatalan')
                ->assertForbidden();

            $this->actingAs($bukanAdmin)
                ->post('/admin/permohonan-pembatalan/1/setujui', ['stok_dikembalikan' => '1'])
                ->assertForbidden();

            $this->actingAs($bukanAdmin)
                ->post('/admin/permohonan-pembatalan/1/tolak', ['alasan_penolakan' => 'Bukan wewenang'])
                ->assertForbidden();
        }

        auth()->logout();

        $this->get('/admin/permohonan-pembatalan')->assertRedirect(route('login'));
        $this->post('/admin/permohonan-pembatalan/1/setujui', ['stok_dikembalikan' => '1'])
            ->assertRedirect(route('login'));
        $this->post('/admin/permohonan-pembatalan/1/tolak', ['alasan_penolakan' => 'Bukan wewenang'])
            ->assertRedirect(route('login'));
    }
}
