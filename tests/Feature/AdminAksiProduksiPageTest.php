<?php

namespace Tests\Feature;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Design;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * S-ADM-E-04 (4/7): aksi status produksi di detail pesanan Admin.
 * FR-ORDR-03 #5/#6/#7 + NFR-SAF-07: Mulai Cetak hanya produk custom,
 * Tandai Siap Kirim maju satu langkah, dan pengiriman ditahan selama
 * permohonan pembatalan menunggu persetujuan.
 */
class AdminAksiProduksiPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    /**
     * @param  array<string, mixed>  $gantiDesain
     */
    private function pesanan(
        string $nomor = 'INV-AKSI-1',
        string $status = 'diproses',
        bool $custom = true,
        array $gantiDesain = [],
    ): Order {
        $user = User::factory()->create();

        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $custom ? 'Tas Rotan Custom' : 'Tote Bag',
            'deskripsi' => 'Produk untuk pengujian aksi produksi',
            'tipe' => $custom ? 'custom' : 'jadi',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => $custom ? 7 : null,
        ]);

        $varian = $produk->variants()->create([
            'sku' => ($custom ? 'TAS-AKSI-' : 'TOTE-AKSI-').$nomor,
            'ukuran' => '30x20',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
            'stok_fisik' => 10,
            'stok_direservasi' => 0,
        ]);

        $desain = $custom ? Design::create(array_merge([
            'user_id' => $user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview/aksi.png',
            'status' => 'disetujui',
            'versi' => 2,
        ], $gantiDesain)) : null;

        $pesanan = Order::create([
            'user_id' => $user->id,
            'nomor_pesanan' => $nomor,
            'status' => $status,
            'subtotal_barang' => 300000,
            'ongkir' => 0,
            'total' => 300000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'design_id' => $desain?->id,
            'nama_produk' => $produk->nama,
            'nama_varian' => '30x20',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 150000,
            'sla_hari' => $custom ? 3 : null,
        ]);

        Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-aksi-'.$nomor,
            'jumlah' => 300000,
            'status' => 'lunas',
            'dibayar_pada' => now()->subHour(),
        ]);

        return $pesanan;
    }

    private function permohonanMenunggu(Order $pesanan): CancellationRequest
    {
        return CancellationRequest::create([
            'order_id' => $pesanan->id,
            'user_id' => $pesanan->user_id,
            'alasan' => 'Berubah pikiran',
            'status' => 'menunggu_persetujuan',
        ]);
    }

    public function test_detail_custom_diproses_menampilkan_mulai_cetak_saja(): void
    {
        $pesanan = $this->pesanan();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/INV-AKSI-1')
            ->assertOk()
            ->assertSee('data-panel-aksi-pesanan', false)
            ->assertSee('data-form-mulai-cetak', false)
            ->assertSee('action="'.route('admin.pesanan.mulai-cetak', $pesanan->nomor_pesanan).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('data-tombol-mulai-cetak', false)
            ->assertSee('data-lucide="printer"', false)
            ->assertSee('Mulai Cetak')
            ->assertDontSee('data-form-siap-kirim', false)
            ->assertDontSee('Tandai Siap Kirim')
            ->assertDontSee('data-penahanan-pembatalan', false);
    }

    public function test_detail_custom_sedang_dicetak_menampilkan_siap_kirim_saja(): void
    {
        $pesanan = $this->pesanan(status: 'sedang_dicetak');

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/INV-AKSI-1')
            ->assertOk()
            ->assertSee('data-form-siap-kirim', false)
            ->assertSee('action="'.route('admin.pesanan.siap-kirim', $pesanan->nomor_pesanan).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('data-tombol-siap-kirim', false)
            ->assertSee('Tandai Siap Kirim')
            ->assertDontSee('data-form-mulai-cetak', false)
            ->assertDontSee('Mulai Cetak');
    }

    public function test_detail_produk_jadi_diproses_menampilkan_siap_kirim_tanpa_mulai_cetak(): void
    {
        $this->pesanan(custom: false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/INV-AKSI-1')
            ->assertOk()
            ->assertSee('data-form-siap-kirim', false)
            ->assertSee('Tandai Siap Kirim')
            ->assertDontSee('data-form-mulai-cetak', false)
            ->assertDontSee('Mulai Cetak');
    }

    public function test_detail_tidak_menampilkan_aksi_produksi_untuk_status_atau_desain_tidak_sesuai(): void
    {
        $admin = $this->adminEcommerce();

        $kasus = [
            'custom desain belum disetujui' => $this->pesanan(
                'INV-AKSI-REVISI',
                'diproses',
                gantiDesain: ['status' => 'perlu_revisi'],
            ),
            'custom siap kirim' => $this->pesanan('INV-AKSI-SIAP', 'siap_kirim'),
            'custom dikirim' => $this->pesanan('INV-AKSI-KIRIM', 'dikirim'),
            'custom selesai' => $this->pesanan('INV-AKSI-SELESAI', 'selesai'),
            'custom menunggu pembayaran' => $this->pesanan('INV-AKSI-BAYAR', 'menunggu_pembayaran'),
            'produk jadi siap kirim' => $this->pesanan('INV-AKSI-JADI-SIAP', 'siap_kirim', false),
            'produk jadi dikirim' => $this->pesanan('INV-AKSI-JADI-KIRIM', 'dikirim', false),
        ];

        foreach ($kasus as $nama => $pesanan) {
            $res = $this->actingAs($admin)
                ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
                ->assertOk();

            $this->assertStringNotContainsString('data-form-mulai-cetak', $res->getContent(), $nama);
            $this->assertStringNotContainsString('data-form-siap-kirim', $res->getContent(), $nama);
        }
    }

    public function test_browser_mulai_cetak_mengubah_status_dan_kembali_ke_detail_dengan_toast(): void
    {
        $admin = $this->adminEcommerce();
        $pesanan = $this->pesanan();

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-1/mulai-cetak')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-1'))
            ->assertSessionHas('success', 'Pesanan mulai dicetak');

        $this->assertSame('sedang_dicetak', $pesanan->refresh()->status);

        $riwayat = OrderStatusHistory::where('order_id', $pesanan->id)->sole();
        $this->assertSame('diproses', $riwayat->status_lama);
        $this->assertSame('sedang_dicetak', $riwayat->status_baru);
        $this->assertSame($admin->id, $riwayat->diubah_oleh);

        $this->assertSame(1, Notification::where('user_id', $pesanan->user_id)->count());
        Mail::assertSent(PembayaranMail::class, 1);

        $this->actingAs($admin)
            ->get('/admin/pesanan/INV-AKSI-1')
            ->assertOk()
            ->assertSee('data-form-siap-kirim', false)
            ->assertSee('Tandai Siap Kirim')
            ->assertDontSee('data-form-mulai-cetak', false);
    }

    public function test_browser_siap_kirim_custom_dan_produk_jadi_kembali_ke_detail_dengan_toast(): void
    {
        $admin = $this->adminEcommerce();
        $custom = $this->pesanan('INV-AKSI-CUSTOM', 'sedang_dicetak');
        $jadi = $this->pesanan('INV-AKSI-JADI', 'diproses', false);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-CUSTOM/siap-kirim')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-CUSTOM'))
            ->assertSessionHas('success', 'Pesanan siap kirim');

        $this->assertSame('siap_kirim', $custom->refresh()->status);

        $riwayat = OrderStatusHistory::where('order_id', $custom->id)->sole();
        $this->assertSame('sedang_dicetak', $riwayat->status_lama);
        $this->assertSame('siap_kirim', $riwayat->status_baru);
        $this->assertSame($admin->id, $riwayat->diubah_oleh);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-JADI/siap-kirim')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-JADI'))
            ->assertSessionHas('success', 'Pesanan siap kirim');

        $this->assertSame('siap_kirim', $jadi->refresh()->status);
    }

    public function test_browser_aksi_tidak_valid_kembali_ke_detail_dengan_pesan_galat(): void
    {
        $admin = $this->adminEcommerce();
        $jadi = $this->pesanan('INV-AKSI-JADI', 'diproses', false);
        $custom = $this->pesanan('INV-AKSI-CUSTOM', 'diproses');

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-JADI/mulai-cetak')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-JADI'))
            ->assertSessionHas('error', 'Perubahan status tidak valid');

        $this->assertSame('diproses', $jadi->refresh()->status);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-CUSTOM/siap-kirim')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-CUSTOM'))
            ->assertSessionHas('error', 'Perubahan status tidak valid');

        $this->assertSame('diproses', $custom->refresh()->status);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-CUSTOM/mulai-cetak')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-CUSTOM'))
            ->assertSessionHas('success', 'Pesanan mulai dicetak');

        $this->assertSame(0, Notification::where('user_id', $jadi->user_id)->count());
    }

    public function test_detail_dan_aksi_siap_kirim_ditahan_saat_permohonan_pembatalan_menunggu(): void
    {
        $admin = $this->adminEcommerce();
        $custom = $this->pesanan('INV-AKSI-TAHAN-CUSTOM', 'sedang_dicetak');
        $jadi = $this->pesanan('INV-AKSI-TAHAN-JADI', 'diproses', false);
        $permohonan = $this->permohonanMenunggu($custom);
        $this->permohonanMenunggu($jadi);

        $html = $this->actingAs($admin)
            ->get('/admin/pesanan/INV-AKSI-TAHAN-CUSTOM')
            ->assertOk()
            ->assertSee('data-penahanan-pembatalan', false)
            ->assertSee('Selesaikan permohonan pembatalan terlebih dahulu')
            ->assertSee('data-tombol-siap-kirim', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-tombol-siap-kirim[^>]*disabled/s',
            $html,
        );

        $htmlJadi = $this->actingAs($admin)
            ->get('/admin/pesanan/INV-AKSI-TAHAN-JADI')
            ->assertOk()
            ->assertSee('data-penahanan-pembatalan', false)
            ->assertSee('Selesaikan permohonan pembatalan terlebih dahulu')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-tombol-siap-kirim[^>]*disabled/s',
            $htmlJadi,
        );

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-TAHAN-CUSTOM/siap-kirim')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-TAHAN-CUSTOM'))
            ->assertSessionHas('error', 'Selesaikan permohonan pembatalan terlebih dahulu');

        $this->assertSame('sedang_dicetak', $custom->refresh()->status);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-TAHAN-JADI/siap-kirim')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-TAHAN-JADI'))
            ->assertSessionHas('error', 'Selesaikan permohonan pembatalan terlebih dahulu');

        $this->assertSame('diproses', $jadi->refresh()->status);
        $this->assertSame(0, OrderStatusHistory::count());
        $this->assertSame(0, Notification::count());

        // Setelah permohonan tidak lagi menunggu, aksi siap kirim terbuka lagi.
        $permohonan->update(['status' => 'ditolak', 'alasan_penolakan' => 'Sudah diproduksi']);

        $this->actingAs($admin)
            ->get('/admin/pesanan/INV-AKSI-TAHAN-CUSTOM')
            ->assertOk()
            ->assertDontSee('data-penahanan-pembatalan', false);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-AKSI-TAHAN-CUSTOM/siap-kirim')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-TAHAN-CUSTOM'))
            ->assertSessionHas('success', 'Pesanan siap kirim');

        $this->assertSame('siap_kirim', $custom->refresh()->status);
    }

    public function test_permohonan_menunggu_tidak_menahan_mulai_cetak(): void
    {
        $custom = $this->pesanan('INV-AKSI-CETAK-TAHAN', 'diproses');
        $this->permohonanMenunggu($custom);

        $html = $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/INV-AKSI-CETAK-TAHAN')
            ->assertOk()
            ->assertSee('data-penahanan-pembatalan', false)
            ->assertSee('data-form-mulai-cetak', false)
            ->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/<button[^>]*data-tombol-mulai-cetak[^>]*disabled/s',
            $html,
        );

        $this->actingAs($this->adminEcommerce())
            ->post('/admin/pesanan/INV-AKSI-CETAK-TAHAN/mulai-cetak')
            ->assertRedirect(route('admin.pesanan.show', 'INV-AKSI-CETAK-TAHAN'))
            ->assertSessionHas('success', 'Pesanan mulai dicetak');

        $this->assertSame('sedang_dicetak', $custom->refresh()->status);
    }

    public function test_browser_aksi_produksi_pesanan_tidak_ditemukan_dijawab_404(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-TIDAK-ADA/mulai-cetak')
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-TIDAK-ADA/siap-kirim')
            ->assertNotFound();
    }

    public function test_browser_aksi_produksi_hanya_untuk_admin_ecommerce_dan_guest_diarahkan_login(): void
    {
        $this->pesanan();

        foreach (['user', 'admin_scm'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->post('/admin/pesanan/INV-AKSI-1/mulai-cetak')
                ->assertForbidden();
        }

        auth()->logout();

        $this->post('/admin/pesanan/INV-AKSI-1/siap-kirim')
            ->assertRedirect(route('login'));
    }
}
