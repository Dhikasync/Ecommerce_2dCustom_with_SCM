<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CancellationRequest;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use App\Support\PeriodePenjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * S-ADM-E-01, FR-DASH-01 (UC-54): ringkasan kerja Admin Ecommerce.
 * Halaman ini hanya untuk Admin Ecommerce; role lain ditolak middleware.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $periode = PeriodePenjualan::dariRequest($request);
        [$dari, $sampai] = [$periode['dari'], $periode['sampai']];

        $desainMenunggu = Design::query()
            ->where('status', 'menunggu_validasi')
            ->get(['id', 'status', 'diajukan_pada']);

        $ringkasanTugas = [
            'validasi_menunggu' => $desainMenunggu->count(),
            'validasi_terlambat' => $desainMenunggu
                ->filter(fn (Design $desain): bool => $desain->terlambatDivalidasi())
                ->count(),
            'permohonan_pembatalan' => CancellationRequest::query()
                ->where('status', 'menunggu_persetujuan')
                ->count(),
            'siap_kirim' => Order::query()
                ->where('status', 'siap_kirim')
                ->count(),
        ];

        $jumlahPerStatus = Order::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $ringkasanPesanan = collect(Order::STATUS)
            ->mapWithKeys(fn (string $status): array => [
                $status => (int) ($jumlahPerStatus[$status] ?? 0),
            ])
            ->all();

        $pesananLewatSla = Order::query()
            ->whereIn('status', ['diproses', 'sedang_dicetak', 'siap_kirim'])
            ->whereHas('orderItems', fn ($query) => $query->whereNotNull('design_id'))
            ->with(['orderItems', 'latestPayment'])
            ->get()
            ->filter(fn (Order $pesanan): bool => $pesanan->melewatiSla())
            ->count();

        // FR-DASH-01 #3: penjualan = pembayaran berstatus Lunas yang masuk pada
        // periode terpilih. Pembayaran yang sudah dikembalikan tidak dihitung.
        $totalPenjualan = (int) Payment::query()
            ->where('status', 'lunas')
            ->whereBetween('dibayar_pada', [$dari, $sampai])
            ->sum('jumlah');

        $jumlahPesananLunas = Payment::query()
            ->where('status', 'lunas')
            ->whereBetween('dibayar_pada', [$dari, $sampai])
            ->distinct()
            ->count('order_id');

        // Produk terlaris = total quantity terjual pada pembayaran Lunas di
        // periode ini; aturan quantity sama dengan KatalogEtalase::TERLARIS_SQL.
        $terlaris = DB::table('order_items as oi')
            ->join('payments as p', function ($join): void {
                $join->on('p.order_id', '=', 'oi.order_id')
                    ->where('p.status', '=', 'lunas');
            })
            ->join('variants as v', 'v.id', '=', 'oi.variant_id')
            ->join('products as pr', 'pr.id', '=', 'v.product_id')
            ->whereBetween('p.dibayar_pada', [$dari, $sampai])
            ->groupBy('pr.id', 'pr.nama')
            ->orderByRaw('sum(oi.quantity) desc')
            ->orderBy('pr.nama')
            ->selectRaw('pr.id, pr.nama, sum(oi.quantity) as jumlah')
            ->first();

        $ringkasanPenjualan = [
            'total_penjualan' => $totalPenjualan,
            'jumlah_pesanan_lunas' => $jumlahPesananLunas,
            'produk_terlaris' => $terlaris === null ? null : [
                'id' => (int) $terlaris->id,
                'nama' => (string) $terlaris->nama,
                'jumlah' => (int) $terlaris->jumlah,
            ],
        ];

        // FR-DASH-01 #5: dashboard kosong tetap menampilkan semua kartu bernilai
        // 0 + tautan, ditambah satu pesan "Belum ada aktivitas" di tingkat halaman.
        $dashboardKosong = array_sum($ringkasanTugas) === 0
            && array_sum($ringkasanPesanan) === 0
            && $totalPenjualan === 0
            && $jumlahPesananLunas === 0;

        return view('admin.dashboard.index', compact(
            'ringkasanTugas',
            'ringkasanPesanan',
            'pesananLewatSla',
            'periode',
            'ringkasanPenjualan',
            'dashboardKosong',
        ));
    }
}
