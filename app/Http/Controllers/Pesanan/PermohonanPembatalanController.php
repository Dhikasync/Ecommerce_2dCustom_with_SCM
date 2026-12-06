<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\CancellationRequest;
use App\Services\Pesanan\KeputusanPembatalan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FR-ORDR-06 #1-#4, UC-42: Admin Ecommerce meninjau permohonan pembatalan,
 * menyetujui dengan pilihan perlakuan stok, atau menolak dengan alasan.
 */
class PermohonanPembatalanController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Permohonan pembatalan tidak ditemukan';

    private const PESAN_ALASAN_WAJIB = 'Alasan penolakan wajib diisi';

    public function __construct(private readonly KeputusanPembatalan $keputusan) {}

    /** AC #1: hanya yang masih menunggu, diurutkan dari yang terlama. */
    public function index(): JsonResponse
    {
        $data = CancellationRequest::query()
            ->where('status', 'menunggu_persetujuan')
            ->with(['order:id,nomor_pesanan,status', 'user:id,name'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (CancellationRequest $permohonan): array => [
                'id' => $permohonan->id,
                'nomor_pesanan' => $permohonan->order?->nomor_pesanan,
                'user' => $permohonan->user === null ? null : [
                    'id' => $permohonan->user->id,
                    'name' => $permohonan->user->name,
                ],
                'alasan' => $permohonan->alasan,
                'tahap_pesanan' => $permohonan->order?->status,
                'diajukan_pada' => $permohonan->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $data]);
    }

    /** AC #2: Setujui + pilihan stok dikembalikan atau tidak. */
    public function setujui(Request $request, int $id): JsonResponse
    {
        $permohonan = CancellationRequest::find($id);

        if ($permohonan === null) {
            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        $data = $request->validate([
            'stok_dikembalikan' => ['required', 'boolean'],
        ], [
            'stok_dikembalikan.required' => 'Perlakuan stok wajib dipilih',
            'stok_dikembalikan.boolean' => 'Perlakuan stok wajib dipilih',
        ]);

        $hasil = $this->keputusan->setujui(
            $permohonan,
            $request->user(),
            (bool) $data['stok_dikembalikan'],
        );

        if (! $hasil['berhasil']) {
            return response()->json(
                ['message' => $hasil['pesan']],
                $hasil['galat_gateway'] ? 502 : 422,
            );
        }

        $segar = $hasil['permohonan'];

        return response()->json([
            'message' => 'Permohonan pembatalan disetujui',
            'data' => [
                'id' => $segar->id,
                'status' => $segar->status,
                'nomor_pesanan' => $hasil['pesanan']->nomor_pesanan,
                'status_pesanan' => $hasil['pesanan']->status,
                'stok_dikembalikan' => $segar->stok_dikembalikan,
                'diputuskan_pada' => $segar->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /** AC #3/#4: Tolak dengan alasan wajib. */
    public function tolak(Request $request, int $id): JsonResponse
    {
        $permohonan = CancellationRequest::find($id);

        if ($permohonan === null) {
            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ], [
            'alasan_penolakan.required' => self::PESAN_ALASAN_WAJIB,
        ]);

        $alasan = trim($data['alasan_penolakan']);

        if ($alasan === '') {
            return response()->json([
                'message' => self::PESAN_ALASAN_WAJIB,
                'errors' => ['alasan_penolakan' => [self::PESAN_ALASAN_WAJIB]],
            ], 422);
        }

        $hasil = $this->keputusan->tolak($permohonan, $request->user(), $alasan);

        if (! $hasil['berhasil']) {
            return response()->json(['message' => $hasil['pesan']], 422);
        }

        $segar = $hasil['permohonan'];

        return response()->json([
            'message' => 'Permohonan pembatalan ditolak',
            'data' => [
                'id' => $segar->id,
                'status' => $segar->status,
                'nomor_pesanan' => $hasil['pesanan']->nomor_pesanan,
                'status_pesanan' => $hasil['pesanan']->status,
                'alasan_penolakan' => $segar->alasan_penolakan,
                'diputuskan_pada' => $segar->updated_at?->toIso8601String(),
            ],
        ]);
    }
}
