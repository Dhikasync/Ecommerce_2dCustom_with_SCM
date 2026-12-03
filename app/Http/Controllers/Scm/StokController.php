<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** FR-SCM-01 #1 (UC-44): daftar stok gudang; #6: input stok awal varian baru. */
class StokController extends Controller
{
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
            'status' => $this->status($satu->stok_tersedia, $satu->stok_minimum),
        ])->all()]);
    }

    /**
     * `habis` diperiksa lebih dulu: varian dengan minimum 0 dan tersedia 0
     * tidak boleh tertutup aturan `menipis` (<=).
     */
    private function status(int $tersedia, int $minimum): string
    {
        if ($tersedia <= 0) {
            return 'habis';
        }

        return $tersedia <= $minimum ? 'menipis' : 'aman';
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
