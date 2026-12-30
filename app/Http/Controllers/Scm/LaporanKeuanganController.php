<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Payment;
use App\Models\Produk\Variant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * FR-SCM-05 #1-#3 (UC-53): laporan keuangan dihitung saat diminta, bukan tabel.
 * Pemasukan dari pembayaran `lunas`; pengeluaran dari PO `selesai` memakai
 * jumlah aktual yang diterima, bukan jumlah yang dipesan.
 */
class LaporanKeuanganController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        [$dari, $sampai, $galat] = $this->periode($request);

        if ($galat !== null) {
            return $galat;
        }

        $rekap = $this->rekap($dari, $sampai);

        if (! $request->expectsJson()) {
            return view('scm.laporan.index', [
                'rekap' => $rekap,
                // FR-SCM-05 #4 (UC-53): kartu Nilai Persediaan memakai perhitungan
                // yang sama dengan laporan stok (Stok Fisik x harga beli terakhir).
                'nilaiPersediaan' => $this->laporanStok()['total_nilai'],
            ]);
        }

        return response()->json(['data' => $rekap]);
    }

    /**
     * FR-SCM-05 #5 (UC-53): laporan periode yang sudah tampil diunduh sebagai
     * PDF atau CSV, memakai perhitungan yang sama dengan halaman laporan.
     */
    public function ekspor(Request $request): Response|JsonResponse
    {
        $request->validate(['format' => ['required', 'string', 'in:pdf,csv']]);

        [$dari, $sampai, $galat] = $this->periode($request);

        if ($galat !== null) {
            return $galat;
        }

        $rekap = $this->rekap($dari, $sampai);
        $nama = 'laporan-keuangan-'.$dari->toDateString().'_sd_'.$sampai->toDateString();

        if ($request->string('format')->toString() === 'csv') {
            return response("\xEF\xBB\xBF".$this->csv($rekap, $dari, $sampai), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename='.$nama.'.csv',
            ]);
        }

        $pdf = Pdf::loadView('laporan.keuangan-pdf', [
            'rekap' => $rekap,
            'judul' => $nama,
            // FR-SCM-05 #4: laporan yang diunduh memuat nilai persediaan yang sama
            // dengan kartu ringkasan di halaman.
            'nilaiPersediaan' => $this->laporanStok()['total_nilai'],
        ])->setPaper('a4');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename='.$nama.'.pdf',
        ]);
    }

    /** Periode laporan: parameter opsional, default bulan berjalan (WIB). */
    private function periode(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'dari.date' => 'Tanggal awal harus berupa tanggal yang valid',
            'sampai.date' => 'Tanggal akhir harus berupa tanggal yang valid',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal',
        ]);

        // Default: bulan berjalan, supaya halaman langsung menampilkan periode
        // yang paling sering dibutuhkan tanpa parameter tambahan.
        $dari = isset($data['dari'])
            ? Carbon::parse($data['dari'])->startOfDay()
            : now()->startOfMonth()->startOfDay();
        $sampai = isset($data['sampai'])
            ? Carbon::parse($data['sampai'])->endOfDay()
            : now()->endOfDay();

        if ($dari->gt($sampai)) {
            $pesan = 'Tanggal akhir tidak boleh sebelum tanggal awal';

            // JSON lama tetap 422; browser dikembalikan ke formulir dengan pesan field.
            if ($request->expectsJson()) {
                return [$dari, $sampai, response()->json([
                    'message' => 'Rentang tanggal tidak valid',
                    'errors' => ['sampai' => [$pesan]],
                ], 422)];
            }

            throw ValidationException::withMessages(['sampai' => $pesan]);
        }

        return [$dari, $sampai, null];
    }

    /** Satu perhitungan untuk halaman dan unduhan, supaya angkanya tidak berbeda. */
    private function rekap(Carbon $dari, Carbon $sampai): array
    {
        $pemasukan = Payment::query()
            ->with('order:id,nomor_pesanan')
            // FR-SCM-05 #6: pembayaran yang sudah direfund tetap dihitung sebagai
            // pemasukan pada periode uangnya masuk; koreksinya dicatat terpisah
            // di periode refund, bukan menghapus histori.
            ->whereIn('status', ['lunas', 'dikembalikan'])
            ->whereBetween('dibayar_pada', [$dari, $sampai])
            ->orderBy('dibayar_pada')
            ->orderBy('id')
            ->get()
            ->map(fn (Payment $bayar): array => [
                'tanggal' => $bayar->dibayar_pada?->toIso8601String(),
                'nomor_pesanan' => $bayar->order?->nomor_pesanan,
                'nominal' => $bayar->jumlah,
            ])
            ->all();

        $koreksi = Payment::query()
            ->with('order:id,nomor_pesanan')
            ->where('status', 'dikembalikan')
            ->whereNotNull('dikembalikan_pada')
            ->whereBetween('dikembalikan_pada', [$dari, $sampai])
            ->orderBy('dikembalikan_pada')
            ->orderBy('id')
            ->get()
            ->map(fn (Payment $bayar): array => [
                'tanggal' => $bayar->dikembalikan_pada?->toIso8601String(),
                'nomor_pesanan' => $bayar->order?->nomor_pesanan,
                // FR-PAYM-04 #2 + FR-SCM-05 #6: koreksi negatif sebesar uang
                // yang benar-benar dikembalikan.
                'nominal' => -((int) $bayar->jumlah_dikembalikan),
            ])
            ->all();

        $pengeluaran = GoodsReceipt::query()
            ->join('purchase_order_items as item', 'item.id', '=', 'goods_receipts.purchase_order_item_id')
            ->join('purchase_orders as po', 'po.id', '=', 'item.purchase_order_id')
            ->join('distributors as distributor', 'distributor.id', '=', 'po.distributor_id')
            ->where('po.status', 'selesai')
            ->whereBetween('goods_receipts.tanggal_terima', [$dari->toDateString(), $sampai->toDateString()])
            ->groupBy('po.id', 'po.nomor_po', 'distributor.nama_toko')
            ->orderByRaw('max(goods_receipts.tanggal_terima)')
            ->selectRaw('po.nomor_po, distributor.nama_toko as distributor, max(goods_receipts.tanggal_terima) as tanggal, sum(goods_receipts.jumlah_diterima * item.harga_beli) as nominal')
            ->get()
            ->map(fn ($baris): array => [
                'tanggal' => $baris->tanggal,
                'nomor_po' => $baris->nomor_po,
                'distributor' => $baris->distributor,
                'nominal' => (int) $baris->nominal,
            ])
            ->all();

        $totalPemasukan = array_sum(array_column($pemasukan, 'nominal'));
        $totalKoreksi = array_sum(array_column($koreksi, 'nominal'));
        $totalPengeluaran = array_sum(array_column($pengeluaran, 'nominal'));

        return [
            'periode' => [
                'dari' => $dari->toDateString(),
                'sampai' => $sampai->toDateString(),
            ],
            'pemasukan' => $pemasukan,
            'total_pemasukan' => $totalPemasukan,
            'koreksi' => $koreksi,
            'total_koreksi' => $totalKoreksi,
            'pengeluaran' => $pengeluaran,
            'total_pengeluaran' => $totalPengeluaran,
            // Laba kotor = pemasukan + koreksi (negatif) - pengeluaran.
            'laba_kotor' => $totalPemasukan + $totalKoreksi - $totalPengeluaran,
        ];
    }

    /** CSV memakai pemisah `;` agar langsung terbaca Excel setelan Indonesia. */
    private function csv(array $rekap, Carbon $dari, Carbon $sampai): string
    {
        $baris = [
            'Periode;'.$dari->format('d/m/Y').' - '.$sampai->format('d/m/Y'),
            'Jenis;Tanggal;Nomor;Keterangan;Nominal',
        ];

        foreach ($rekap['pemasukan'] as $masuk) {
            $baris[] = implode(';', [
                'Pemasukan',
                Carbon::parse($masuk['tanggal'])->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                $masuk['nomor_pesanan'],
                '',
                $masuk['nominal'],
            ]);
        }

        foreach ($rekap['pengeluaran'] as $keluar) {
            $baris[] = implode(';', [
                'Pengeluaran',
                Carbon::parse($keluar['tanggal'])->format('d/m/Y'),
                $keluar['nomor_po'],
                $keluar['distributor'],
                $keluar['nominal'],
            ]);
        }

        foreach ($rekap['koreksi'] as $koreksi) {
            $baris[] = implode(';', [
                'Koreksi',
                Carbon::parse($koreksi['tanggal'])->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                $koreksi['nomor_pesanan'],
                'Refund',
                $koreksi['nominal'],
            ]);
        }

        $baris[] = 'Total Pemasukan;;;;'.$rekap['total_pemasukan'];
        $baris[] = 'Total Koreksi;;;;'.$rekap['total_koreksi'];
        $baris[] = 'Total Pengeluaran;;;;'.$rekap['total_pengeluaran'];
        $baris[] = 'Laba Kotor;;;;'.$rekap['laba_kotor'];

        return implode("\r\n", $baris)."\r\n";
    }

    /**
     * FR-SCM-05 #4 (UC-53): estimasi nilai persediaan = Stok Fisik x harga beli
     * terakhir dari PO `selesai`. Varian tanpa riwayat beli tetap tampil, nilai 0.
     */
    public function stok(): JsonResponse
    {
        return response()->json(['data' => $this->laporanStok()]);
    }

    /** Satu perhitungan nilai persediaan untuk JSON laporan stok dan kartu halaman laporan. */
    private function laporanStok(): array
    {
        // `distinct on` memilih penerimaan terbaru per varian; PostgreSQL adalah
        // satu-satunya basis data proyek (srs.md:1032), jadi tidak perlu portabel.
        $harga = GoodsReceipt::query()
            ->join('purchase_order_items as item', 'item.id', '=', 'goods_receipts.purchase_order_item_id')
            ->join('purchase_orders as po', 'po.id', '=', 'item.purchase_order_id')
            ->where('po.status', 'selesai')
            ->whereNotNull('item.variant_id')
            ->orderBy('item.variant_id')
            ->orderByDesc('goods_receipts.tanggal_terima')
            ->orderByDesc('goods_receipts.id')
            ->selectRaw('distinct on (item.variant_id) item.variant_id, item.harga_beli')
            ->get()
            ->mapWithKeys(fn ($baris): array => [(int) $baris->variant_id => (int) $baris->harga_beli]);

        $items = Variant::query()
            ->with('product:id,nama')
            ->orderBy('sku')
            ->get()
            ->map(function (Variant $satu) use ($harga): array {
                $hargaBeli = $harga->get($satu->id);

                return [
                    'variant_id' => $satu->id,
                    'sku' => $satu->sku,
                    'nama_produk' => $satu->product?->nama,
                    'stok_fisik' => $satu->stok_fisik,
                    'stok_direservasi' => $satu->stok_direservasi,
                    'harga_beli_terakhir' => $hargaBeli,
                    'nilai' => $hargaBeli === null ? 0 : $satu->stok_fisik * $hargaBeli,
                ];
            });

        return [
            'total_nilai' => $items->sum('nilai'),
            'items' => $items->all(),
        ];
    }
}
