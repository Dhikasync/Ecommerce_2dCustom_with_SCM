<?php

namespace App\Services\Scm;

use App\Models\GoodsReceipt;
use App\Models\Payment;
use Illuminate\Support\Carbon;

/**
 * FR-SCM-05 #1-#3 (UC-53): rekap keuangan dihitung saat diminta, bukan tabel.
 * Dipakai halaman Laporan Keuangan dan ringkasan keuangan Dashboard Admin SCM
 * supaya angka keduanya selalu sama.
 */
class RekapKeuangan
{
    /** @return array<string, mixed> */
    public function rekap(Carbon $dari, Carbon $sampai): array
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
}
