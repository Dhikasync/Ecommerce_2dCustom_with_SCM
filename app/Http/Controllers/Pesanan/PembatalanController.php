<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Pesanan\PembatalanPesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FR-ORDR-02 #1-#4, UC-32: batalkan pesanan sebelum Lunas, atau ajukan
 * permohonan untuk pesanan yang sudah Lunas. Pembatasan "milik sendiri"
 * adalah NFR-SEC-03.
 */
class PembatalanController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Pesanan tidak ditemukan';

    public function __construct(private readonly PembatalanPesanan $pembatalan) {}

    /** AC #1/#3: pembatalan mandiri selama pembayaran belum Lunas. */
    public function batalkan(Request $request, string $nomor): JsonResponse
    {
        $pesanan = $this->milikUser($request, $nomor);

        if ($pesanan === null) {
            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi',
        ]);

        $alasan = trim($data['alasan']);

        if ($alasan === '') {
            return $this->alasanKosong('Alasan pembatalan wajib diisi');
        }

        $hasil = $this->pembatalan->batalkan($pesanan, $request->user(), $alasan);

        if (! $hasil['berhasil']) {
            return response()->json(['message' => $hasil['pesan']], 422);
        }

        $segar = $hasil['pesanan'];

        return response()->json([
            'message' => 'Pesanan dibatalkan',
            'data' => [
                'nomor_pesanan' => $segar->nomor_pesanan,
                'status' => $segar->status,
                'alasan_pembatalan' => $segar->alasan_pembatalan,
            ],
        ]);
    }

    /** AC #2: tombol "Ajukan Pembatalan" untuk pesanan yang sudah Lunas. */
    public function ajukan(Request $request, string $nomor): JsonResponse
    {
        $pesanan = $this->milikUser($request, $nomor);

        if ($pesanan === null) {
            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi',
        ]);

        $alasan = trim($data['alasan']);

        if ($alasan === '') {
            return $this->alasanKosong('Alasan pembatalan wajib diisi');
        }

        $hasil = $this->pembatalan->ajukan($pesanan, $request->user(), $alasan);

        if (! $hasil['berhasil']) {
            return response()->json(['message' => $hasil['pesan']], 422);
        }

        $permohonan = $hasil['permohonan'];

        return response()->json([
            'message' => 'Permohonan pembatalan diajukan',
            'data' => [
                'id' => $permohonan->id,
                'status' => $permohonan->status,
                'alasan' => $permohonan->alasan,
                'diajukan_pada' => $permohonan->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    private function milikUser(Request $request, string $nomor): ?Order
    {
        return Order::query()
            ->where('nomor_pesanan', $nomor)
            // NFR-SEC-03: nomor pesanan User lain dijawab seperti nomor asing.
            ->where('user_id', $request->user()->id)
            ->first();
    }

    private function alasanKosong(string $pesan): JsonResponse
    {
        return response()->json([
            'message' => $pesan,
            'errors' => ['alasan' => [$pesan]],
        ], 422);
    }
}
