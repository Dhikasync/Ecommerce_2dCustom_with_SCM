<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Courier;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-04 (2/7): detail pesanan Admin Ecommerce.
 * FR-ORDR-03 #1/#4: Admin melihat item, preview desain, alamat, kurir,
 * pembayaran, riwayat status, SLA, dan tautan edit desain sebelum Sedang Dicetak.
 * Endpoint detail baru tetap mendukung JSON lewat content negotiation.
 */
class AdminPesananDetailPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function adminEcommerce(string $nama = 'Admin Ecommerce'): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => $nama]);
    }

    private function user(string $nama = 'Siti Aminah'): User
    {
        return User::factory()->create(['role' => 'user', 'name' => $nama]);
    }

    private function kurir(): Courier
    {
        return Courier::create([
            'kode' => 'jne',
            'nama' => 'JNE',
            'layanan' => 'REG',
            'is_aktif' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $gantiPesanan
     * @param  array<string, mixed>  $gantiItem
     * @param  array<string, mixed>  $gantiPembayaran
     */
    private function pesanan(
        string $status = 'diproses',
        bool $custom = true,
        array $gantiPesanan = [],
        array $gantiItem = [],
        array $gantiPembayaran = [],
        ?User $user = null,
        bool $denganPembayaran = true,
    ): Order {
        $user ??= $this->user();

        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $custom ? 'Tas Rotan Custom' : 'Tote Bag',
            'deskripsi' => 'Tas untuk pengujian detail pesanan',
            'tipe' => $custom ? 'custom' : 'jadi',
            'harga_dasar' => 150000,
            'gambar' => $custom ? null : 'produk/tote.jpg',
            'is_aktif' => true,
            'sla_hari' => $custom ? 7 : null,
        ]);

        $varian = $produk->variants()->create([
            'sku' => 'SKU-'.strtoupper((string) Str::ulid()),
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
            'preview_gambar' => 'desain/preview/admin-detail.png',
            'status' => 'disetujui',
            'versi' => 2,
        ]) : null;

        $pesanan = Order::create(array_merge([
            'user_id' => $user->id,
            'nomor_pesanan' => 'INV-DETAIL-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'subtotal_barang' => 300000,
            'ongkir' => 10000,
            'diskon_voucher' => 0,
            'total' => 310000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
            'label_lokasi' => 'GUBENG, SURABAYA',
        ], $gantiPesanan));

        $pesanan->orderItems()->create(array_merge([
            'variant_id' => $varian->id,
            'design_id' => $desain?->id,
            'nama_produk' => $produk->nama,
            'nama_varian' => '30x20',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 150000,
            'sla_hari' => $custom ? 3 : null,
        ], $gantiItem));

        if ($denganPembayaran) {
            Payment::create(array_merge([
                'order_id' => $pesanan->id,
                'snap_token' => 'token-detail-'.Str::ulid(),
                'jumlah' => $pesanan->total,
                'status' => 'lunas',
                'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
            ], $gantiPembayaran));
        }

        $pesanan->forceFill(['created_at' => Carbon::parse('2026-12-07 10:00')])->save();

        return $pesanan;
    }

    public function test_halaman_detail_pesanan_merender_layout_admin_sidebar_aktif_dan_tautan_kembali(): void
    {
        $pesanan = $this->pesanan();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertViewIs('admin.pesanan.show')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-halaman-detail-pesanan', false)
            ->assertSee('Detail Pesanan')
            ->assertSee('Kembali ke Antrian Pesanan')
            ->assertSee('href="'.route('admin.pesanan.index').'"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_detail_menampilkan_header_nomor_user_dan_tiga_status(): void
    {
        $pesanan = $this->pesanan(user: $this->user('Siti Aminah'));

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee($pesanan->nomor_pesanan)
            ->assertSee('Siti Aminah')
            ->assertSee('07/12/2026 10:00 WIB')
            ->assertSee('data-badge-status="pesanan"', false)
            ->assertSee('data-badge-status="pembayaran"', false)
            ->assertSee('data-badge-status="desain"', false)
            ->assertSee('data-domain="pesanan"', false)
            ->assertSee('data-status="diproses"', false)
            ->assertSee('data-domain="pembayaran"', false)
            ->assertSee('data-status="lunas"', false)
            ->assertSee('data-domain="desain"', false)
            ->assertSee('data-status="disetujui"', false)
            ->assertSee('Diproses')
            ->assertSee('Lunas')
            ->assertSee('Disetujui');
    }

    public function test_detail_menampilkan_item_preview_desain_custom_dan_versi_desain(): void
    {
        $pesanan = $this->pesanan();
        $item = $pesanan->orderItems->first();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Item Pesanan')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('30x20')
            ->assertSee($item->sku)
            ->assertSee('2 x Rp 150.000')
            ->assertSee('Rp 300.000')
            ->assertSee('src="'.Storage::disk('public')->url('desain/preview/admin-detail.png').'"', false)
            ->assertSee('alt="Preview desain Tas Rotan Custom"', false)
            ->assertSee('data-item-pesanan', false)
            ->assertSee('data-desain-item', false)
            ->assertSee('Desain v2')
            ->assertSee('SLA 3 hari kerja');
    }

    public function test_detail_produk_jadi_menampilkan_gambar_produk_tanpa_tautan_edit_desain(): void
    {
        $pesanan = $this->pesanan('diproses', false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Item Pesanan')
            ->assertSee('Tote Bag')
            ->assertSee('src="'.Storage::disk('public')->url('produk/tote.jpg').'"', false)
            ->assertSee('alt="Gambar Tote Bag"', false)
            ->assertDontSee('data-desain-item', false)
            ->assertDontSee('data-tautan-edit-desain', false);
    }

    public function test_detail_menampilkan_alamat_pengiriman_dan_kurir_serta_resi(): void
    {
        $kurir = $this->kurir();
        $pesanan = $this->pesanan('dikirim', true, [
            'courier_id' => $kurir->id,
            'nomor_resi' => 'JP123456789',
            'dikirim_pada' => Carbon::parse('2026-12-09 08:15'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Alamat Pengiriman')
            ->assertSee('Andhi')
            ->assertSee('+628123456789')
            ->assertSee('Jl. Sumur Bandung No. 1')
            ->assertSee('GUBENG, SURABAYA')
            ->assertSee('Kurir &amp; Pengiriman', false)
            ->assertSee('JNE')
            ->assertSee('REG')
            ->assertSee('JP123456789')
            ->assertSee('09/12/2026 08:15 WIB');
    }

    public function test_detail_menampilkan_rincian_biaya_dan_riwayat_pembayaran(): void
    {
        $pesanan = $this->pesanan('diproses', true, denganPembayaran: false);

        $gagal = Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-gagal',
            'metode' => 'qris',
            'jumlah' => 310000,
            'status' => 'gagal',
            'dibayar_pada' => null,
        ]);
        $gagal->forceFill(['created_at' => Carbon::parse('2026-12-07 09:00')])->save();

        $lunas = Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-lunas',
            'metode' => 'bank_transfer',
            'jumlah' => 310000,
            'status' => 'lunas',
            'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
        ]);
        $lunas->forceFill(['created_at' => Carbon::parse('2026-12-07 10:00')])->save();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee('Subtotal')
            ->assertSee('Rp 300.000')
            ->assertSee('Ongkir')
            ->assertSee('Rp 10.000')
            ->assertSee('Diskon')
            ->assertSee('-Rp 0')
            ->assertSee('Total')
            ->assertSee('Rp 310.000')
            ->assertSee('Riwayat Pembayaran')
            ->assertSee('Transfer Bank')
            ->assertSee('QRIS')
            ->assertSee('07/12/2026 10:00 WIB')
            ->assertSee('data-pembayaran-item', false)
            ->assertSee('data-status="gagal"', false);
    }

    public function test_detail_tanpa_pembayaran_menampilkan_state_kosong(): void
    {
        $pesanan = $this->pesanan('menunggu_pembayaran', true, denganPembayaran: false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Belum Dibayar')
            ->assertSee('Belum ada transaksi pembayaran');
    }

    public function test_detail_menampilkan_riwayat_perubahan_status_dan_aktor(): void
    {
        $admin = $this->adminEcommerce('Admin Produksi');
        $pesanan = $this->pesanan();

        $riwayat = OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproses',
            'diubah_oleh' => $admin->id,
            'catatan' => 'Pembayaran diterima',
        ]);
        $riwayat->forceFill(['created_at' => Carbon::parse('2026-12-07 11:30')])->save();

        $this->actingAs($admin)
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Riwayat Status Pesanan')
            ->assertSee('Tanggal')
            ->assertSee('Perubahan Status')
            ->assertSee('Oleh')
            ->assertSee('Catatan')
            ->assertSee('data-baris-riwayat-status', false)
            ->assertSee('07/12/2026 11:30 WIB')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Diproses')
            ->assertSee('Admin Produksi')
            ->assertSee('Pembayaran diterima');
    }

    public function test_detail_tanpa_riwayat_menampilkan_state_kosong(): void
    {
        $pesanan = $this->pesanan();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Riwayat Status Pesanan')
            ->assertSee('Belum ada riwayat status');
    }

    public function test_detail_menampilkan_sla_dan_penanda_lewat_sla(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00'));

        $pesanan = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-DETAIL-LEWAT-SLA',
        ], [
            'sla_hari' => 1,
        ], [
            'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('data-ringkasan-sla', false)
            ->assertSee('data-lewat-sla="true"', false)
            ->assertSee('SLA 1 hari kerja')
            ->assertSee('Estimasi selesai 08/12/2026 10:00 WIB')
            ->assertSee('Melewati SLA')
            ->assertSee('data-lucide="triangle-alert"', false);
    }

    public function test_detail_menampilkan_tautan_edit_desain_sebelum_sedang_dicetak_dan_menyembunyikannya_setelahnya(): void
    {
        $admin = $this->adminEcommerce();
        $diproses = $this->pesanan('diproses', true);
        $desain = $diproses->orderItems->first()->design;

        $this->actingAs($admin)
            ->get('/admin/pesanan/'.$diproses->nomor_pesanan)
            ->assertOk()
            ->assertSee('data-panel-aksi-pesanan', false)
            ->assertSee('data-tautan-edit-desain', false)
            ->assertSee('href="'.route('validasi.editor', $desain->id).'"', false)
            ->assertSee('Edit Desain')
            ->assertSee('data-lucide="pencil"', false);

        foreach (['sedang_dicetak', 'siap_kirim', 'dikirim', 'selesai'] as $status) {
            $pesanan = $this->pesanan($status, true);

            $this->actingAs($admin)
                ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
                ->assertOk()
                ->assertSee('data-panel-aksi-pesanan', false)
                ->assertDontSee('data-tautan-edit-desain', false)
                ->assertDontSee(route('validasi.editor', $pesanan->orderItems->first()->design_id));
        }
    }

    public function test_detail_pesanan_tidak_ditemukan_dijawab_404_untuk_browser_dan_json(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->get('/admin/pesanan/INV-TIDAK-ADA')
            ->assertNotFound();

        $this->actingAs($admin)
            ->getJson('/admin/pesanan/INV-TIDAK-ADA')
            ->assertNotFound()
            ->assertJsonPath('message', 'Pesanan tidak ditemukan');
    }

    public function test_detail_pesanan_hanya_bisa_dibuka_admin_ecommerce_dan_guest_diarahkan_login(): void
    {
        $pesanan = $this->pesanan();

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
                ->assertForbidden();
        }

        auth()->logout();

        $this->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertRedirect(route('login'));
    }

    public function test_detail_pesanan_json_tetap_dikembalikan(): void
    {
        $kurir = $this->kurir();
        $pesanan = $this->pesanan('diproses', true, [
            'courier_id' => $kurir->id,
        ]);

        OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproses',
            'diubah_oleh' => null,
            'catatan' => 'Pembayaran diterima',
        ]);

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertJsonPath('data.nomor_pesanan', $pesanan->nomor_pesanan)
            ->assertJsonPath('data.status', 'diproses')
            ->assertJsonPath('data.status_pembayaran', 'lunas')
            ->assertJsonPath('data.status_desain', 'disetujui')
            ->assertJsonPath('data.item.0.nama_produk', 'Tas Rotan Custom')
            ->assertJsonPath('data.kurir.nama', 'JNE')
            ->assertJsonPath('data.pembayaran.0.metode', null)
            ->assertJsonPath('data.riwayat.0.status_baru', 'diproses')
            ->assertJsonPath('data.riwayat.0.oleh', 'Sistem');
    }
}
