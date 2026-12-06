<?php

namespace App\Http\Controllers\Notifikasi;

use App\Http\Controllers\Controller;
use App\Models\Notification as Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sisi terima notifikasi in-app untuk User dan Admin. Pengirimannya sudah ada di
 * modul masing-masing; di sini hanya daftar, jumlah belum dibaca, dan tanda baca.
 * Tidak ada hapus/arsip karena tidak ada AC yang memintanya.
 */
class NotifikasiController extends Controller
{
    private const PER_PAGE_BAWAAN = 20;

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'belum_dibaca' => ['nullable', 'boolean'],
            'tipe' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Notifikasi::query()->where('user_id', $request->user()->id);

        if (array_key_exists('belum_dibaca', $data)) {
            $query->where('is_dibaca', ! $request->boolean('belum_dibaca'));
        }

        if (isset($data['tipe'])) {
            $query->where('tipe', $data['tipe']);
        }

        $daftar = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($data['per_page'] ?? self::PER_PAGE_BAWAAN)
            ->get()
            ->map(fn (Notifikasi $notifikasi): array => [
                'id' => $notifikasi->id,
                'judul' => $notifikasi->judul,
                'pesan' => $notifikasi->pesan,
                'tipe' => $notifikasi->tipe,
                'is_dibaca' => $notifikasi->is_dibaca,
                'dibuat_pada' => $notifikasi->created_at?->toIso8601String(),
            ])
            ->all();

        // Jumlah dihitung dari seluruh notifikasi milik User, bukan dari hasil
        // saringan, supaya badge tidak berubah hanya karena filter dipasang.
        return response()->json([
            'data' => $daftar,
            'jumlah_belum_dibaca' => $this->jumlahBelumDibaca($request->user()->id),
        ]);
    }

    public function jumlah(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ['belum_dibaca' => $this->jumlahBelumDibaca($request->user()->id)],
        ]);
    }

    public function baca(Request $request, int $id): JsonResponse
    {
        // Notifikasi milik orang lain dijawab sama dengan yang tidak ada, supaya
        // keberadaannya tidak bisa ditebak dari perbedaan status.
        $notifikasi = Notifikasi::query()
            ->where('user_id', $request->user()->id)
            ->find($id);

        if ($notifikasi === null) {
            return response()->json(['message' => 'Notifikasi tidak ditemukan'], 404);
        }

        $notifikasi->update(['is_dibaca' => true]);

        return response()->json(['data' => [
            'id' => $notifikasi->id,
            'is_dibaca' => $notifikasi->is_dibaca,
        ]]);
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        $diubah = Notifikasi::query()
            ->where('user_id', $request->user()->id)
            ->where('is_dibaca', false)
            ->update(['is_dibaca' => true]);

        return response()->json(['data' => [
            'diubah' => $diubah,
            'belum_dibaca' => 0,
        ]]);
    }

    private function jumlahBelumDibaca(int $userId): int
    {
        return Notifikasi::query()
            ->where('user_id', $userId)
            ->where('is_dibaca', false)
            ->count();
    }
}
