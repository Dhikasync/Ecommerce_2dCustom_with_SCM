<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FR-ORDR-05, OPSIONAL (user-story.md:619-630): ulasan hanya untuk pesanan
 * Selesai, satu ulasan per item, dan ulasan boleh diedit pemiliknya.
 */
class UlasanController extends Controller
{
    private const PESAN_PESANAN_TIDAK_DITEMUKAN = 'Pesanan tidak ditemukan';

    private const PESAN_ITEM_TIDAK_DITEMUKAN = 'Item pesanan tidak ditemukan';

    private const PESAN_BELUM_SELESAI = 'Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai';

    private const PESAN_SUDAH_DIULAS = 'Anda sudah mengulas produk ini';

    private const PESAN_ULASAN_TIDAK_DITEMUKAN = 'Ulasan tidak ditemukan';

    /** Skenario #1/#2/#3: kirim ulasan pertama untuk satu item pesanan. */
    public function simpan(Request $request, string $nomor): JsonResponse
    {
        $pesanan = $this->milikUser($request, $nomor);

        if ($pesanan === null) {
            return response()->json(['message' => self::PESAN_PESANAN_TIDAK_DITEMUKAN], 404);
        }

        if ($pesanan->status !== 'selesai') {
            return response()->json(['message' => self::PESAN_BELUM_SELESAI], 422);
        }

        $data = $this->validasi($request, perluItem: true);

        $item = $pesanan->orderItems()
            ->with('variant:id,product_id')
            ->whereKey($data['order_item_id'])
            ->first();

        // Item pesanan lain dijawab seperti item yang tidak ada (NFR-SEC-03).
        if ($item === null) {
            return response()->json(['message' => self::PESAN_ITEM_TIDAK_DITEMUKAN], 404);
        }

        if (Review::where('order_item_id', $item->id)->exists()) {
            return response()->json(['message' => self::PESAN_SUDAH_DIULAS], 422);
        }

        $ulasan = Review::create([
            'user_id' => $request->user()->id,
            'product_id' => $item->variant?->product_id,
            'order_item_id' => $item->id,
            'rating' => $data['rating'],
            'komentar' => $data['komentar'],
            'is_edited' => false,
        ]);

        return response()->json(['data' => $this->ringkas($ulasan)], 201);
    }

    /** Skenario #3: memperbarui ulasan yang sudah ada, ditandai "diedit". */
    public function ubah(Request $request, string $nomor, int $id): JsonResponse
    {
        $pesanan = $this->milikUser($request, $nomor);

        if ($pesanan === null) {
            return response()->json(['message' => self::PESAN_PESANAN_TIDAK_DITEMUKAN], 404);
        }

        $data = $this->validasi($request, perluItem: false);

        $ulasan = Review::query()
            ->whereKey($id)
            // NFR-SEC-03: ulasan User lain tidak bisa disentuh dari pesanan ini.
            ->whereHas('orderItem', fn ($query) => $query->where('order_id', $pesanan->id))
            ->first();

        if ($ulasan === null) {
            return response()->json(['message' => self::PESAN_ULASAN_TIDAK_DITEMUKAN], 404);
        }

        $ulasan->update([
            'rating' => $data['rating'],
            'komentar' => $data['komentar'],
            'is_edited' => true,
        ]);

        return response()->json([
            'message' => 'Ulasan diperbarui',
            'data' => $this->ringkas($ulasan->refresh()),
        ]);
    }

    private function milikUser(Request $request, string $nomor): ?Order
    {
        return Order::query()
            ->where('nomor_pesanan', $nomor)
            ->where('user_id', $request->user()->id)
            ->first();
    }

    /**
     * Skenario #2: rating wajib dan rentangnya 1-5; teks ulasan juga wajib
     * karena kolom `reviews.komentar` tidak boleh kosong.
     *
     * @return array{order_item_id?: int, rating: int, komentar: string}
     */
    private function validasi(Request $request, bool $perluItem): array
    {
        $aturan = [
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'max:1000'],
        ];

        if ($perluItem) {
            $aturan['order_item_id'] = ['required', 'integer'];
        }

        $data = $request->validate($aturan, [
            'order_item_id.required' => self::PESAN_ITEM_TIDAK_DITEMUKAN,
            'order_item_id.integer' => self::PESAN_ITEM_TIDAK_DITEMUKAN,
            'rating.required' => 'Rating wajib dipilih',
            'rating.integer' => 'Rating wajib dipilih',
            'rating.between' => 'Rating harus antara 1 sampai 5',
            'komentar.required' => 'Ulasan wajib diisi',
            'komentar.string' => 'Ulasan wajib diisi',
            'komentar.max' => 'Ulasan maksimal 1000 karakter',
        ]);

        $data['komentar'] = trim($data['komentar']);

        return $data;
    }

    /** @return array<string, mixed> */
    private function ringkas(Review $ulasan): array
    {
        return [
            'id' => $ulasan->id,
            'order_item_id' => $ulasan->order_item_id,
            'product_id' => $ulasan->product_id,
            'rating' => $ulasan->rating,
            'komentar' => $ulasan->komentar,
            'is_edited' => (bool) $ulasan->is_edited,
            'dibuat_pada' => $ulasan->created_at?->toIso8601String(),
            'diperbarui_pada' => $ulasan->updated_at?->toIso8601String(),
        ];
    }
}
