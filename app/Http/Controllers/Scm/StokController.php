<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use App\Services\Audit\JejakAudit;
use App\Services\Scm\KabarStok;
use App\Support\LabelStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FR-SCM-01 #1 (UC-44): daftar stok; #4: opname; #5: kartu stok; #6: stok awal. FR-SCM-02 #1 (UC-47): batas minimum. */
class StokController extends Controller
{
    public function __construct(
        private readonly KabarStok $kabarStok,
        private readonly JejakAudit $jejakAudit,
    ) {}

    public function daftar(Request $request): JsonResponse|View
    {
        // FR-DASH-02 #5: kartu ringkasan stok menaut ke daftar ini dengan
        // status yang sesuai; filter divalidasi agar tidak ada status asing.
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(LabelStatus::STOK))],
        ], [
            'status.in' => 'Status stok tidak valid',
        ]);

        $filterStatus = $data['status'] ?? null;

        $varian = Variant::query()
            ->with('product:id,nama')
            ->orderBy('sku')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $varian->map(fn (Variant $satu): array => [
                'id' => $satu->id,
                'sku' => $satu->sku,
                'nama_produk' => $satu->product?->nama,
                'stok_fisik' => $satu->stok_fisik,
                'stok_direservasi' => $satu->stok_direservasi,
                'stok_tersedia' => $satu->stok_tersedia,
                'stok_minimum' => $satu->stok_minimum,
                'status' => $this->kabarStok->status($satu->stok_tersedia, $satu->stok_minimum),
            ])->filter(fn (array $item): bool => $filterStatus === null || $item['status'] === $filterStatus)
                ->values()
                ->all()]);
        }

        $semua = $varian->map(fn (Variant $satu): array => [
            'id' => $satu->id,
            'sku' => $satu->sku,
            'nama_produk' => $satu->product?->nama,
            'ukuran' => $satu->ukuran,
            'warna' => $satu->warna,
            'ketebalan' => $satu->ketebalan,
            'stok_fisik' => $satu->stok_fisik,
            'stok_direservasi' => $satu->stok_direservasi,
            'stok_tersedia' => $satu->stok_tersedia,
            'stok_minimum' => $satu->stok_minimum,
            'status' => $this->kabarStok->status($satu->stok_tersedia, $satu->stok_minimum),
        ]);

        $daftar = $filterStatus === null
            ? $semua
            : $semua->where('status', $filterStatus)->values();

        $menungguAwal = $semua->where('stok_fisik', 0)->values()->all();

        // FR-DASH-02 #2: tautan "Input Stok Awal" dari dashboard membuka
        // dialog varian yang diminta, hanya bila varian itu memang menunggu.
        $awalQuery = $request->query('awal');
        $awalDiminta = is_string($awalQuery) && ctype_digit($awalQuery) ? (int) $awalQuery : null;

        if ($awalDiminta !== null && ! in_array($awalDiminta, array_column($menungguAwal, 'id'), true)) {
            $awalDiminta = null;
        }

        return view('scm.stok.index', [
            'daftar' => $daftar,
            'menungguAwal' => $menungguAwal,
            'adaVarian' => $semua->isNotEmpty(),
            'filterStatus' => $filterStatus,
            'awalDiminta' => $awalDiminta,
        ]);
    }

    /** FR-SCM-02 #1 (UC-47): simpan reorder point; status daftar ikut berubah. */
    public function minimum(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return $this->tidakDitemukan($request);
        }

        $data = $request->validate([
            'stok_minimum' => ['required', 'integer', 'min:0'],
        ], [
            'stok_minimum.required' => 'Stok minimum wajib diisi',
            'stok_minimum.integer' => 'Stok minimum harus berupa angka',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif',
        ]);

        $statusSebelum = $this->kabarStok->status($varian->stok_tersedia, $varian->stok_minimum);
        $varian->update(['stok_minimum' => $data['stok_minimum']]);

        // Batas minimum yang naik di atas stok juga membuat status menjadi menipis.
        $this->kabarStok->periksa($varian, $statusSebelum);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.stok.index')
                ->with('success', 'Stok minimum berhasil diperbarui');
        }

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
    public function opname(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return $this->tidakDitemukan($request);
        }

        $data = $request->validate([
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'stok_fisik.required' => 'Stok fisik aktual wajib diisi',
            'stok_fisik.integer' => 'Stok fisik aktual harus berupa angka',
            'stok_fisik.min' => 'Stok fisik tidak boleh negatif',
            'alasan.required' => 'Alasan penyesuaian wajib diisi',
            'alasan.string' => 'Alasan penyesuaian harus berupa teks',
            'alasan.max' => 'Alasan penyesuaian maksimal 255 karakter',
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
            return $this->tidakDitemukan($request);
        }

        $segar = $hasil['varian'];

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.stok.index')
                ->with('success', 'Stok opname berhasil disimpan');
        }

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
    public function kartu(Request $request, int $id): JsonResponse|View
    {
        $varian = Variant::with('product:id,nama')->find($id);

        if ($varian === null) {
            return $this->tidakDitemukan($request);
        }

        $gerakan = $varian->stockMovements()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        if ($request->expectsJson()) {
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

        return view('scm.stok.kartu', [
            'varian' => [
                'id' => $varian->id,
                'sku' => $varian->sku,
                'nama_produk' => $varian->product?->nama,
                'ukuran' => $varian->ukuran,
                'warna' => $varian->warna,
                'ketebalan' => $varian->ketebalan,
                'stok_fisik' => $varian->stok_fisik,
                'stok_direservasi' => $varian->stok_direservasi,
                'stok_tersedia' => $varian->stok_tersedia,
                'stok_minimum' => $varian->stok_minimum,
                'status' => $this->kabarStok->status($varian->stok_tersedia, $varian->stok_minimum),
            ],
            'daftar' => $gerakan->map(fn (StockMovement $satu): array => [
                'id' => $satu->id,
                'tanggal' => $satu->created_at?->toIso8601String(),
                'tipe' => $satu->tipe,
                'jumlah_masuk' => $satu->jumlah_masuk,
                'jumlah_keluar' => $satu->jumlah_keluar,
                'stok_fisik' => $satu->stok_fisik_setelah,
                'stok_direservasi' => $satu->stok_direservasi_setelah,
                'stok_tersedia' => $satu->stok_fisik_setelah - $satu->stok_direservasi_setelah,
                'alasan' => $satu->alasan,
                'referensi' => $satu->referensi,
            ])->all(),
        ]);
    }

    public function awal(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $varian = Variant::find($id);

        if ($varian === null) {
            return $this->tidakDitemukan($request);
        }

        if ($varian->stok_fisik > 0) {
            return $this->tolakStokAwal($request);
        }

        $data = $request->validate([
            'stok_fisik' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'stok_fisik.required' => 'Jumlah stok awal wajib diisi',
            'stok_fisik.integer' => 'Jumlah stok awal harus berupa angka',
            'stok_fisik.min' => 'Jumlah stok awal minimal 1',
            'alasan.required' => 'Alasan stok awal wajib diisi',
            'alasan.string' => 'Alasan stok awal harus berupa teks',
            'alasan.max' => 'Alasan stok awal maksimal 255 karakter',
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
            return $this->tolakStokAwal($request);
        }

        $segar = $varian->refresh();

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.stok.index')
                ->with('success', 'Stok awal berhasil disimpan');
        }

        return response()->json(['data' => [
            'id' => $segar->id,
            'sku' => $segar->sku,
            'stok_fisik' => $segar->stok_fisik,
            'stok_direservasi' => $segar->stok_direservasi,
            'stok_tersedia' => $segar->stok_fisik - $segar->stok_direservasi,
        ]], 201);
    }

    private function tidakDitemukan(Request $request): JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Varian tidak ditemukan'], 404);
        }

        abort(404, 'Varian tidak ditemukan');
    }

    private function tolakStokAwal(Request $request): JsonResponse|RedirectResponse
    {
        $pesan = 'Stok awal hanya untuk varian yang belum memiliki stok';

        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 422);
        }

        return redirect()
            ->route('admin.stok.index')
            ->with('error', $pesan);
    }
}
