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

    /** FR-SCM-04 #1 (UC-52): ringkasan PO sebagai tautan WhatsApp, dikirim manual Admin. */
    public function whatsapp(int $id): JsonResponse
    {
        $po = PurchaseOrder::with(['distributor', 'purchaseOrderItems'])->find($id);

        if ($po === null) {
            return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
        }

        $pesan = $this->pesanWhatsapp($po);

        return response()->json(['data' => [
            'nomor_po' => $po->nomor_po,
            'pesan' => $pesan,
            'tautan' => 'https://wa.me/'.$this->nomorWhatsapp($po->distributor->no_hp).'?text='.rawurlencode($pesan),
        ]]);
    }

    /** FR-SCM-03 #2 (UC-49): status baru `dikirim` setelah Admin mengonfirmasi pesan terkirim. */
    public function kirim(int $id): JsonResponse
    {
        $po = PurchaseOrder::find($id);

        if ($po === null) {
            return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
        }

        if ($po->status !== 'dibuat') {
            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        $po->update(['status' => 'dikirim']);

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
        ]]);
    }

    /** FR-SCM-03 #3 (UC-49): distributor setuju lewat WhatsApp; Admin mencatat estimasi kirim. */
    public function konfirmasiDistributor(Request $request, int $id): JsonResponse
    {
        $po = PurchaseOrder::find($id);

        if ($po === null) {
            return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
        }

        $data = $request->validate([
            'estimasi_tanggal_kirim' => ['required', 'date'],
        ]);

        if ($po->status !== 'dikirim') {
            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        $po->update([
            'status' => 'diproses_distributor',
            'estimasi_tanggal_kirim' => $data['estimasi_tanggal_kirim'],
        ]);

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'estimasi_tanggal_kirim' => $po->estimasi_tanggal_kirim?->toDateString(),
        ]]);
    }

    private function pesanWhatsapp(PurchaseOrder $po): string
    {
        $baris = ['PO '.$po->nomor_po, $po->distributor->nama_toko, ''];

        foreach ($po->purchaseOrderItems as $nomor => $item) {
            $nama = $item->nama_produk.($item->nama_varian ? ' - '.$item->nama_varian : '');
            $subtotal = $item->quantity * $item->harga_beli;

            $baris[] = ($nomor + 1).'. '.$nama;
            $baris[] = '   '.$item->quantity.' x '.$this->rupiah($item->harga_beli).' = '.$this->rupiah($subtotal);
        }

        $baris[] = '';
        $baris[] = 'Total: '.$this->rupiah($po->total_biaya);

        if ($po->catatan !== null && $po->catatan !== '') {
            $baris[] = 'Catatan: '.$po->catatan;
        }

        return implode("\n", $baris);
    }

    /** wa.me menuntut kode negara tanpa tanda plus, spasi, atau tanda hubung. */
    private function nomorWhatsapp(string $nomor): string
    {
        $digit = (string) preg_replace('/\D+/', '', $nomor);

        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        return str_starts_with($digit, '8') ? '62'.$digit : $digit;
    }

    private function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    private function namaVarian(Variant $varian): ?string
    {
        $bagian = array_filter([$varian->ukuran, $varian->warna, $varian->ketebalan]);

        return $bagian === [] ? null : implode(' / ', $bagian);
    }
}
