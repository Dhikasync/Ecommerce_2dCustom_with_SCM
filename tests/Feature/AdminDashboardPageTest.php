<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use App\Support\LabelStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-01 (1/4 sampai 3/4): Dashboard Admin Ecommerce.
 * FR-DASH-01 #1-#6 + FR-AUTH-01 #1/#7: hanya Admin Ecommerce, login
 * diarahkan ke dashboard, kartu tugas/ringkasan pesanan/penjualan menaut ke
 * daftar terfilter, pesanan custom yang melewati SLA dihitung, dan ringkasan
 * penjualan mengikuti periode yang dipilih.
 */
class AdminDashboardPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function user(string $nama = 'Siti Aminah'): User
    {
        return User::factory()->create(['role' => 'user', 'name' => $nama]);
    }

    private function template(string $namaProduk = 'Tas Rotan Custom'): Template
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $namaProduk,
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
        ]);

        return Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template '.$namaProduk,
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'area_x' => 50,
            'area_y' => 40,
            'area_lebar' => 300,
            'area_tinggi' => 200,
            'is_aktif' => true,
        ]);
    }

    /** @param array<string, mixed> $ganti */
    private function desain(User $user, Template $template, array $ganti = []): Design
    {
        return Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'data_desain' => ['elemen' => []],
            'status' => 'menunggu_validasi',
            'versi' => 1,
            'diajukan_pada' => now(),
        ], $ganti));
    }

    /** @param array<string, mixed> $ganti */
    private function pesanan(string $status = 'siap_kirim', array $ganti = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $this->user()->id,
            'nomor_pesanan' => 'INV-DASH-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'subtotal_barang' => 150000,
            'ongkir' => 0,
            'total' => 150000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ], $ganti));
    }

    /** @param array<string, mixed> $ganti */
    private function permohonan(Order $pesanan, string $status = 'menunggu_persetujuan', array $ganti = []): CancellationRequest
    {
        return CancellationRequest::create(array_merge([
            'order_id' => $pesanan->id,
            'user_id' => $pesanan->user_id,
            'alasan' => 'Berubah pikiran',
            'status' => $status,
            'alasan_penolakan' => $status === 'ditolak' ? 'Sudah masuk produksi' : null,
            'stok_dikembalikan' => $status === 'disetujui' ? true : null,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $gantiPesanan
     * @param  array<string, mixed>  $gantiItem
     * @param  array<string, mixed>  $gantiPembayaran
     */
    private function pesananDenganItem(
        string $status,
        bool $custom,
        array $gantiPesanan = [],
        array $gantiItem = [],
        array $gantiPembayaran = [],
    ): Order {
        $user = $this->user();
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $custom ? 'Tas Rotan Custom' : 'Tote Bag',
            'deskripsi' => 'Tas',
            'tipe' => $custom ? 'custom' : 'jadi',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => $custom ? 3 : null,
        ]);
        $varian = $produk->variants()->create([
            'sku' => 'SKU-'.strtoupper((string) Str::ulid()),
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);
        $desain = $custom ? Design::create([
            'user_id' => $user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'status' => 'disetujui',
            'versi' => 1,
        ]) : null;

        $pesanan = Order::create(array_merge([
            'user_id' => $user->id,
            'nomor_pesanan' => 'INV-SLA-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'subtotal_barang' => 150000,
            'ongkir' => 0,
            'total' => 150000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ], $gantiPesanan));

        $pesanan->orderItems()->create(array_merge([
            'variant_id' => $varian->id,
            'design_id' => $desain?->id,
            'nama_produk' => $produk->nama,
            'nama_varian' => '30x20',
            'sku' => $varian->sku,
            'quantity' => 1,
            'harga_satuan' => 150000,
            'sla_hari' => $custom ? 3 : null,
        ], $gantiItem));

        Payment::create(array_merge([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-'.strtoupper((string) Str::ulid()),
            'jumlah' => 150000,
            'status' => 'lunas',
            'dibayar_pada' => now()->subDay(),
        ], $gantiPembayaran));

        return $pesanan;
    }

    /** @return array{0: Product, 1: Variant} */
    private function produkJadi(string $nama): array
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $nama,
            'deskripsi' => 'Produk '.$nama,
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ]);

        $varian = $produk->variants()->create([
            'sku' => 'SKU-'.strtoupper((string) Str::ulid()),
            'harga' => 50000,
            'berat' => 200,
            'moq' => 1,
        ]);

        return [$produk, $varian];
    }

    /**
     * @param  array<int, array{varian: Variant, quantity: int}>  $items
     * @param  array<string, mixed>  $gantiPembayaran
     */
    private function pesananTerbayar(
        array $items,
        string $statusBayar = 'lunas',
        string|Carbon|null $dibayarPada = null,
        int $total = 100000,
        array $gantiPembayaran = [],
        string $statusPesanan = 'diproses',
    ): Order {
        $pesanan = $this->pesanan($statusPesanan, ['subtotal_barang' => $total, 'total' => $total]);

        foreach ($items as $item) {
            $varian = $item['varian'];

            $pesanan->orderItems()->create([
                'variant_id' => $varian->id,
                'nama_produk' => $varian->product->nama,
                'nama_varian' => '30x20',
                'sku' => $varian->sku,
                'quantity' => $item['quantity'],
                'harga_satuan' => 50000,
            ]);
        }

        Payment::create(array_merge([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-'.strtoupper((string) Str::ulid()),
            'jumlah' => $total,
            'status' => $statusBayar,
            'dibayar_pada' => $dibayarPada === null ? null : Carbon::parse($dibayarPada),
        ], $gantiPembayaran));

        return $pesanan;
    }

    private function tautanPesananLunas(string $dari, string $sampai, ?int $produkId = null): string
    {
        $parameter = [
            'pembayaran' => 'lunas',
            'dibayar_dari' => $dari,
            'dibayar_sampai' => $sampai,
        ];

        if ($produkId !== null) {
            $parameter['produk_id'] = $produkId;
        }

        return e(route('admin.pesanan.index', $parameter));
    }

    public function test_dashboard_hanya_untuk_admin_ecommerce_dan_guest_diarahkan_ke_login(): void
    {
        $this->get('/admin/ecommerce/dashboard')->assertRedirect('/login');
        $this->getJson('/admin/ecommerce/dashboard')->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'admin_scm']))
            ->getJson('/admin/ecommerce/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke halaman ini');

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/ecommerce/dashboard')
            ->assertForbidden();
    }

    public function test_admin_ecommerce_melihat_dashboard_dengan_layout_dan_sidebar_aktif(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertViewIs('admin.dashboard.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Dashboard Admin Ecommerce')
            ->assertSee('href="'.route('dashboard.index').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Dashboard (belum tersedia)');
    }

    public function test_ringkasan_tugas_menghitung_desain_pembatalan_dan_siap_kirim(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $template = $this->template();
        $siti = $this->user('Siti Aminah');
        $budi = $this->user('Budi Santoso');

        // Dua desain menunggu validasi, satu di antaranya terlambat (> 2 hari kerja).
        $this->desain($siti, $template, ['diajukan_pada' => Carbon::parse('2026-12-04 09:00')]);
        $this->desain($budi, $template, ['diajukan_pada' => Carbon::parse('2026-12-08 09:00')]);
        // Bukan antrean: tidak boleh ikut terhitung.
        $this->desain($siti, $template, [
            'status' => 'disetujui',
            'diajukan_pada' => Carbon::parse('2026-12-01 09:00'),
        ]);

        // Dua permohonan menunggu persetujuan, satu sudah ditolak.
        $this->permohonan($this->pesanan('diproses'));
        $this->permohonan($this->pesanan('diproses'));
        $this->permohonan($this->pesanan('diproses'), 'ditolak');

        // Dua pesanan Siap Kirim, ditambah status lain yang tidak dihitung di kartu ini.
        $this->pesanan('siap_kirim');
        $this->pesanan('siap_kirim');
        $this->pesanan('diproses');
        $this->pesanan('selesai');

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('data-kartu-dashboard="validasi-menunggu" data-nilai="2"', false)
            ->assertSee('data-kartu-dashboard="validasi-terlambat" data-nilai="1"', false)
            ->assertSee('data-kartu-dashboard="permohonan-pembatalan" data-nilai="2"', false)
            ->assertSee('data-kartu-dashboard="siap-kirim" data-nilai="2"', false)
            ->assertSee('Desain Menunggu Validasi')
            ->assertSee('Terlambat Divalidasi')
            ->assertSee('Permohonan Pembatalan')
            ->assertSee('Siap Kirim')
            ->assertSee('triangle-alert', false);
    }

    public function test_kartu_ringkasan_tugas_menaut_ke_daftar_terfilter(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('validasi.index').'" data-kartu-dashboard="validasi-menunggu"', false)
            ->assertSee('href="'.route('validasi.index', ['terlambat' => 1]).'" data-kartu-dashboard="validasi-terlambat"', false)
            ->assertSee('href="'.route('admin.permohonan-pembatalan.index').'" data-kartu-dashboard="permohonan-pembatalan"', false)
            ->assertSee('href="'.route('admin.pesanan.index', ['status' => 'siap_kirim']).'" data-kartu-dashboard="siap-kirim"', false);
    }

    public function test_antrean_validasi_terfilter_hanya_menampilkan_desain_terlambat(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $template = $this->template();
        $terlambat = $this->desain($this->user('Terlambat'), $template, [
            'diajukan_pada' => Carbon::parse('2026-12-04 09:00'),
        ]);
        $tepatWaktu = $this->desain($this->user('Tepat Waktu'), $template, [
            'diajukan_pada' => Carbon::parse('2026-12-08 09:00'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain?terlambat=1')
            ->assertOk()
            ->assertSee('data-baris-validasi="'.$terlambat->id.'"', false)
            ->assertDontSee('data-baris-validasi="'.$tepatWaktu->id.'"', false);

        $this->getJson('/admin/validasi-desain?terlambat=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $terlambat->id);
    }

    public function test_daftar_pesanan_admin_bisa_disaring_status_untuk_tautan_dashboard(): void
    {
        $siap = $this->pesanan('siap_kirim');
        $this->pesanan('diproses');

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/pesanan?status=siap_kirim')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomor_pesanan', $siap->nomor_pesanan);

        $this->getJson('/admin/pesanan?status=tidak_valid')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_ringkasan_pesanan_per_status_menampilkan_sembilan_status_lampiran_b(): void
    {
        $harapan = array_fill_keys(Order::STATUS, 0);

        foreach (['menunggu_validasi', 'menunggu_validasi', 'diproses', 'siap_kirim', 'selesai', 'dibatalkan'] as $status) {
            $this->pesanan($status);
            $harapan[$status]++;
        }

        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Pesanan');

        foreach (Order::STATUS as $status) {
            $response
                ->assertSee('href="'.route('admin.pesanan.index', ['status' => $status]).'" data-kartu-status="'.$status.'" data-nilai="'.$harapan[$status].'"', false)
                ->assertSee(LabelStatus::pesanan($status)['label']);
        }
    }

    public function test_kartu_pesanan_custom_melewati_sla_menghitung_pesanan_aktif_saja(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        // Lewat SLA: dibayar Senin 7 Des, SLA 3 hari kerja -> tenggat Kamis 10 Des.
        $this->pesananDenganItem('diproses', true, [], ['sla_hari' => 3], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);
        $this->pesananDenganItem('sedang_dicetak', true, [], ['sla_hari' => 1], ['dibayar_pada' => Carbon::parse('2026-12-14 09:00')]);

        // Belum lewat SLA: dibayar Selasa 15 Des, SLA 7 hari kerja.
        $this->pesananDenganItem('diproses', true, [], ['sla_hari' => 7], ['dibayar_pada' => Carbon::parse('2026-12-15 09:00')]);

        // Sudah selesai produksi atau bukan pesanan custom: tidak dihitung.
        $this->pesananDenganItem('dikirim', true, [], ['sla_hari' => 1], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);
        $this->pesananDenganItem('selesai', true, [], ['sla_hari' => 1], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);
        $this->pesananDenganItem('dibatalkan', true, [], ['sla_hari' => 1], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);
        $this->pesananDenganItem('diproses', false, [], [], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);

        // SLA pesanan memakai batas terpanjang di antara item custom-nya.
        $pesananBanyakItem = $this->pesananDenganItem('diproses', true, [], ['sla_hari' => 2], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);
        $pesananBanyakItem->orderItems()->create([
            'variant_id' => $pesananBanyakItem->orderItems()->first()->variant_id,
            'design_id' => $pesananBanyakItem->orderItems()->first()->design_id,
            'nama_produk' => 'Tas Rotan Custom',
            'nama_varian' => '40x30',
            'sku' => 'SKU-TAMBAHAN',
            'quantity' => 1,
            'harga_satuan' => 150000,
            'sla_hari' => 10,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee(
                'href="'.route('admin.pesanan.index', ['lewat_sla' => 1]).'" data-kartu-dashboard="lewat-sla" data-nilai="2"',
                false,
            )
            ->assertSee('Pesanan Custom Melewati SLA');
    }

    public function test_daftar_pesanan_admin_bisa_disaring_melewati_sla(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        $lewat = $this->pesananDenganItem('diproses', true, [], ['sla_hari' => 3], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);
        $this->pesananDenganItem('siap_kirim', true, [], ['sla_hari' => 1], ['dibayar_pada' => Carbon::parse('2026-12-14 09:00')]);
        $this->pesananDenganItem('diproses', true, [], ['sla_hari' => 7], ['dibayar_pada' => Carbon::parse('2026-12-15 09:00')]);
        $this->pesananDenganItem('diproses', false, [], [], ['dibayar_pada' => Carbon::parse('2026-12-07 09:00')]);

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/pesanan?lewat_sla=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['nomor_pesanan' => $lewat->nomor_pesanan]);

        $this->getJson('/admin/pesanan?lewat_sla=bukan')
            ->assertStatus(422)
            ->assertJsonValidationErrors('lewat_sla');
    }

    public function test_ringkasan_penjualan_menghitung_total_pesanan_lunas_dan_produk_terlaris(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        [$tote, $varianTote] = $this->produkJadi('Tote Bag');
        [, $varianPouch] = $this->produkJadi('Pouch');

        // Dalam periode bawaan 30 hari (17 Nov - 16 Des 2026).
        $this->pesananTerbayar(
            [['varian' => $varianTote, 'quantity' => 2], ['varian' => $varianPouch, 'quantity' => 1]],
            'lunas',
            '2026-12-16 09:00',
            200000,
        );
        $this->pesananTerbayar(
            [['varian' => $varianTote, 'quantity' => 3]],
            'lunas',
            '2026-12-15 12:00',
            150000,
        );
        // Di luar periode 30 hari.
        $this->pesananTerbayar(
            [['varian' => $varianPouch, 'quantity' => 5]],
            'lunas',
            '2026-11-10 12:00',
            500000,
        );
        // Belum dibayar dan sudah dikembalikan: bukan penjualan Lunas.
        $this->pesananTerbayar(
            [['varian' => $varianPouch, 'quantity' => 4]],
            'belum_dibayar',
            null,
            100000,
        );
        $this->pesananTerbayar(
            [['varian' => $varianPouch, 'quantity' => 4]],
            'dikembalikan',
            '2026-12-14 12:00',
            120000,
        );

        $tautanLunas = $this->tautanPesananLunas('2026-11-17', '2026-12-16');
        $tautanTerlaris = $this->tautanPesananLunas('2026-11-17', '2026-12-16', $tote->id);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Penjualan')
            ->assertSee('30 Hari Terakhir')
            ->assertSee('href="'.$tautanLunas.'" data-kartu-penjualan="total-penjualan" data-nilai="350000"', false)
            ->assertSee('href="'.$tautanLunas.'" data-kartu-penjualan="pesanan-lunas" data-nilai="2"', false)
            ->assertSee('href="'.$tautanTerlaris.'" data-kartu-penjualan="produk-terlaris" data-nilai="5"', false)
            ->assertSee('Rp 350.000')
            ->assertSee('Tote Bag')
            ->assertSee('5 pcs');
    }

    public function test_pemilih_periode_penjualan_menyaring_hari_ini_7_hari_dan_rentang_tanggal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        [, $varian] = $this->produkJadi('Tote Bag');

        // Hari ini, 7 hari terakhir (10-16 Des), 30 hari terakhir (17 Nov-16 Des),
        // dan lebih lama dari 30 hari.
        $this->pesananTerbayar([['varian' => $varian, 'quantity' => 1]], 'lunas', '2026-12-16 08:00', 100000);
        $this->pesananTerbayar([['varian' => $varian, 'quantity' => 2]], 'lunas', '2026-12-12 08:00', 200000);
        $this->pesananTerbayar([['varian' => $varian, 'quantity' => 4]], 'lunas', '2026-12-05 08:00', 400000);
        $this->pesananTerbayar([['varian' => $varian, 'quantity' => 8]], 'lunas', '2026-11-16 23:59', 800000);

        $admin = $this->adminEcommerce();

        // Bawaan: 30 hari terakhir, tautan preset aktif ditandai aria-current.
        $this->actingAs($admin)
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('dashboard.index', ['periode' => 'hari_ini']).'" data-pilih-periode="hari_ini"', false)
            ->assertSee('href="'.route('dashboard.index', ['periode' => '7_hari']).'" data-pilih-periode="7_hari"', false)
            ->assertSee('href="'.route('dashboard.index', ['periode' => '30_hari']).'" data-pilih-periode="30_hari" aria-current="true"', false)
            ->assertSee('data-kartu-penjualan="total-penjualan" data-nilai="700000"', false)
            ->assertSee('data-kartu-penjualan="pesanan-lunas" data-nilai="3"', false)
            ->assertSee('data-kartu-penjualan="produk-terlaris" data-nilai="7"', false);

        $this->get('/admin/ecommerce/dashboard?periode=hari_ini')
            ->assertOk()
            ->assertSee('Hari Ini')
            ->assertSee('href="'.$this->tautanPesananLunas('2026-12-16', '2026-12-16').'" data-kartu-penjualan="total-penjualan" data-nilai="100000"', false)
            ->assertSee('data-kartu-penjualan="pesanan-lunas" data-nilai="1"', false)
            ->assertSee('data-kartu-penjualan="produk-terlaris" data-nilai="1"', false);

        $this->get('/admin/ecommerce/dashboard?periode=7_hari')
            ->assertOk()
            ->assertSee('7 Hari Terakhir')
            ->assertSee('href="'.$this->tautanPesananLunas('2026-12-10', '2026-12-16').'" data-kartu-penjualan="total-penjualan" data-nilai="300000"', false)
            ->assertSee('data-kartu-penjualan="pesanan-lunas" data-nilai="2"', false)
            ->assertSee('data-kartu-penjualan="produk-terlaris" data-nilai="3"', false);

        $this->get('/admin/ecommerce/dashboard?periode=rentang&dari=2026-12-05&sampai=2026-12-12')
            ->assertOk()
            ->assertSee('Rentang Tanggal')
            ->assertSee('href="'.$this->tautanPesananLunas('2026-12-05', '2026-12-12').'" data-kartu-penjualan="total-penjualan" data-nilai="600000"', false)
            ->assertSee('data-kartu-penjualan="pesanan-lunas" data-nilai="2"', false)
            ->assertSee('data-kartu-penjualan="produk-terlaris" data-nilai="6"', false)
            ->assertSee('name="periode" value="rentang"', false)
            ->assertSee('name="dari"', false)
            ->assertSee('name="sampai"', false)
            ->assertSee('value="2026-12-05"', false)
            ->assertSee('value="2026-12-12"', false);

        $this->getJson('/admin/ecommerce/dashboard?periode=tidak_dikenal')
            ->assertStatus(422)
            ->assertJsonValidationErrors('periode');

        $this->getJson('/admin/ecommerce/dashboard?periode=rentang')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dari', 'sampai']);

        $this->getJson('/admin/ecommerce/dashboard?periode=rentang&dari=2026-12-16&sampai=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sampai');
    }

    public function test_ringkasan_penjualan_kosong_menampilkan_nol_dan_pesan_belum_ada_aktivitas(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        $tautanLunas = $this->tautanPesananLunas('2026-11-17', '2026-12-16');

        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Penjualan')
            ->assertSee('data-dashboard-kosong', false)
            ->assertSee('Belum ada aktivitas')
            ->assertSee('href="'.$tautanLunas.'" data-kartu-penjualan="total-penjualan" data-nilai="0"', false)
            ->assertSee('href="'.$tautanLunas.'" data-kartu-penjualan="pesanan-lunas" data-nilai="0"', false)
            ->assertSee('href="'.$tautanLunas.'" data-kartu-penjualan="produk-terlaris" data-nilai="0"', false)
            ->assertSee('Rp 0')
            ->assertSee('Belum ada produk terjual');

        // Pesan kosong dashboard tampil sekali, tidak berulang di tiap bagian.
        $this->assertSame(1, substr_count($response->getContent(), 'Belum ada aktivitas'));
    }

    public function test_daftar_pesanan_admin_bisa_disaring_pembayaran_lunas_periode_dan_produk(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        [$tote, $varianTote] = $this->produkJadi('Tote Bag');
        [, $varianPouch] = $this->produkJadi('Pouch');

        $toteDalam = $this->pesananTerbayar([['varian' => $varianTote, 'quantity' => 1]], 'lunas', '2026-12-15 10:00', 100000);
        $pouchDalam = $this->pesananTerbayar([['varian' => $varianPouch, 'quantity' => 1]], 'lunas', '2026-12-14 10:00', 100000);
        $this->pesananTerbayar([['varian' => $varianTote, 'quantity' => 1]], 'lunas', '2026-12-01 10:00', 100000);
        $this->pesananTerbayar([['varian' => $varianTote, 'quantity' => 1]], 'belum_dibayar', null, 100000);

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/pesanan?pembayaran=lunas&dibayar_dari=2026-12-10&dibayar_sampai=2026-12-16')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['nomor_pesanan' => $toteDalam->nomor_pesanan])
            ->assertJsonFragment(['nomor_pesanan' => $pouchDalam->nomor_pesanan]);

        $this->getJson('/admin/pesanan?pembayaran=lunas&dibayar_dari=2026-12-10&dibayar_sampai=2026-12-16&produk_id='.$tote->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomor_pesanan', $toteDalam->nomor_pesanan);

        $this->getJson('/admin/pesanan?pembayaran=tidak_valid')
            ->assertStatus(422)
            ->assertJsonValidationErrors('pembayaran');

        $this->getJson('/admin/pesanan?dibayar_dari=2026-12-16&dibayar_sampai=2026-12-10')
            ->assertStatus(422)
            ->assertJsonValidationErrors('dibayar_sampai');
    }

    public function test_komponen_skeleton_menyediakan_varian_dashboard(): void
    {
        $html = view('components.skeleton', ['type' => 'dashboard'])->render();

        $this->assertStringContainsString('data-skeleton-dashboard', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('aria-label="Memuat dashboard"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertSame(4, substr_count($html, 'data-skeleton-kartu-dashboard'));
        $this->assertSame(9, substr_count($html, 'data-skeleton-kartu-status'));
        $this->assertSame(3, substr_count($html, 'data-skeleton-kartu-penjualan'));
        $this->assertStringContainsString('sm:grid-cols-2 xl:grid-cols-4', $html);
        $this->assertStringContainsString('sm:grid-cols-2 xl:grid-cols-3', $html);
        $this->assertGreaterThanOrEqual(20, substr_count($html, 'skeleton-shimmer'));
        $this->assertStringNotContainsString('animate-spin', $html);
    }

    public function test_dashboard_menyertakan_skeleton_kartu_dan_skrip_pemuatan(): void
    {
        $html = $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard?periode=7_hari')
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        $skeleton = $xpath->query('//*[@data-dashboard-skeleton]')->item(0);
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-dashboard]', $skeleton)->item(0));

        $konten = $xpath->query('//*[@data-dashboard-konten]')->item(0);
        $this->assertNotNull($konten);
        $this->assertFalse($konten->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-form-periode-penjualan]', $konten)->item(0));

        $js = resource_path('js/dashboard.js');
        $this->assertFileExists($js);
        $isi = file_get_contents($js);

        foreach ([
            'data-halaman-dashboard',
            'data-dashboard-skeleton',
            'data-dashboard-konten',
            'data-pilih-periode',
            'data-form-periode-penjualan',
            "removeAttribute('hidden')",
            "setAttribute('hidden'",
            'aria-busy',
            'kurangiGerakan',
            "addEventListener('pageshow'",
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $isi, "dashboard.js harus memuat {$potongan}");
        }

        $this->assertStringContainsString(
            "import './dashboard';",
            file_get_contents(resource_path('js/app.js')),
        );
    }

    public function test_dashboard_kosong_menampilkan_semua_kartu_nol_tautan_dan_pesan_belum_ada_aktivitas(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        $tautanLunas = $this->tautanPesananLunas('2026-11-17', '2026-12-16');

        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertSee('data-dashboard-kosong', false)
            ->assertSee('Belum ada aktivitas')
            ->assertSee('Rp 0')
            ->assertSee('Belum ada produk terjual');

        $html = $response->getContent();
        $xpath = $this->xpath($html);

        $this->assertSame(5, $xpath->query('//*[@data-kartu-dashboard]')->length);
        $this->assertSame(9, $xpath->query('//*[@data-kartu-status]')->length);
        $this->assertSame(3, $xpath->query('//*[@data-kartu-penjualan]')->length);

        $this->assertStringContainsString('href="'.route('validasi.index').'" data-kartu-dashboard="validasi-menunggu" data-nilai="0"', $html);
        $this->assertStringContainsString('href="'.route('validasi.index', ['terlambat' => 1]).'" data-kartu-dashboard="validasi-terlambat" data-nilai="0"', $html);
        $this->assertStringContainsString('href="'.route('admin.permohonan-pembatalan.index').'" data-kartu-dashboard="permohonan-pembatalan" data-nilai="0"', $html);
        $this->assertStringContainsString('href="'.route('admin.pesanan.index', ['status' => 'siap_kirim']).'" data-kartu-dashboard="siap-kirim" data-nilai="0"', $html);
        $this->assertStringContainsString('href="'.route('admin.pesanan.index', ['lewat_sla' => 1]).'" data-kartu-dashboard="lewat-sla" data-nilai="0"', $html);

        foreach (Order::STATUS as $status) {
            $this->assertStringContainsString(
                'href="'.route('admin.pesanan.index', ['status' => $status]).'" data-kartu-status="'.$status.'" data-nilai="0"',
                $html,
            );
        }

        $this->assertStringContainsString('href="'.$tautanLunas.'" data-kartu-penjualan="total-penjualan" data-nilai="0"', $html);
        $this->assertStringContainsString('href="'.$tautanLunas.'" data-kartu-penjualan="pesanan-lunas" data-nilai="0"', $html);
        $this->assertStringContainsString('href="'.$tautanLunas.'" data-kartu-penjualan="produk-terlaris" data-nilai="0"', $html);
    }

    public function test_semua_kartu_dashboard_menaut_ke_daftar_terfilter_dan_responsif(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        [$produk, $varian] = $this->produkJadi('Tote Bag');
        $this->pesananTerbayar([['varian' => $varian, 'quantity' => 1]], 'lunas', '2026-12-15 10:00', 100000);

        $html = $this->actingAs($this->adminEcommerce())
            ->get('/admin/ecommerce/dashboard')
            ->assertOk()
            ->assertDontSee('data-dashboard-kosong', false)
            ->getContent();

        $xpath = $this->xpath($html);
        $kartu = $xpath->query('//*[@data-halaman-dashboard]//*[@data-kartu-dashboard or @data-kartu-status or @data-kartu-penjualan]');

        $this->assertSame(17, $kartu->length);

        $tautan = [];

        foreach ($kartu as $node) {
            $href = trim($node->getAttribute('href'));

            $this->assertSame('a', strtolower($node->nodeName));
            $this->assertNotSame('', $href);
            $this->assertNotSame('#', $href);
            $this->assertStringStartsNotWith('javascript:', $href);
            $this->assertNotSame('', trim($node->textContent));
            $this->assertSame(0, $xpath->query('.//a | .//button', $node)->length);
            $this->assertStringContainsString('min-h-[44px]', $node->getAttribute('class'));
            $this->assertStringContainsString('focus-visible:ring-2', $node->getAttribute('class'));

            $tautan[$href] = true;
        }

        $this->assertGreaterThanOrEqual(15, count($tautan));

        foreach (array_keys($tautan) as $href) {
            $bagian = parse_url($href);
            $target = ($bagian['path'] ?? '/').(isset($bagian['query']) ? '?'.$bagian['query'] : '');

            $this->get($target)->assertOk();
        }

        // Produk terlaris menaut ke daftar pesanan yang memuat produk tersebut.
        $this->assertStringContainsString(
            'href="'.$this->tautanPesananLunas('2026-11-17', '2026-12-16', $produk->id).'" data-kartu-penjualan="produk-terlaris" data-nilai="1"',
            $html,
        );
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument;
        $sebelum = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return new \DOMXPath($dom);
    }
}
