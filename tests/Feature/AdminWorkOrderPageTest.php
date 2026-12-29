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
use Tests\TestCase;

/**
 * S-ADM-E-04 (3/7): Work Order untuk pesanan custom berstatus Diproses.
 * FR-ORDR-03 #2: tombol Unduh Work Order di detail pesanan membuka lembar
 * kerja siap cetak berisi spesifikasi produk, render desain final, jumlah,
 * dan tenggat SLA. Respons JSON lama tetap utuh lewat content negotiation.
 */
class AdminWorkOrderPageTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $gantiPesanan
     * @param  array<string, mixed>  $gantiDesain
     * @param  array<string, mixed>  $gantiItem
     */
    private function pesanan(
        string $nomor = 'INV-WO-1',
        string $status = 'diproses',
        bool $custom = true,
        array $gantiPesanan = [],
        array $gantiDesain = [],
        array $gantiItem = [],
    ): Order {
        $user = User::factory()->create();

        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $custom ? 'Tas Rotan Custom' : 'Tote Bag',
            'deskripsi' => 'Produk untuk pengujian work order',
            'tipe' => $custom ? 'custom' : 'jadi',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => $custom ? 7 : null,
        ]);

        $varian = $produk->variants()->create([
            'sku' => ($custom ? 'TAS-WO-' : 'TOTE-WO-').$nomor,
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
            'preview_gambar' => 'desain/preview/wo.png',
            'status' => 'disetujui',
            'versi' => 2,
        ], $gantiDesain)) : null;

        $pesanan = Order::create(array_merge([
            'user_id' => $user->id,
            'nomor_pesanan' => $nomor,
            'status' => $status,
            'subtotal_barang' => 300000,
            'ongkir' => 0,
            'total' => 300000,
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
            'quantity' => 2,
            'harga_satuan' => 150000,
            'sla_hari' => $custom ? 3 : null,
        ], $gantiItem));

        Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-wo-'.$nomor,
            'jumlah' => 300000,
            'status' => 'lunas',
            'dibayar_pada' => Carbon::parse('2026-12-07 10:00'),
        ]);

        return $pesanan;
    }

    public function test_detail_pesanan_custom_diproses_menampilkan_tombol_unduh_work_order(): void
    {
        $pesanan = $this->pesanan();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('data-tautan-work-order', false)
            ->assertSee('href="'.route('admin.pesanan.work-order', $pesanan->nomor_pesanan).'"', false)
            ->assertSee('data-lucide="download"', false)
            ->assertSee('Unduh Work Order');
    }

    public function test_tombol_work_order_tidak_tampil_untuk_pesanan_yang_tidak_memenuhi_syarat(): void
    {
        $admin = $this->adminEcommerce();

        $kasus = [
            'produk jadi diproses' => $this->pesanan('INV-WO-JADI', 'diproses', false),
            'custom sedang dicetak' => $this->pesanan('INV-WO-CETAK', 'sedang_dicetak'),
            'custom siap kirim' => $this->pesanan('INV-WO-SIAP', 'siap_kirim'),
            'desain belum disetujui' => $this->pesanan(
                'INV-WO-REVISI',
                'diproses',
                gantiDesain: ['status' => 'perlu_revisi'],
            ),
        ];

        foreach ($kasus as $nama => $pesanan) {
            $this->actingAs($admin)
                ->get('/admin/pesanan/'.$pesanan->nomor_pesanan)
                ->assertOk()
                ->assertDontSee('data-tautan-work-order', false)
                ->assertDontSee('Unduh Work Order');
        }
    }

    public function test_browser_menampilkan_lembar_work_order_siap_cetak_atau_simpan_pdf(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 11:00'));
        $this->pesanan();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/INV-WO-1/work-order')
            ->assertOk()
            ->assertViewIs('admin.pesanan.work-order')
            ->assertSee('data-halaman-work-order', false)
            ->assertSee('Work Order Produksi')
            ->assertSee('Toko Nichibag')
            ->assertSee('INV-WO-1')
            ->assertSee('Diproses')
            ->assertSee('Spesifikasi Produk')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('30x20')
            ->assertSee('TAS-WO-INV-WO-1')
            ->assertSee('Jumlah')
            ->assertSee('Render Desain Final')
            ->assertSee('src="/storage/desain/preview/wo.png"', false)
            ->assertSee('alt="Render desain final Tas Rotan Custom"', false)
            ->assertSee('Tenggat SLA')
            ->assertSee('3 hari kerja')
            ->assertSee('10/12/2026 10:00 WIB')
            ->assertSee('Dicetak 07/12/2026 11:00 WIB')
            ->assertSee('data-tombol-cetak-work-order', false)
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('href="'.route('admin.pesanan.show', 'INV-WO-1').'"', false)
            ->assertSee('Kembali ke Detail Pesanan')
            ->assertDontSee('application/pdf');
    }

    public function test_lembar_work_order_tanpa_render_menampilkan_keterangan_tidak_tersedia(): void
    {
        $this->pesanan(gantiDesain: ['preview_gambar' => null]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pesanan/INV-WO-1/work-order')
            ->assertOk()
            ->assertSee('Render Desain Final')
            ->assertSee('Render desain belum tersedia');
    }

    public function test_browser_work_order_menolak_pesanan_tidak_valid_dan_tidak_ditemukan(): void
    {
        $admin = $this->adminEcommerce();
        $this->pesanan('INV-WO-BELUM', 'menunggu_pembayaran');

        $this->actingAs($admin)
            ->get('/admin/pesanan/INV-WO-BELUM/work-order')
            ->assertStatus(422);

        $this->actingAs($admin)
            ->get('/admin/pesanan/INV-WO-TIDAK-ADA/work-order')
            ->assertNotFound();
    }

    public function test_work_order_browser_hanya_untuk_admin_ecommerce_dan_guest_diarahkan_login(): void
    {
        $this->pesanan();

        foreach (['user', 'admin_scm'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/admin/pesanan/INV-WO-1/work-order')
                ->assertForbidden();
        }

        auth()->logout();

        $this->get('/admin/pesanan/INV-WO-1/work-order')
            ->assertRedirect(route('login'));
    }
}
