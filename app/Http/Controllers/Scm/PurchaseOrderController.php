<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * FR-SCM-03 #1 (UC-49): PO berstatus "Dibuat" berisi item, quantity restock,
 * harga beli, total biaya, dan tanggal. Stok belum berubah di titik ini.
 */
class PurchaseOrderController extends Controller
{
    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:distributors,id'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'integer', 'min:0'],
        ]);

        $po = DB::transaction(function () use ($data) {
            $idVarian = array_column($data['items'], 'variant_id');
            $varian = Variant::with('product:id,nama')
                ->whereIn('id', $idVarian)
                ->get()
                ->keyBy('id');

            $total = 0;
            $baris = [];

            foreach ($data['items'] as $item) {
                $satu = $varian[$item['variant_id']];
                $total += $item['quantity'] * $item['harga_beli'];

                $baris[] = [
                    'variant_id' => $satu->id,
                    'nama_produk' => $satu->product->nama,
                    'nama_varian' => $this->namaVarian($satu),
                    'sku' => $satu->sku,
                    'quantity' => $item['quantity'],
                    'harga_beli' => $item['harga_beli'],
                ];
            }

            $po = PurchaseOrder::create([
                'distributor_id' => $data['distributor_id'],
                'nomor_po' => 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::substr((string) Str::ulid(), -8)),
                'status' => 'dibuat',
                'total_biaya' => $total,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $po->purchaseOrderItems()->createMany($baris);

            return $po;
        });

        $po->load(['distributor:id,nama_toko,no_hp', 'purchaseOrderItems']);

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'total_biaya' => $po->total_biaya,
            'catatan' => $po->catatan,
            'dibuat_pada' => $po->created_at?->toIso8601String(),
            'distributor' => [
                'id' => $po->distributor->id,
                'nama_toko' => $po->distributor->nama_toko,
                'no_hp' => $po->distributor->no_hp,
            ],
            'items' => $po->purchaseOrderItems->map(fn ($item): array => [
                'variant_id' => $item->variant_id,
                'nama_produk' => $item->nama_produk,
                'nama_varian' => $item->nama_varian,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'harga_beli' => $item->harga_beli,
                'subtotal' => $item->quantity * $item->harga_beli,
            ])->all(),
        ]], 201);
    }

    private function namaVarian(Variant $varian): ?string
    {
        $bagian = array_filter([$varian->ukuran, $varian->warna, $varian->ketebalan]);

        return $bagian === [] ? null : implode(' / ', $bagian);
    }
}
