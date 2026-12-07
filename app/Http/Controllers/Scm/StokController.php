<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use App\Services\Audit\JejakAudit;
use App\Services\Scm\KabarStok;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** FR-SCM-01 #1 (UC-44): daftar stok; #4: opname; #5: kartu stok; #6: stok awal. FR-SCM-02 #1 (UC-47): batas minimum. */
class StokController extends Controller
{
    public function __construct(
        private readonly KabarStok $kabarStok,
        private readonly JejakAudit $jejakAudit,
    ) {}

    public function daftar(): JsonResponse
    {
        $varian = Variant::query()
            ->with('product:id,nama')
            ->orderBy('sku')
            ->get();

        return response()->json(['data' => $varian->map(fn (Variant $satu): array => [
            'id' => $satu->id,
            'sku' => $satu->sku,
            'nama_produk' => $satu->product?->nama,
            'stok_fisik' => $satu->stok_fisik,
            'stok_direservasi' => $satu->stok_direservasi,
            'stok_tersedia' => $satu->stok_tersedia,
            'stok_minimum' => $satu->stok_minimum,
            'status' => $this->kabarStok->status($satu->stok_tersedia, $satu->stok_minimum),
        ])->all()]);
    }

    /** FR-SCM-02 #1 (UC-47): simpan reorder point; status daftar ikut berubah. */
    public function minimum(Request $request, int $id): JsonResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return response()->json(['message' => 'Varian tidak ditemukan'], 404);
        }

        $data = $request->validate([
            'stok_minimum' => ['required', 'integer', 'min:0'],
        ]);

        $statusSebelum = $this->kabarStok->status($varian->stok_tersedia, $varian->stok_minimum);
        $varian->update(['stok_minimum' => $data['stok_minimum']]);

        // Batas minimum yang naik di atas stok juga membuat status menjadi menipis.
        $this->kabarStok->periksa($varian, $statusSebelum);

        return response()->json(['data' => [
            'id' => $varian->id,
            'sku' => $varian->sku,
            'stok_fisik' => $varian->stok_fisik,
            'stok_direservasi' => $varian->stok_direservasi,
            'stok_tersedia' => $varian->stok_tersedia,
            'stok_minimum' => $varian->stok_minimum,
            'status' => $this->kabarStok->status($varian->stok_tersedia, $varian->stok_minimum),
        ]]);
    }

    /** FR-SCM-01 #4 (UC-46): angka fisik menjadi kebenaran; selisih dicatat untuk audit. */
    public function opname(Request $request, int $id): JsonResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return response()->json(['message' => 'Varian tidak ditemukan'], 404);
        }

        $data = $request->validate([
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $hasil = DB::transaction(function () use ($varian, $data, $request) {
            $segar = Variant::whereKey($varian->id)->lockForUpdate()->first();

            if ($segar === null) {
                return null;
            }

            $selisih = $data['stok_fisik'] - $segar->stok_fisik;
            $lama = [
                'stok_fisik' => $segar->stok_fisik,
                'stok_direservasi' => $segar->stok_direservasi,
            ];
            $statusSebelum = $this->kabarStok->status($segar->stok_tersedia, $segar->stok_minimum);
            $segar->update(['stok_fisik' => $data['stok_fisik']]);
            $this->kabarStok->periksa($segar, $statusSebelum);

            StockMovement::create([
                'variant_id' => $segar->id,
                'tipe' => 'penyesuaian',
                'jumlah_masuk' => max(0, $selisih),
                'jumlah_keluar' => max(0, -$selisih),
                'stok_fisik_setelah' => $segar->stok_fisik,
                'stok_direservasi_setelah' => $segar->stok_direservasi,
                'alasan' => $data['alasan'],
                'referensi' => 'admin_scm:'.$request->user()->id,
            ]);

            // NFR-SEC-07: pelaku, waktu, dan perubahan ikut tersimpan dalam
            // transaksi yang sama dengan perubahan stoknya.
            $this->jejakAudit->catat(
                $request->user()->id,
                'penyesuaian_stok',
                'variants',
                $segar->id,
                $lama,
                [
                    'stok_fisik' => $segar->stok_fisik,
                    'stok_direservasi' => $segar->stok_direservasi,
                ],
            );

            return ['varian' => $segar, 'selisih' => $selisih];
        });

        if ($hasil === null) {
            return response()->json(['message' => 'Varian tidak ditemukan'], 404);
        }

        $segar = $hasil['varian'];

        return response()->json(['data' => [
            'id' => $segar->id,
            'sku' => $segar->sku,
            'stok_fisik' => $segar->stok_fisik,
            'stok_direservasi' => $segar->stok_direservasi,
            'stok_tersedia' => $segar->stok_tersedia,
            'selisih' => $hasil['selisih'],
        ]]);
    }

    /** FR-SCM-01 #5 (UC-44): kartu stok, terbaru di atas. */
    public function kartu(int $id): JsonResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return response()->json(['message' => 'Varian tidak ditemukan'], 404);
        }

        $gerakan = $varian->stockMovements()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $gerakan->map(fn (StockMovement $satu): array => [
            'tanggal' => $satu->created_at?->toIso8601String(),
            'tipe' => $satu->tipe,
            'jumlah_masuk' => $satu->jumlah_masuk,
            'jumlah_keluar' => $satu->jumlah_keluar,
            'stok_fisik' => $satu->stok_fisik_setelah,
            'stok_direservasi' => $satu->stok_direservasi_setelah,
            'stok_tersedia' => $satu->stok_fisik_setelah - $satu->stok_direservasi_setelah,
            'alasan' => $satu->alasan,
            'referensi' => $satu->referensi,
        ])->all()]);
    }

    public function awal(Request $request, int $id): JsonResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return response()->json(['message' => 'Varian tidak ditemukan'], 404);
        }

        if ($varian->stok_fisik > 0) {
            return response()->json([
                'message' => 'Stok awal hanya untuk varian yang belum memiliki stok',
            ], 422);
        }

        $data = $request->validate([
            'stok_fisik' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $gerakan = DB::transaction(function () use ($varian, $data, $request) {
            $segar = Variant::whereKey($varian->id)->lockForUpdate()->first();

            if ($segar === null || $segar->stok_fisik > 0) {
                return null;
            }

            $segar->update(['stok_fisik' => $data['stok_fisik']]);

            return StockMovement::create([
                'variant_id' => $segar->id,
                'tipe' => 'stok_awal',
                'jumlah_masuk' => $data['stok_fisik'],
                'jumlah_keluar' => 0,
                'stok_fisik_setelah' => $data['stok_fisik'],
                'stok_direservasi_setelah' => $segar->stok_direservasi,
                'alasan' => $data['alasan'],
                'referensi' => 'admin_scm:'.$request->user()->id,
            ]);
        });

        if ($gerakan === null) {
            return response()->json([
                'message' => 'Stok awal hanya untuk varian yang belum memiliki stok',
            ], 422);
        }

        $segar = $varian->refresh();

        return response()->json(['data' => [
            'id' => $segar->id,
            'sku' => $segar->sku,
            'stok_fisik' => $segar->stok_fisik,
            'stok_direservasi' => $segar->stok_direservasi,
            'stok_tersedia' => $segar->stok_fisik - $segar->stok_direservasi,
        ]], 201);
    }
}
