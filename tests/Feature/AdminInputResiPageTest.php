<?php

namespace Tests\Feature;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Design;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * S-ADM-E-04 (5/7): Input Resi di detail pesanan Admin.
 * FR-ORDR-04 #1/#2 + NFR-SAF-07: tombol Input Resi hanya untuk Siap Kirim,
 * modal CMP-09 berisi nomor resi (wajib), lalu status menjadi Dikirim.
 */
class AdminInputResiPageTest extends TestCase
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

    private function pesanan(
        string $nomor = 'INV-RESI-HAL',
        string $status = 'siap_kirim',
        bool $custom = false,
    ): Order {
        $user = User::factory()->create();

        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $custom ? 'Tas Rotan Custom' : 'Tote Bag',
            'deskripsi' => 'Produk untuk pengujian input resi',
            'tipe' => $custom ? 'custom' : 'jadi',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => $custom ? 7 : null,
        ]);

        $varian = $produk->variants()->create([
            'sku' => ($custom ? 'TAS-RESI-HAL-' : 'TOTE-RESI-HAL-').$nomor,
            'ukuran' => '30x20',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
            'stok_fisik' => 10,
            'stok_direservasi' => 0,
        ]);

        $desain = $custom ? Design::create([
            'user_id' => $user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview/resi.png',
            'status' => 'disetujui',
            'versi' => 2,
        ]) : null;

        $pesanan = Order::create([
            'user_id' => $user->id,
            'nomor_pesanan' => $nomor,
            'status' => $status,
            'subtotal_barang' => 300000,
            'ongkir' => 8000,
            'total' => 308000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        OrderItem::create([
            'order_id' => $pesanan->id,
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
            'snap_token' => 'token-resi-hal-'.$nomor,
            'jumlah' => 308000,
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

    public function test_detail_siap_kirim_menampilkan_tombol_input_resi_dan_modal_cmp_09(): void
    {
        $admin = $this->adminEcommerce();

        foreach ([false, true] as $custom) {
            $nomor = $custom ? 'INV-RESI-HAL-CUSTOM' : 'INV-RESI-HAL-JADI';
            $pesanan = $this->pesanan($nomor, 'siap_kirim', $custom);

            $this->actingAs($admin)
                ->get('/admin/pesanan/'.$nomor)
                ->assertOk()
                ->assertSee('data-panel-aksi-pesanan', false)
                ->assertSee('data-buka-dialog-resi', false)
                ->assertSee('Input Resi')
                ->assertSee('data-dialog-resi', false)
                ->assertSee('aria-labelledby="judul-dialog-resi"', false)
                ->assertSee('id="judul-dialog-resi"', false)
                ->assertSee('data-form-resi', false)
                ->assertSee('novalidate', false)
                ->assertSee('action="'.route('admin.pesanan.kirim', $pesanan->nomor_pesanan).'"', false)
                ->assertSee('name="_token"', false)
                ->assertSee('name="nomor_resi"', false)
                ->assertSee('data-input-resi', false)
                ->assertSee('Nomor Resi')
                ->assertSee('data-lucide="send"', false)
                ->assertSee('Kirim')
                ->assertSee('Batal')
                ->assertSee('aria-label="Tutup"', false)
                ->assertDontSee('data-form-mulai-cetak', false)
                ->assertDontSee('data-form-siap-kirim', false);
        }
    }

    public function test_detail_selain_siap_kirim_tidak_menampilkan_input_resi_maupun_modal(): void
    {
        $admin = $this->adminEcommerce();
        $statuses = [
            'menunggu_pembayaran',
            'diproses',
            'sedang_dicetak',
            'dikirim',
            'selesai',
            'dibatalkan',
        ];

        foreach ($statuses as $i => $status) {
            $nomor = 'INV-RESI-TIDAK-'.$i;
            $custom = in_array($status, ['diproses', 'sedang_dicetak'], true);
            $this->pesanan($nomor, $status, $custom);

            $this->actingAs($admin)
                ->get('/admin/pesanan/'.$nomor)
                ->assertOk()
                ->assertDontSee('data-buka-dialog-resi', false)
                ->assertDontSee('data-dialog-resi', false)
                ->assertDontSee('Input Resi');
        }
    }

    public function test_detail_siap_kirim_dengan_permohonan_menunggu_menonaktifkan_input_resi(): void
    {
        $admin = $this->adminEcommerce();
        $pesanan = $this->pesanan('INV-RESI-TAHAN');
        $this->permohonanMenunggu($pesanan);

        $res = $this->actingAs($admin)
            ->get('/admin/pesanan/INV-RESI-TAHAN')
            ->assertOk()
            ->assertSee('data-penahanan-pembatalan', false)
            ->assertSee('Selesaikan permohonan pembatalan terlebih dahulu')
            ->assertSee('data-buka-dialog-resi', false);

        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-buka-dialog-resi[^>]*disabled/s',
            $res->getContent(),
        );
    }

    public function test_browser_input_resi_mengirim_pesanan_dan_kembali_ke_detail_dengan_toast(): void
    {
        $admin = $this->adminEcommerce();
        $pesanan = $this->pesanan('INV-RESI-KIRIM');

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-RESI-KIRIM/kirim', [
                'nomor_resi' => '  JP123456789  ',
            ])
            ->assertRedirect(route('admin.pesanan.show', 'INV-RESI-KIRIM'))
            ->assertSessionHas('success', 'Pesanan dikirim');

        $pesanan->refresh();
        $this->assertSame('dikirim', $pesanan->status);
        $this->assertSame('JP123456789', $pesanan->nomor_resi);
        $this->assertNotNull($pesanan->dikirim_pada);

        $riwayat = OrderStatusHistory::where('order_id', $pesanan->id)->sole();
        $this->assertSame('siap_kirim', $riwayat->status_lama);
        $this->assertSame('dikirim', $riwayat->status_baru);
        $this->assertSame($admin->id, $riwayat->diubah_oleh);

        $kabar = Notification::where('user_id', $pesanan->user_id)->sole();
        $this->assertStringContainsString('JP123456789', $kabar->pesan);
        $this->assertStringContainsString(route('pesanan.show', $pesanan->nomor_pesanan), $kabar->pesan);
        Mail::assertSent(PembayaranMail::class, 1);

        $this->actingAs($admin)
            ->get('/admin/pesanan/INV-RESI-KIRIM')
            ->assertOk()
            ->assertSee('JP123456789')
            ->assertSee('Dikirim')
            ->assertDontSee('data-buka-dialog-resi', false)
            ->assertDontSee('data-dialog-resi', false);
    }

    public function test_browser_input_resi_kosong_kembali_ke_detail_dengan_galat_field(): void
    {
        $admin = $this->adminEcommerce();
        $pesanan = $this->pesanan('INV-RESI-KOSONG');

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-RESI-KOSONG/kirim', [
                'nomor_resi' => '   ',
            ])
            ->assertRedirect(route('admin.pesanan.show', 'INV-RESI-KOSONG'))
            ->assertSessionHasErrors(['nomor_resi' => 'Nomor resi wajib diisi']);

        $this->assertSame('siap_kirim', $pesanan->refresh()->status);
        $this->assertNull($pesanan->nomor_resi);
        $this->assertSame(0, Notification::count());
        $this->assertSame(0, OrderStatusHistory::count());

        $this->actingAs($admin)
            ->followingRedirects()
            ->from('/admin/pesanan/INV-RESI-KOSONG')
            ->post('/admin/pesanan/INV-RESI-KOSONG/kirim', [
                'nomor_resi' => '',
            ])
            ->assertOk()
            ->assertSee('data-buka-otomatis', false)
            ->assertSee('data-dialog-resi', false)
            ->assertSee('Nomor resi wajib diisi')
            ->assertSee('data-input-resi', false);
    }

    public function test_browser_input_resi_terlalu_panjang_mempertahankan_isian_dan_membuka_modal(): void
    {
        $admin = $this->adminEcommerce();
        $this->pesanan('INV-RESI-PANJANG');
        $isian = str_repeat('R', 256);

        $this->actingAs($admin)
            ->followingRedirects()
            ->from('/admin/pesanan/INV-RESI-PANJANG')
            ->post('/admin/pesanan/INV-RESI-PANJANG/kirim', [
                'nomor_resi' => $isian,
            ])
            ->assertOk()
            ->assertSee('data-buka-otomatis', false)
            ->assertSee('value="'.$isian.'"', false);
    }

    public function test_browser_input_resi_menolak_status_tidak_valid_dan_permohonan_menunggu(): void
    {
        $admin = $this->adminEcommerce();
        $diproses = $this->pesanan('INV-RESI-DIPROSES', 'diproses');
        $ditahan = $this->pesanan('INV-RESI-TAHAN-KIRIM');
        $this->permohonanMenunggu($ditahan);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-RESI-DIPROSES/kirim', [
                'nomor_resi' => 'JP000',
            ])
            ->assertRedirect(route('admin.pesanan.show', 'INV-RESI-DIPROSES'))
            ->assertSessionHas('error', 'Perubahan status tidak valid');

        $this->assertSame('diproses', $diproses->refresh()->status);

        $this->actingAs($admin)
            ->post('/admin/pesanan/INV-RESI-TAHAN-KIRIM/kirim', [
                'nomor_resi' => 'JP111',
            ])
            ->assertRedirect(route('admin.pesanan.show', 'INV-RESI-TAHAN-KIRIM'))
            ->assertSessionHas('error', 'Selesaikan permohonan pembatalan terlebih dahulu');

        $this->assertSame('siap_kirim', $ditahan->refresh()->status);
        $this->assertNull($ditahan->nomor_resi);
        $this->assertSame(0, OrderStatusHistory::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_browser_input_resi_pesanan_tidak_ditemukan_dijawab_404(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->post('/admin/pesanan/INV-TIDAK-ADA/kirim', [
                'nomor_resi' => 'JP123',
            ])
            ->assertNotFound();
    }

    public function test_browser_input_resi_hanya_untuk_admin_ecommerce_dan_guest_diarahkan_login(): void
    {
        $this->pesanan('INV-RESI-AKSES');

        foreach (['user', 'admin_scm'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->post('/admin/pesanan/INV-RESI-AKSES/kirim', ['nomor_resi' => 'JP1'])
                ->assertForbidden();
        }

        auth()->logout();

        $this->post('/admin/pesanan/INV-RESI-AKSES/kirim', ['nomor_resi' => 'JP1'])
            ->assertRedirect(route('login'));
    }
}
