<?php

namespace App\Http\Controllers\Katalog;

use App\Http\Controllers\Controller;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Review;
use App\Models\ShopSetting;
use App\Support\GambarPublik;
use App\Support\KatalogEtalase;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * FR-KTLG-01, UC-12: etalase publik, hanya produk aktif, harga dari varian
 * termurah. FR-KTLG-02, UC-13: detail produk. FR-KTLG-03, UC-14: filter, cari, urut.
 */
class KatalogController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Produk tidak ditemukan';

    public function daftar(Request $request): JsonResponse
    {
        $produk = KatalogEtalase::cari($request);

        $data = array_map(fn (Product $item) => KatalogEtalase::kartu($item), $produk->items());

        $meta = [
            'current_page' => $produk->currentPage(),
            'per_page' => $produk->perPage(),
            'total' => $produk->total(),
            'last_page' => $produk->lastPage(),
        ];

        if ($meta['total'] !== 0) {
            return response()->json(['data' => $data, 'meta' => $meta]);
        }

        return response()->json([
            'message' => KatalogEtalase::pesanKosong($request),
            'data' => $data,
            'meta' => $meta,
        ]);
    }

    /** Daftar kategori untuk pilihan filter (FR-KTLG-03 #1), publik seperti katalog. */
    public function kategori(): JsonResponse
    {
        return response()->json([
            'data' => Category::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * FR-KTLG-02 #1/#5, UC-13. Produk nonaktif dan id non-angka dijawab 404
     * dengan pesan yang sama, supaya link lama tidak membuka etalase.
     * Permintaan JSON tetap mendapat JSON; browser mendapat halaman Blade.
     */
    public function detail(Request $request): JsonResponse|View|Response
    {
        // Id non-angka tidak boleh sampai ke query PostgreSQL (error tipe).
        $id = filter_var($request->route('id'), FILTER_VALIDATE_INT);

        $produk = $id === false ? null : Product::query()
            ->where('is_aktif', true)
            ->with([
                'category',
                'images',
                'variants' => fn ($query) => $query->orderBy('id'),
                'templates' => fn ($query) => $query->where('is_aktif', true)->orderBy('id'),
            ])
            // FR-ORDR-05 #1: ulasan tampil di detail produk beserta nama User.
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->with(['reviews' => fn ($query) => $query->with('user:id,name')->latest('id')])
            ->find($id);

        if ($produk === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
            }

            return response()->view('storefront.katalog.tidak-ditemukan', [], 404);
        }

        $data = $this->detailProduk($produk);

        if ($request->expectsJson()) {
            return response()->json(['data' => $data]);
        }

        return view('storefront.katalog.show', [
            'produk' => $data,
            'pilihan' => $this->pilihanAwal($request, $data['varian']),
            'pengiriman' => ShopSetting::query()->first(),
        ]);
    }

    /**
     * S-KTLG-02: pulihkan varian dan jumlah dari return URL setelah login.
     * Varian yang tidak dikenal atau stok habis diabaikan; jumlah dijepit ke
     * rentang MOQ..Stok Tersedia varian terpilih.
     *
     * @param  array<int, array<string, mixed>>  $daftarVarian
     * @return array{varian_id: int|null, jumlah: int|null}
     */
    private function pilihanAwal(Request $request, array $daftarVarian): array
    {
        $varianId = filter_var($request->query('varian'), FILTER_VALIDATE_INT);
        $varian = $varianId === false
            ? null
            : collect($daftarVarian)->firstWhere('id', $varianId);

        if ($varian === null || $varian['stok_tersedia'] <= 0) {
            return ['varian_id' => null, 'jumlah' => null];
        }

        $moq = max(1, (int) $varian['moq']);
        $stok = (int) $varian['stok_tersedia'];
        $diminta = filter_var($request->query('jumlah'), FILTER_VALIDATE_INT);

        return [
            'varian_id' => $varian['id'],
            'jumlah' => min(max($diminta === false ? $moq : $diminta, $moq), $stok),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailProduk(Product $produk): array
    {
        $hargaMulai = $produk->variants->min('harga') ?? $produk->harga_dasar;
        $hargaTermahal = $produk->variants->max('harga');

        return [
            'id' => $produk->id,
            'nama' => $produk->nama,
            'deskripsi' => $produk->deskripsi,
            'tipe' => $produk->tipe,
            'is_custom' => $produk->isCustom(),
            'sla_hari' => $produk->sla_hari,
            // S-KTLG-02: return URL editor membawa template aktif pertama.
            'template_id' => $produk->isCustom() ? $produk->templates->first()?->id : null,
            'kategori' => [
                'id' => $produk->category?->id,
                'nama' => $produk->category?->nama,
            ],
            'harga_mulai' => $hargaMulai,
            'harga_bervariasi' => $produk->variants->isNotEmpty()
                && (int) $hargaMulai !== (int) $hargaTermahal,
            'moq_mulai' => $produk->variants->min('moq'),
            // FR-ORDR-05 #1: pembeli lain melihat nilai ulasan sebelum membeli.
            'rating' => $produk->reviews_avg_rating === null
                ? null
                : (float) $produk->reviews_avg_rating,
            'jumlah_ulasan' => $produk->reviews_count,
            'ulasan' => $produk->reviews
                ->map(fn (Review $ulasan) => [
                    'id' => $ulasan->id,
                    'rating' => $ulasan->rating,
                    'komentar' => $ulasan->komentar,
                    'is_edited' => (bool) $ulasan->is_edited,
                    'user' => $ulasan->user === null ? null : [
                        'id' => $ulasan->user->id,
                        'name' => $ulasan->user->name,
                    ],
                    'dibuat_pada' => $ulasan->created_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
            'galeri' => $this->galeri($produk),
            'varian' => $produk->variants
                ->map(fn (Variant $varian) => $this->varian($varian))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function galeri(Product $produk): array
    {
        return array_map(fn (string $path) => GambarPublik::url($path), $produk->berkasGambar());
    }

    /**
     * @return array<string, mixed>
     */
    private function varian(Variant $varian): array
    {
        return [
            'id' => $varian->id,
            'sku' => $varian->sku,
            'ukuran' => $varian->ukuran,
            'warna' => $varian->warna,
            'ketebalan' => $varian->ketebalan,
            'harga' => $varian->harga,
            'berat' => $varian->berat,
            'moq' => $varian->moq,
            // Stok Tersedia = Fisik - Direservasi, accessor di model (FR-SCM-01).
            'stok_tersedia' => $varian->stok_tersedia,
        ];
    }
}
