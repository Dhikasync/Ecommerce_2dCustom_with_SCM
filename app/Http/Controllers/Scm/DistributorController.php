<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Produk\Variant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * FR-SCM-04 #2 (UC-52): buku kontak distributor - nama toko, nomor WhatsApp,
 * dan daftar varian yang biasa disuplai, beserta riwayat PO per distributor.
 * Distributor bukan pengguna sistem dan tidak punya akun.
 */
class DistributorController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $daftar = Distributor::query()
            ->with(['variants.product:id,nama'])
            ->withCount('purchaseOrders')
            ->orderBy('nama_toko')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $daftar->map(fn (Distributor $satu): array => [
                ...$this->ringkas($satu),
                'jumlah_po' => $satu->purchase_orders_count,
            ])->all()]);
        }

        return view('scm.distributor.index', [
            'daftar' => $daftar->map(fn (Distributor $satu): array => [
                ...$this->ringkas($satu),
                'jumlah_po' => $satu->purchase_orders_count,
            ])->all(),
            'daftarVarian' => $this->daftarVarian(),
        ]);
    }

    public function simpan(Request $request): JsonResponse|RedirectResponse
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

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.distributor.detail', $distributor->id)
                ->with('success', 'Distributor berhasil ditambahkan');
        }

        return response()->json(['data' => $this->lengkap($distributor)], 201);
    }

    public function detail(Request $request, int $id): JsonResponse|View
    {
        $distributor = Distributor::find($id);

        if ($distributor === null) {
            return $this->tidakDitemukan($request);
        }

        $distributor->load(['variants.product:id,nama', 'purchaseOrders' => fn ($q) => $q->latest('id')]);

        $data = [
            ...$this->ringkas($distributor),
            'riwayat_po' => $distributor->purchaseOrders->map(fn ($po): array => [
                'id' => $po->id,
                'nomor_po' => $po->nomor_po,
                'status' => $po->status,
                'total_biaya' => $po->total_biaya,
                'dibuat_pada' => $po->created_at?->toIso8601String(),
            ])->all(),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $data]);
        }

        return view('scm.distributor.show', [
            'distributor' => $data,
        ]);
    }

    public function formUbah(Request $request, int $id): JsonResponse|View
    {
        $distributor = Distributor::find($id);

        if ($distributor === null) {
            return $this->tidakDitemukan($request);
        }

        $distributor->load('variants.product:id,nama');

        return view('scm.distributor.edit', [
            'distributor' => $this->ringkas($distributor),
            'daftarVarian' => $this->daftarVarian(),
        ]);
    }

    public function ubah(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $distributor = Distributor::find($id);

        if ($distributor === null) {
            return $this->tidakDitemukan($request);
        }

        // Form browser mengirim penanda agar daftar centang yang kosong
        // dianggap "hapus semua varian"; kontrak JSON tanpa penanda tetap
        // mempertahankan perilaku lama (tanpa variant_ids = tidak berubah).
        if ($request->has('variant_ids_present')) {
            $request->merge(['variant_ids' => $request->input('variant_ids', [])]);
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

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.distributor.detail', $distributor->id)
                ->with('success', 'Distributor berhasil diperbarui');
        }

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
        ], [
            'nama_toko.required' => 'Nama toko wajib diisi',
            'nama_toko.string' => 'Nama toko harus berupa teks',
            'nama_toko.max' => 'Nama toko maksimal 255 karakter',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi',
            'no_hp.string' => 'Nomor WhatsApp harus berupa teks',
            'no_hp.max' => 'Nomor WhatsApp maksimal 255 karakter',
            'variant_ids.array' => 'Varian tidak valid',
            'variant_ids.*.integer' => 'Varian tidak ditemukan',
            'variant_ids.*.exists' => 'Varian tidak ditemukan',
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function daftarVarian(): array
    {
        return Variant::query()
            ->with('product:id,nama')
            ->orderBy('sku')
            ->get()
            ->map(fn (Variant $varian): array => [
                'id' => $varian->id,
                'sku' => $varian->sku,
                'nama_produk' => $varian->product?->nama,
                'nama_varian' => $this->namaVarian($varian),
            ])
            ->all();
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

    private function tidakDitemukan(Request $request): JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Distributor tidak ditemukan'], 404);
        }

        abort(404, 'Distributor tidak ditemukan');
    }
}
