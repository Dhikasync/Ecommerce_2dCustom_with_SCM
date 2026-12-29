<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-04 (1/7): antrean pesanan, produksi, dan pengiriman.
 * FR-ORDR-03 #1/#3: Admin Ecommerce melihat pesanan Diproses, Sedang Dicetak,
 * dan Siap Kirim lengkap dengan item, preview desain, alamat, SLA; antrean
 * diurutkan berdasarkan tenggat SLA terdekat dan yang melewati SLA ditandai.
 * Endpoint JSON lama tetap membalas JSON lewat content negotiation.
 */
class AdminPesananPageTest extends TestCase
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
    ): Order {
        $user ??= $this->user();

        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $custom ? 'Tas Rotan Custom' : 'Tote Bag',
            'deskripsi' => 'Tas untuk pengujian antrean',
            'tipe' => $custom ? 'custom' : 'jadi',
            'harga_dasar' => 150000,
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
            'preview_gambar' => 'desain/preview/admin.png',
            'status' => 'disetujui',
            'versi' => 1,
        ]) : null;

        $pesanan = Order::create(array_merge([
            'user_id' => $user->id,
            'nomor_pesanan' => 'INV-ADM-'.strtoupper((string) Str::ulid()),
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

        Payment::create(array_merge([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-admin-'.Str::ulid(),
            'jumlah' => $pesanan->total,
            'status' => 'lunas',
            'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
        ], $gantiPembayaran));

        $pesanan->forceFill(['created_at' => Carbon::parse('2026-12-07 10:00')])->save();

        return $pesanan;
    }

    public function test_halaman_antrean_pesanan_merender_layout_admin_dan_sidebar_aktif(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertViewIs('admin.pesanan.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Antrian Pesanan & Produksi')
            ->assertSee('Terapkan')
            ->assertSee('Cari nomor pesanan atau nama User')
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('admin.pesanan.index').'"', false)
            ->assertSee('href="'.route('admin.permohonan-pembatalan.index').'"', false)
            ->assertSee('data-filter-pesanan', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="q"', false);
    }

    public function test_antrean_menampilkan_kolom_wajib_item_preview_alamat_dan_sla(): void
    {
        $pesanan = $this->pesanan('diproses', true, user: $this->user('Siti Aminah'));
        $sku = $pesanan->orderItems->first()->sku;

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSeeInOrder([
                'Nomor Pesanan',
                'User',
                'Total',
                'Status',
                'Tanggal',
                'Aksi',
            ])
            ->assertSee($pesanan->nomor_pesanan)
            ->assertSee('Siti Aminah')
            ->assertSee('Rp 310.000')
            ->assertSee('Diproses')
            ->assertSee('07/12/2026 10:00 WIB')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('30x20')
            ->assertSee($sku)
            ->assertSee('2 pcs')
            ->assertSee('Andhi')
            ->assertSee('+628123456789')
            ->assertSee('Jl. Sumur Bandung No. 1')
            ->assertSee('GUBENG, SURABAYA')
            ->assertSee('SLA 3 hari kerja')
            ->assertSee('Estimasi selesai 10/12/2026')
            ->assertSee('src="'.Storage::disk('public')->url('desain/preview/admin.png').'"', false)
            ->assertSee('href="/admin/pesanan/'.$pesanan->nomor_pesanan.'"', false)
            ->assertSee('aria-label="Lihat detail pesanan '.$pesanan->nomor_pesanan.'"', false)
            ->assertSee('data-status-chip', false)
            ->assertSee('data-domain="pesanan"', false)
            ->assertSee('data-status="diproses"', false);
    }

    public function test_antrean_hanya_menampilkan_pesanan_produksi_secara_default(): void
    {
        $diproses = $this->pesanan('diproses', true);
        $dicetak = $this->pesanan('sedang_dicetak', true);
        $siap = $this->pesanan('siap_kirim', false);
        $menunggu = $this->pesanan('menunggu_validasi', true);
        $selesai = $this->pesanan('selesai', false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSee($diproses->nomor_pesanan)
            ->assertSee($dicetak->nomor_pesanan)
            ->assertSee($siap->nomor_pesanan)
            ->assertDontSee($menunggu->nomor_pesanan)
            ->assertDontSee($selesai->nomor_pesanan);
    }

    public function test_antrean_diurutkan_berdasarkan_tenggat_sla_terdekat_dan_menandai_lewat_sla(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00'));

        $lewat = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-LEWAT-SLA',
        ], [
            'sla_hari' => 1,
        ], [
            'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
        ]);

        $dekat = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-DEKAT-SLA',
        ], [
            'sla_hari' => 2,
        ], [
            'dibayar_pada' => Carbon::parse('2026-12-14 10:00'),
        ]);

        $jauh = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-JAUH-SLA',
        ], [
            'sla_hari' => 10,
        ], [
            'dibayar_pada' => Carbon::parse('2026-12-14 10:00'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSeeInOrder([
                $lewat->nomor_pesanan,
                $dekat->nomor_pesanan,
                $jauh->nomor_pesanan,
            ])
            ->assertSee('data-baris-pesanan="'.$lewat->nomor_pesanan.'" data-lewat-sla="true"', false)
            ->assertDontSee('data-baris-pesanan="'.$dekat->nomor_pesanan.'" data-lewat-sla="true"', false)
            ->assertSee('Melewati SLA')
            ->assertSee('data-lucide="triangle-alert"', false);
    }

    public function test_filter_status_dan_pencarian_nomor_pesanan_atau_nama_user_bekerja(): void
    {
        $siti = $this->user('Siti Aminah');
        $budi = $this->user('Budi Santoso');

        $pesananSiti = $this->pesanan('siap_kirim', true, [
            'nomor_pesanan' => 'INV-SITI-001',
        ], user: $siti);
        $pesananBudi = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-BUDI-002',
        ], user: $budi);

        $this->actingAs($this->adminEcommerce());

        $this->get('/admin/pesanan?status=siap_kirim')
            ->assertOk()
            ->assertSee($pesananSiti->nomor_pesanan)
            ->assertDontSee($pesananBudi->nomor_pesanan)
            ->assertSee('value="siap_kirim" selected', false);

        $this->get('/admin/pesanan?q=INV-SITI-001')
            ->assertOk()
            ->assertSee($pesananSiti->nomor_pesanan)
            ->assertDontSee($pesananBudi->nomor_pesanan)
            ->assertSee('value="INV-SITI-001"', false);

        $this->get('/admin/pesanan?q=Siti')
            ->assertOk()
            ->assertSee($pesananSiti->nomor_pesanan)
            ->assertDontSee($pesananBudi->nomor_pesanan)
            ->assertSee('value="Siti"', false);
    }

    public function test_filter_status_nonproduksi_dari_dashboard_tetap_menampilkan_pesanan(): void
    {
        $menunggu = $this->pesanan('menunggu_pembayaran', true, [
            'nomor_pesanan' => 'INV-MENUNGGU-BAYAR',
        ]);
        $diproses = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-PRODUKSI',
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan?status=menunggu_pembayaran')
            ->assertOk()
            ->assertSee($menunggu->nomor_pesanan)
            ->assertDontSee($diproses->nomor_pesanan);
    }

    public function test_filter_lewat_sla_dan_filter_penjualan_dashboard_tetap_bekerja(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00'));

        $lewat = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-FILTER-LEWAT',
        ], [
            'sla_hari' => 1,
        ], [
            'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
        ]);
        $tepatWaktu = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-FILTER-TEPAT',
        ], [
            'sla_hari' => 7,
        ], [
            'dibayar_pada' => Carbon::parse('2026-12-14 10:00'),
        ]);

        $this->actingAs($this->adminEcommerce());

        $this->get('/admin/pesanan?lewat_sla=1')
            ->assertOk()
            ->assertSee($lewat->nomor_pesanan)
            ->assertDontSee($tepatWaktu->nomor_pesanan)
            ->assertSee('name="lewat_sla"', false);

        $produkId = $lewat->orderItems->first()->variant->product_id;

        $this->get('/admin/pesanan?pembayaran=lunas&dibayar_dari=2026-12-01&dibayar_sampai=2026-12-31&produk_id='.$produkId)
            ->assertOk()
            ->assertSee($lewat->nomor_pesanan)
            ->assertDontSee($tepatWaktu->nomor_pesanan)
            ->assertSee('name="pembayaran"', false)
            ->assertSee('name="dibayar_dari"', false)
            ->assertSee('name="dibayar_sampai"', false)
            ->assertSee('name="produk_id"', false);
    }

    public function test_antrean_kosong_menampilkan_empty_state(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSee('Tidak ada pesanan dalam antrean produksi');
    }

    public function test_antrean_menyertakan_skeleton_tabel_dan_region_aksesibel(): void
    {
        $this->pesanan('diproses', true);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSee('data-pesanan-skeleton', false)
            ->assertSee('data-skeleton-tabel', false)
            ->assertSee('data-skeleton-baris-tabel', false)
            ->assertSee('role="region"', false)
            ->assertSee('aria-label="Tabel antrean pesanan"', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('scope="col"', false);
    }

    public function test_daftar_pesanan_json_tetap_dikembalikan_dan_mendukung_pencarian(): void
    {
        $siti = $this->user('Siti Aminah');
        $budi = $this->user('Budi Santoso');

        $pesananSiti = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-JSON-SITI',
        ], user: $siti);
        $pesananBudi = $this->pesanan('diproses', true, [
            'nomor_pesanan' => 'INV-JSON-BUDI',
        ], user: $budi);

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/pesanan?q=Siti')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomor_pesanan', $pesananSiti->nomor_pesanan)
            ->assertJsonMissing(['nomor_pesanan' => $pesananBudi->nomor_pesanan]);
    }
}
