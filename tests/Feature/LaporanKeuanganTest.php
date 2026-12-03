<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-SCM-05 #1-#3 (UC-53): rekap pemasukan dari pesanan Lunas, pengeluaran dari
 * PO `selesai` memakai jumlah aktual yang diterima, dan laba kotor per periode.
 * Laporan ini dihitung saat diminta, bukan tabel tersendiri.
 */
class LaporanKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function pesanan(string $nomor, string $status = 'selesai'): Order
    {
        return Order::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor_pesanan' => $nomor,
            'status' => $status,
            'subtotal_barang' => 100000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'total' => 100000,
            'nama_penerima' => 'Pembeli',
            'no_hp' => '081234567890',
            'alamat_pengiriman' => 'Jl. Contoh 1',
        ]);
    }

    private function bayar(Order $order, int $jumlah, string $status, string $dibayar): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'jumlah' => $jumlah,
            'status' => $status,
            'dibayar_pada' => $status === 'lunas' ? $dibayar : null,
        ]);
    }

    private function poSelesai(
        string $nomor,
        string $tanggalTerima,
        int $quantity,
        int $diterima,
        int $hargaBeli,
        string $status = 'selesai'
    ): void {
        $distributor = Distributor::create(['nama_toko' => 'CV Kain Nusantara', 'no_hp' => '0811']);

        $po = PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => $nomor,
            'status' => $status,
            'total_biaya' => $quantity * $hargaBeli,
        ]);

        $item = $po->purchaseOrderItems()->create([
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'M / Hitam',
            'sku' => 'TOTE-1',
            'quantity' => $quantity,
            'harga_beli' => $hargaBeli,
        ]);

        $item->goodsReceipts()->create([
            'jumlah_diterima' => $diterima,
            'tanggal_terima' => $tanggalTerima,
        ]);
    }

    public function test_rekap_pemasukan_dari_pesanan_lunas_per_periode(): void
    {
        $this->bayar($this->pesanan('INV-1'), 100000, 'lunas', '2026-12-01 09:00:00');
        $this->bayar($this->pesanan('INV-2'), 250000, 'lunas', '2026-12-03 14:00:00');
        // Di luar periode: tidak boleh ikut.
        $this->bayar($this->pesanan('INV-3'), 500000, 'lunas', '2026-11-30 23:59:59');
        // Belum dibayar: bukan pemasukan.
        $this->bayar($this->pesanan('INV-4'), 900000, 'belum_dibayar', '2026-12-02 10:00:00');

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.total_pemasukan', 350000)
            ->assertJsonCount(2, 'data.pemasukan');

        $pemasukan = collect($res->json('data.pemasukan'))->keyBy('nomor_pesanan');

        $this->assertSame(100000, $pemasukan['INV-1']['nominal']);
        $this->assertSame(250000, $pemasukan['INV-2']['nominal']);
        $this->assertSame('2026-12-01T09:00:00+07:00', $pemasukan['INV-1']['tanggal']);
    }

    public function test_pengeluaran_memakai_jumlah_aktual_dan_hanya_po_selesai(): void
    {
        // Dipesan 10, diterima 8: pengeluaran 8 x 15000 = 120000, bukan 150000.
        $this->poSelesai('PO-A', '2026-12-02', 10, 8, 15000);
        // PO yang belum selesai tidak dihitung pengeluaran.
        $this->poSelesai('PO-B', '2026-12-02', 5, 5, 20000, 'diproses_distributor');
        // Di luar periode.
        $this->poSelesai('PO-C', '2026-11-20', 4, 4, 10000);

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.total_pengeluaran', 120000)
            ->assertJsonCount(1, 'data.pengeluaran');

        $this->assertSame('PO-A', $res->json('data.pengeluaran.0.nomor_po'));
        $this->assertSame('CV Kain Nusantara', $res->json('data.pengeluaran.0.distributor'));
        $this->assertSame(120000, $res->json('data.pengeluaran.0.nominal'));
        $this->assertSame('2026-12-02', $res->json('data.pengeluaran.0.tanggal'));
    }

    public function test_laba_kotor_adalah_pemasukan_dikurangi_pengeluaran(): void
    {
        $this->bayar($this->pesanan('INV-1'), 200000, 'lunas', '2026-12-05 08:00:00');
        $this->poSelesai('PO-A', '2026-12-06', 5, 5, 20000);

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.total_pemasukan', 200000)
            ->assertJsonPath('data.total_pengeluaran', 100000)
            ->assertJsonPath('data.laba_kotor', 100000)
            ->assertJsonPath('data.periode.dari', '2026-12-01')
            ->assertJsonPath('data.periode.sampai', '2026-12-31');
    }

    public function test_tanpa_data_menghasilkan_nol(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.total_pemasukan', 0)
            ->assertJsonPath('data.total_pengeluaran', 0)
            ->assertJsonPath('data.laba_kotor', 0)
            ->assertJsonCount(0, 'data.pemasukan')
            ->assertJsonCount(0, 'data.pengeluaran');
    }

    public function test_rentang_tanggal_divalidasi(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=bukan-tanggal')
            ->assertStatus(422)
            ->assertJsonValidationErrors('dari');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-31&sampai=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sampai');
    }

    public function test_laporan_keuangan_hanya_admin_scm(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->getJson('/admin/laporan-keuangan')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/laporan-keuangan')
            ->assertForbidden();
    }
}
