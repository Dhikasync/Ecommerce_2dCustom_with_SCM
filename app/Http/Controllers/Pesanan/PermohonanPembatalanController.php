<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\CancellationRequest;
use App\Services\Pesanan\KeputusanPembatalan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * FR-ORDR-06 #1-#4, UC-42: Admin Ecommerce meninjau permohonan pembatalan,
 * menyetujui dengan pilihan perlakuan stok, atau menolak dengan alasan.
 *
 * Permintaan JSON mempertahankan kontrak lama; browser mendapat halaman daftar
 * terpisah dengan modal CMP-09 lalu diarahkan kembali dengan toast.
 */
class PermohonanPembatalanController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Permohonan pembatalan tidak ditemukan';

    private const PESAN_STOK_WAJIB = 'Perlakuan stok wajib dipilih';

    private const PESAN_ALASAN_WAJIB = 'Alasan penolakan wajib diisi';

    public function __construct(private readonly KeputusanPembatalan $keputusan) {}

    /** AC #1: hanya yang masih menunggu, diurutkan dari yang terlama. */
    public function index(Request $request): JsonResponse|View
    {
        $daftar = CancellationRequest::query()
            ->where('status', 'menunggu_persetujuan')
            ->with(['order:id,nomor_pesanan,status', 'user:id,name'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($request->expectsJson()) {
            $data = $daftar->map(fn (CancellationRequest $permohonan): array => [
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

        $permohonan = $daftar->map(function (CancellationRequest $item): array {
            $diajukanPada = $item->created_at === null
                ? '-'
                : $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB';

            return [
                'id' => $item->id,
                'nomor_pesanan' => $item->order?->nomor_pesanan,
                'nama_user' => $item->user?->name ?? '-',
                'alasan' => $item->alasan,
                'status_pesanan' => $item->order?->status,
                'diajukan_pada' => $diajukanPada,
            ];
        });

        return view('admin.permohonan-pembatalan.index', [
            'daftar' => $permohonan,
        ]);
    }

    /** AC #2: Setujui + pilihan stok dikembalikan atau tidak. */
    public function setujui(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $permohonan = CancellationRequest::find($id);

        if ($permohonan === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
            }

            abort(404, self::PESAN_TIDAK_DITEMUKAN);
        }

        $validator = Validator::make($request->all(), [
            'stok_dikembalikan' => ['required', 'boolean'],
        ], [
            'stok_dikembalikan.required' => self::PESAN_STOK_WAJIB,
            'stok_dikembalikan.boolean' => self::PESAN_STOK_WAJIB,
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first('stok_dikembalikan') ?: self::PESAN_STOK_WAJIB,
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            return redirect()
                ->route('admin.permohonan-pembatalan.index')
                ->withErrors($validator)
                ->withInput($request->except('_token'));
        }

        $data = $validator->validated();

        $hasil = $this->keputusan->setujui(
            $permohonan,
            $request->user(),
            (bool) $data['stok_dikembalikan'],
        );

        if (! $hasil['berhasil']) {
            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => $hasil['pesan']],
                    $hasil['galat_gateway'] ? 502 : 422,
                );
            }

            return redirect()
                ->route('admin.permohonan-pembatalan.index')
                ->with('error', (string) $hasil['pesan']);
        }

        $segar = $hasil['permohonan'];

        if ($request->expectsJson()) {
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

        return redirect()
            ->route('admin.permohonan-pembatalan.index')
            ->with('success', 'Permohonan pembatalan disetujui');
    }

    /** AC #3/#4: Tolak dengan alasan wajib. */
    public function tolak(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $permohonan = CancellationRequest::find($id);

        if ($permohonan === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
            }

            abort(404, self::PESAN_TIDAK_DITEMUKAN);
        }

        $validator = Validator::make($request->all(), [
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ], [
            'alasan_penolakan.required' => self::PESAN_ALASAN_WAJIB,
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first('alasan_penolakan') ?: self::PESAN_ALASAN_WAJIB,
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            return redirect()
                ->route('admin.permohonan-pembatalan.index')
                ->withErrors($validator)
                ->withInput($request->except('_token'));
        }

        $alasan = trim($validator->validated()['alasan_penolakan']);

        if ($alasan === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => self::PESAN_ALASAN_WAJIB,
                    'errors' => ['alasan_penolakan' => [self::PESAN_ALASAN_WAJIB]],
                ], 422);
            }

            return redirect()
                ->route('admin.permohonan-pembatalan.index')
                ->withErrors(['alasan_penolakan' => self::PESAN_ALASAN_WAJIB])
                ->withInput($request->except('_token'));
        }

        $hasil = $this->keputusan->tolak($permohonan, $request->user(), $alasan);

        if (! $hasil['berhasil']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $hasil['pesan']], 422);
            }

            return redirect()
                ->route('admin.permohonan-pembatalan.index')
                ->with('error', (string) $hasil['pesan']);
        }

        $segar = $hasil['permohonan'];

        if ($request->expectsJson()) {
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

        return redirect()
            ->route('admin.permohonan-pembatalan.index')
            ->with('success', 'Permohonan pembatalan ditolak');
    }
}
