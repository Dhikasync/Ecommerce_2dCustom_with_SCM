<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Produk\Variant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * FR-SCM-04 #2 (UC-52): buku kontak distributor - nama toko, nomor WhatsApp,
 * dan daftar varian yang biasa disuplai, beserta riwayat PO per distributor.
 * Distributor bukan pengguna sistem dan tidak punya akun.
 */
class DistributorController extends Controller
{
    public function index(): JsonResponse
    {
        $daftar = Distributor::query()
            ->with(['variants.product:id,nama'])
            ->withCount('purchaseOrders')
            ->orderBy('nama_toko')
            ->get();

        return response()->json(['data' => $daftar->map(fn (Distributor $satu): array => [
            ...$this->ringkas($satu),
            'jumlah_po' => $satu->purchase_orders_count,
        ])->all()]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $data = $this->validasi($request);

        $distributor = DB::transaction(function () use ($data) {
            $distributor = Distributor::create([
                'nama_toko' => $data['nama_toko'],
                'no_hp' => $data['no_hp'],
            ]);

            $distributor->variants()->sync($data['variant_ids'] ?? []);

            return $distributor;
        });

        return response()->json(['data' => $this->lengkap($distributor)], 201);
    }

    public function detail(int $id): JsonResponse
    {
        $distributor = Distributor::find($id);

        if ($distributor === null) {
            return response()->json(['message' => 'Distributor tidak ditemukan'], 404);
        }

        $distributor->load(['variants.product:id,nama', 'purchaseOrders' => fn ($q) => $q->latest('id')]);

        return response()->json(['data' => [
            ...$this->ringkas($distributor),
            'riwayat_po' => $distributor->purchaseOrders->map(fn ($po): array => [
                'id' => $po->id,
                'nomor_po' => $po->nomor_po,
                'status' => $po->status,
                'total_biaya' => $po->total_biaya,
                'dibuat_pada' => $po->created_at?->toIso8601String(),
            ])->all(),
        ]]);
    }

    public function ubah(Request $request, int $id): JsonResponse
    {
        $distributor = Distributor::find($id);

        if ($distributor === null) {
            return response()->json(['message' => 'Distributor tidak ditemukan'], 404);
        }

        $data = $this->validasi($request);

        DB::transaction(function () use ($distributor, $data) {
            $distributor->update([
                'nama_toko' => $data['nama_toko'],
                'no_hp' => $data['no_hp'],
            ]);

            // Daftar varian hanya diganti bila dikirim, supaya ubah nomor saja
            // tidak menghapus hubungan yang sudah ada.
            if (array_key_exists('variant_ids', $data)) {
                $distributor->variants()->sync($data['variant_ids']);
            }
        });

        return response()->json(['data' => $this->lengkap($distributor)]);
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_toko' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:255'],
            'variant_ids' => ['sometimes', 'array'],
            'variant_ids.*' => ['integer', 'exists:variants,id'],
        ]);
    }

    /** @return array<string, mixed> */
    private function ringkas(Distributor $distributor): array
    {
        return [
            'id' => $distributor->id,
            'nama_toko' => $distributor->nama_toko,
            'no_hp' => $distributor->no_hp,
            'variants' => $distributor->variants->map(fn (Variant $varian): array => [
                'id' => $varian->id,
                'sku' => $varian->sku,
                'nama_produk' => $varian->product?->nama,
                'nama_varian' => $this->namaVarian($varian),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function lengkap(Distributor $distributor): array
    {
        $distributor->load('variants.product:id,nama');

        return $this->ringkas($distributor);
    }

    private function namaVarian(Variant $varian): ?string
    {
        $bagian = array_filter([$varian->ukuran, $varian->warna, $varian->ketebalan]);

        return $bagian === [] ? null : implode(' / ', $bagian);
    }
}
