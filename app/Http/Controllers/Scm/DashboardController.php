<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Services\Scm\KabarStok;
use App\Services\Scm\RekapKeuangan;
use App\Support\LabelStatus;
use App\Support\PeriodePenjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * S-ADM-S-01, FR-DASH-02 (UC-55): ringkasan kondisi stok, Purchase Order,
 * dan keuangan untuk Admin SCM. Halaman ini hanya untuk Admin SCM; role lain
 * ditolak middleware.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly KabarStok $kabarStok,
        private readonly RekapKeuangan $rekapKeuangan,
    ) {}

    public function index(Request $request): View
    {
        // FR-DASH-02 #4: Admin memilih periode; pilihan dan validasinya sama
        // dengan periode Dashboard Admin Ecommerce (FR-DASH-01 #3).
        $periode = PeriodePenjualan::dariRequest($request);
        $rekapKeuangan = $this->rekapKeuangan->rekap($periode['dari'], $periode['sampai']);
        $ringkasanKeuangan = [
            'pemasukan' => $rekapKeuangan['total_pemasukan'],
            'pengeluaran' => $rekapKeuangan['total_pengeluaran'],
            'laba_kotor' => $rekapKeuangan['laba_kotor'],
        ];

        $daftar = Variant::query()
            ->with('product:id,nama')
            ->orderBy('sku')
            ->get()
            ->map(fn (Variant $varian): array => [
                'id' => $varian->id,
                'sku' => $varian->sku,
                'nama_produk' => $varian->product?->nama,
                'ukuran' => $varian->ukuran,
                'warna' => $varian->warna,
                'ketebalan' => $varian->ketebalan,
                'stok_fisik' => $varian->stok_fisik,
                'stok_direservasi' => $varian->stok_direservasi,
                'stok_tersedia' => $varian->stok_tersedia,
                'stok_minimum' => $varian->stok_minimum,
                'status' => $this->kabarStok->status($varian->stok_tersedia, $varian->stok_minimum),
            ]);

        // FR-DASH-02 #1: jumlah varian per status memakai aturan KabarStok yang
        // sama dengan halaman Stok Gudang.
        $ringkasanStok = [
            KabarStok::AMAN => 0,
            KabarStok::MENIPIS => 0,
            KabarStok::HABIS => 0,
        ];

        foreach ($daftar as $item) {
            $ringkasanStok[$item['status']]++;
        }

        // Daftar teratas: Habis lebih mendesak daripada Menipis, lalu stok
        // tersedia paling sedikit, lalu SKU agar urutan stabil.
        $peringkat = [
            KabarStok::HABIS => 0,
            KabarStok::MENIPIS => 1,
        ];

        $varianKritis = $daftar
            ->filter(fn (array $item): bool => $item['status'] !== KabarStok::AMAN)
            ->sort(fn (array $a, array $b): int => [
                $peringkat[$a['status']],
                $a['stok_tersedia'],
                $a['sku'],
            ] <=> [
                $peringkat[$b['status']],
                $b['stok_tersedia'],
                $b['sku'],
            ])
            ->values()
            ->all();

        // FR-DASH-02 #3: jumlah PO per status (Lampiran status PO) dan PO
        // aktif yang estimasi tanggal datangnya sudah lewat hari ini (WIB).
        $ringkasanPo = array_fill_keys(array_keys(LabelStatus::PO), 0);
        $hariIni = Carbon::today('Asia/Jakarta')->toDateString();
        $poLewatEstimasi = 0;

        foreach (PurchaseOrder::query()->get(['status', 'estimasi_tanggal_kirim']) as $po) {
            if (array_key_exists($po->status, $ringkasanPo)) {
                $ringkasanPo[$po->status]++;
            }

            if ($po->status === 'diproses_distributor'
                && $po->estimasi_tanggal_kirim !== null
                && $po->estimasi_tanggal_kirim->toDateString() < $hariIni) {
                $poLewatEstimasi++;
            }
        }

        return view('scm.dashboard.index', [
            'ringkasanStok' => $ringkasanStok,
            'varianKritis' => $varianKritis,
            'menungguStokAwal' => $daftar->where('stok_fisik', 0)->values()->all(),
            'ringkasanPo' => $ringkasanPo,
            'poLewatEstimasi' => $poLewatEstimasi,
            'periode' => $periode,
            'ringkasanKeuangan' => $ringkasanKeuangan,
        ]);
    }
}
