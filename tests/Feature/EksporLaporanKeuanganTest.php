<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * FR-SCM-05 #5 (UC-53): laporan periode yang sudah tampil bisa diunduh sebagai
 * PDF atau CSV untuk periode yang sama, tanpa menghitung ulang aturannya.
 */
class EksporLaporanKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function pesanan(string $nomor): Order
    {
        return Order::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor_pesanan' => $nomor,
            'status' => 'selesai',
            'subtotal_barang' => 100000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'total' => 100000,
            'nama_penerima' => 'Pembeli',
            'no_hp' => '081234567890',
            'alamat_pengiriman' => 'Jl. Contoh 1',
        ]);
    }

    private function bayar(string $nomor, int $jumlah, string $dibayar): void
    {
        Payment::create([
            'order_id' => $this->pesanan($nomor)->id,
            'jumlah' => $jumlah,
            'status' => 'lunas',
            'dibayar_pada' => $dibayar,
        ]);
    }

    private function poSelesai(string $nomor, string $tanggalTerima, int $diterima, int $hargaBeli): void
    {
        $po = PurchaseOrder::create([
            'distributor_id' => Distributor::create([
                'nama_toko' => 'CV Kain Nusantara',
                'no_hp' => '0811',
            ])->id,
            'nomor_po' => $nomor,
            'status' => 'selesai',
            'total_biaya' => $diterima * $hargaBeli,
        ]);

        $po->purchaseOrderItems()->create([
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'M / Hitam',
            'sku' => 'TOTE-1',
            'quantity' => $diterima,
            'harga_beli' => $hargaBeli,
        ])->goodsReceipts()->create([
            'jumlah_diterima' => $diterima,
            'tanggal_terima' => $tanggalTerima,
        ]);
    }

    public function test_ekspor_csv_berisi_pemasukan_pengeluaran_dan_laba_periode(): void
    {
        $this->bayar('INV-1', 100000, '2026-12-01 09:00:00');
        $this->bayar('INV-2', 250000, '2026-12-03 14:00:00');
        // Di luar periode: tidak boleh ikut terunduh.
        $this->bayar('INV-3', 500000, '2026-11-30 23:59:59');
        $this->poSelesai('PO-1', '2026-12-03', 3, 10000);

        $res = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan/ekspor?format=csv&dari=2026-12-01&sampai=2026-12-31')
            ->assertOk();

        $this->assertStringContainsString('text/csv', $res->headers->get('content-type'));
        $this->assertStringContainsString(
            'attachment; filename=laporan-keuangan-2026-12-01_sd_2026-12-31.csv',
            $res->headers->get('content-disposition'),
        );

        $isi = $res->getContent();

        // BOM UTF-8 supaya Excel membaca huruf ber-aksen dengan benar.
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('Periode;01/12/2026 - 31/12/2026', $isi);
        $this->assertStringContainsString('Jenis;Tanggal;Nomor;Keterangan;Nominal', $isi);
        $this->assertStringContainsString('Pemasukan;01/12/2026 09:00;INV-1;;100000', $isi);
        $this->assertStringContainsString('Pemasukan;03/12/2026 14:00;INV-2;;250000', $isi);
        $this->assertStringContainsString('Pengeluaran;03/12/2026;PO-1;CV Kain Nusantara;30000', $isi);
        $this->assertStringContainsString('Total Pemasukan;;;;350000', $isi);
        $this->assertStringContainsString('Total Pengeluaran;;;;30000', $isi);
        $this->assertStringContainsString('Laba Kotor;;;;320000', $isi);
        $this->assertStringNotContainsString('INV-3', $isi);
    }

    public function test_ekspor_pdf_mengunduh_berkas_pdf(): void
    {
        $this->bayar('INV-1', 100000, '2026-12-01 09:00:00');

        $res = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan/ekspor?format=pdf&dari=2026-12-01&sampai=2026-12-31')
            ->assertOk();

        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringContainsString(
            'attachment; filename=laporan-keuangan-2026-12-01_sd_2026-12-31.pdf',
            $res->headers->get('content-disposition'),
        );
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_ekspor_tanpa_parameter_memakai_bulan_berjalan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        $res = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan/ekspor?format=csv')
            ->assertOk();

        $this->assertStringContainsString(
            'filename=laporan-keuangan-2026-12-01_sd_2026-12-15.csv',
            $res->headers->get('content-disposition'),
        );
        $this->assertStringContainsString('Periode;01/12/2026 - 15/12/2026', $res->getContent());
    }

    public function test_ekspor_tanpa_data_tetap_terunduh_dengan_nol(): void
    {
        $res = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan/ekspor?format=csv&dari=2026-12-01&sampai=2026-12-31')
            ->assertOk();

        $isi = $res->getContent();

        $this->assertStringContainsString('Total Pemasukan;;;;0', $isi);
        $this->assertStringContainsString('Total Pengeluaran;;;;0', $isi);
        $this->assertStringContainsString('Laba Kotor;;;;0', $isi);
    }

    public function test_format_ekspor_divalidasi(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan/ekspor?dari=2026-12-01&sampai=2026-12-31')
            ->assertStatus(422)
            ->assertJsonValidationErrors('format');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan/ekspor?format=xlsx')
            ->assertStatus(422)
            ->assertJsonValidationErrors('format');
    }

    public function test_rentang_tanggal_ekspor_divalidasi(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan/ekspor?format=pdf&dari=bukan-tanggal')
            ->assertStatus(422)
            ->assertJsonValidationErrors('dari');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan/ekspor?format=pdf&dari=2026-12-31&sampai=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sampai');
    }

    public function test_ekspor_laporan_hanya_admin_scm(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->getJson('/admin/laporan-keuangan/ekspor?format=pdf')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/laporan-keuangan/ekspor?format=pdf')
            ->assertForbidden();
    }
}
