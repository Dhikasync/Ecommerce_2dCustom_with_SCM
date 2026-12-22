<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * FR-PAYM-04 #1/#3, UC-33: User melihat riwayat transaksi pembayarannya dan
 * mengunduh bukti bayar untuk transaksi Lunas.
 */
class RiwayatPembayaranController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Pembayaran tidak ditemukan';

    /** AC #1: daftar transaksi milik User, terbaru dulu. */
    public function index(Request $request): JsonResponse|View|Response
    {
        $daftar = Payment::query()
            ->with('order:id,nomor_pesanan')
            // NFR-SEC-03: hanya pembayaran dari pesanan milik User ini.
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Payment $bayar): array => $this->baris($bayar))
            ->all();

        if ($request->expectsJson()) {
            return response()->json(['data' => $daftar]);
        }

        return response()->view('storefront.profil.riwayat-pembayaran', [
            'pembayaran' => $daftar,
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * AC #3: bukti bayar berupa PDF untuk transaksi Lunas. Transaksi yang belum
     * lunas belum punya bukti, jadi dijawab 422, bukan berkas kosong.
     */
    public function bukti(Request $request, int $id): Response|JsonResponse
    {
        $pembayaran = Payment::query()
            ->whereKey($id)
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['order.orderItems'])
            ->first();

        if ($pembayaran === null) {
            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        if ($pembayaran->status !== 'lunas') {
            return response()->json([
                'message' => 'Bukti bayar hanya tersedia untuk pembayaran Lunas',
            ], 422);
        }

        $pdf = Pdf::loadView('pembayaran.bukti-pdf', [
            'pembayaran' => $pembayaran,
            'pesanan' => $pembayaran->order,
        ])->setPaper('a4');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename=bukti-bayar-'.$pembayaran->order->nomor_pesanan.'.pdf',
        ]);
    }

    /** @return array<string, mixed> */
    private function baris(Payment $bayar): array
    {
        return [
            'id' => $bayar->id,
            'nomor_pesanan' => $bayar->order?->nomor_pesanan,
            // Lampiran A: tanggal transaksi = waktu uang diterima bila sudah
            // lunas; percobaan yang belum selesai memakai waktu pembuatannya.
            'tanggal' => ($bayar->dibayar_pada ?? $bayar->created_at)?->toIso8601String(),
            'metode' => $bayar->metode,
            'nominal' => $bayar->jumlah,
            'status' => $bayar->status,
            // srs.md:694: status refund ditampilkan bila ada.
            'refund' => $bayar->dikembalikan_pada === null ? null : [
                'dikembalikan_pada' => $bayar->dikembalikan_pada->toIso8601String(),
                'jumlah_dikembalikan' => $bayar->jumlah_dikembalikan,
            ],
            'bisa_unduh_bukti' => $bayar->status === 'lunas',
        ];
    }
}
