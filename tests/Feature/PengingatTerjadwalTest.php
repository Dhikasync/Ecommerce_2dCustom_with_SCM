<?php

namespace Tests\Feature;

use App\Mail\Sistem\PengingatMail;
use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Distributor;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Models\Template;
use App\Services\Sistem\KabarPengingat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * FR-SYS-01 #3/#4/#6/#8 + FR-CDSN-05 #9/#10: pengingat terjadwal untuk masa
 * revisi, validasi yang terlambat, dan stok menipis. Semua pengingat ditandai
 * setelah terkirim supaya tidak berulang tiap menit, dan kegagalan kirim
 * dicatat lalu diulang pada siklus berikutnya.
 */
class PengingatTerjadwalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->withHeaders(['Accept' => 'application/json']);

        $this->user = User::factory()->create(['role' => 'user']);
    }

    private function admin(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function produkCustom(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
        ]);
    }

    private function template(Product $produk): Template
    {
        return Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Tas',
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'is_aktif' => true,
        ]);
    }

    private function varian(Product $produk, array $ganti = []): Variant
    {
        return $produk->variants()->create(array_merge([
            'sku' => 'TAS-'.strtoupper((string) str()->ulid()),
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
            'stok_fisik' => 10,
            'stok_direservasi' => 0,
            'stok_minimum' => 2,
        ], $ganti));
    }

    private function desainRevisi(array $ganti = []): array
    {
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $desain = Design::create(array_merge([
            'user_id' => $this->user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'status' => 'perlu_revisi',
            'versi' => 2,
            'catatan_revisi' => 'Perbaiki warna',
            'batas_revisi_pada' => now()->addHours(20),
        ], $ganti));

        $pesanan = $this->pesanan($desain, 'menunggu_revisi_desain');

        return compact('produk', 'template', 'varian', 'desain', 'pesanan');
    }

    private function desainValidasi(string $diajukan, array $ganti = []): array
    {
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $desain = Design::create(array_merge([
            'user_id' => $this->user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'status' => 'menunggu_validasi',
            'versi' => 1,
            'diajukan_pada' => Carbon::parse($diajukan),
        ], $ganti));

        $pesanan = $this->pesanan($desain, 'menunggu_validasi');

        return compact('produk', 'template', 'varian', 'desain', 'pesanan');
    }

    private function pesanan(Design $desain, string $status): Order
    {
        $pesanan = Order::create([
            'user_id' => $desain->user_id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) str()->ulid()),
            'status' => $status,
            'subtotal_barang' => 150000,
            'ongkir' => 0,
            'total' => 150000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        $pesanan->orderItems()->create([
            'variant_id' => $desain->variant_id,
            'design_id' => $desain->id,
            'nama_produk' => 'Tas Rotan Custom',
            'nama_varian' => '30x20',
            'sku' => 'TAS-'.$desain->id,
            'quantity' => 1,
            'harga_satuan' => 150000,
            'sla_hari' => 7,
        ]);

        return $pesanan;
    }

    // ---------- FR-SYS-01 #3 + FR-CDSN-05 #9 ----------

    public function test_pengingat_revisi_terkirim_sekali_saat_tersisa_satu_hari(): void
    {
        ['produk' => $produk, 'desain' => $desain, 'pesanan' => $pesanan] = $this->desainRevisi();

        $this->artisan('desain:pengingat-revisi')->assertSuccessful();
        $this->artisan('desain:pengingat-revisi')->assertSuccessful();

        $kabar = Notification::where('user_id', $this->user->id)->sole();
        $this->assertSame('Pengingat masa revisi desain', $kabar->judul);
        $this->assertStringContainsString($pesanan->nomor_pesanan, $kabar->pesan);
        $this->assertStringContainsString('tersisa', $kabar->pesan);
        $this->assertStringContainsString(route('desain.editor', $produk->id), $kabar->pesan);

        $this->assertNotNull($desain->refresh()->pengingat_revisi_pada);
        Mail::assertSent(PengingatMail::class, 1);
    }

    public function test_pengingat_revisi_tidak_terkirim_bila_masih_lebih_sehari(): void
    {
        $this->desainRevisi(['batas_revisi_pada' => now()->addDays(2)]);

        $this->artisan('desain:pengingat-revisi')->assertSuccessful();

        $this->assertSame(0, Notification::count());
        Mail::assertNothingSent();
    }

    // ---------- FR-SYS-01 #4 + FR-CDSN-05 #10 ----------

    public function test_validasi_terlambat_mengingatkan_admin_dan_user_tanpa_membatalkan(): void
    {
        // Rabu, 9 Desember 2026: Jumat 4 Desember sudah lewat 2 hari kerja.
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $admin = $this->admin('admin_ecommerce');
        ['desain' => $terlambat, 'pesanan' => $pesanan] = $this->desainValidasi('2026-12-04 09:00');
        ['desain' => $baru] = $this->desainValidasi('2026-12-08 09:00');

        $this->artisan('desain:validasi-terlambat')->assertSuccessful();
        $this->artisan('desain:validasi-terlambat')->assertSuccessful();

        $kabarAdmin = Notification::where('user_id', $admin->id)->sole();
        $this->assertSame('Validasi desain terlambat', $kabarAdmin->judul);

        $kabarUser = Notification::where('user_id', $this->user->id)->sole();
        $this->assertSame('Desain masih ditinjau', $kabarUser->judul);

        // Keterlambatan Admin tidak membatalkan pesanan.
        $this->assertSame('menunggu_validasi', $pesanan->refresh()->status);
        $this->assertSame('menunggu_validasi', $terlambat->refresh()->status);

        $this->assertNotNull($terlambat->pengingat_terlambat_pada);
        $this->assertNull($baru->refresh()->pengingat_terlambat_pada);

        Mail::assertSent(PengingatMail::class, 2);
    }

    public function test_eskalasi_belum_terjadi_sebelum_dua_hari_kerja(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $this->admin('admin_ecommerce');
        $this->desainValidasi('2026-12-08 09:00');

        $this->artisan('desain:validasi-terlambat')->assertSuccessful();

        $this->assertSame(0, Notification::count());
    }

    // ---------- FR-SYS-01 #6 + FR-SCM-02 #4 ----------

    public function test_pengingat_stok_diulang_setiap_24_jam_dan_berhenti_bila_ada_po_aktif(): void
    {
        $admin = $this->admin('admin_scm');
        $varian = $this->varian($this->produkCustom(), [
            'stok_fisik' => 1,
            'stok_minimum' => 5,
        ]);

        $this->artisan('stok:pengingat-menipis')->assertSuccessful();
        $this->assertSame(1, Notification::where('user_id', $admin->id)->count());
        $this->assertStringContainsString('menipis', Notification::where('user_id', $admin->id)->sole()->pesan);
        $this->assertNotNull($varian->refresh()->pengingat_stok_pada);

        // Siklus berikutnya belum 24 jam: tidak ada duplikat.
        $this->artisan('stok:pengingat-menipis')->assertSuccessful();
        $this->assertSame(1, Notification::where('user_id', $admin->id)->count());

        // Lewat 24 jam: pengingat dikirim lagi.
        $this->travel(25)->hours();
        $this->artisan('stok:pengingat-menipis')->assertSuccessful();
        $this->assertSame(2, Notification::where('user_id', $admin->id)->count());

        // PO aktif untuk varian ini menahan pengingat berikutnya.
        $distributor = Distributor::create(['nama_toko' => 'CV Kain', 'no_hp' => '+628111222333']);

        $po = PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => 'PO-1',
            'status' => 'dibuat',
            'total_biaya' => 100000,
        ]);

        $po->purchaseOrderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tas Rotan Custom',
            'quantity' => 10,
            'harga_beli' => 10000,
        ]);

        $this->travel(25)->hours();
        $this->artisan('stok:pengingat-menipis')->assertSuccessful();
        $this->assertSame(2, Notification::where('user_id', $admin->id)->count());
    }

    // ---------- FR-SYS-01 #8 ----------

    public function test_kegagalan_pengiriman_dicatat_dan_diulang_siklus_berikutnya(): void
    {
        Log::spy();

        $this->app->instance(KabarPengingat::class, new class extends KabarPengingat
        {
            public function kirim(User $penerima, string $judul, string $pesan, string $tipe): void
            {
                throw new RuntimeException('SMTP tidak tersedia');
            }
        });

        ['desain' => $desain] = $this->desainRevisi();

        $this->artisan('desain:pengingat-revisi')->assertSuccessful();

        // Belum ada yang tercatat sebagai terkirim, jadi siklus berikutnya mengulang.
        $this->assertSame(0, Notification::count());
        $this->assertNull($desain->refresh()->pengingat_revisi_pada);
        Log::shouldHaveReceived('error')
            ->withArgs(fn ($pesan) => str_contains((string) $pesan, 'Gagal mengirim pengingat'));

        $this->app->forgetInstance(KabarPengingat::class);
        $this->artisan('desain:pengingat-revisi')->assertSuccessful();

        $this->assertSame(1, Notification::where('user_id', $this->user->id)->count());
        $this->assertNotNull($desain->refresh()->pengingat_revisi_pada);
    }
}
