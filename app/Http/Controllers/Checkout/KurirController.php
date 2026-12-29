<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\ShopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FR-CKOT-04 #2-#4, srs.md:520: Admin Ecommerce mengaktifkan atau menonaktifkan
 * layanan kurir. Barisnya disiapkan seeder; dokumen tidak punya skenario tambah.
 */
class KurirController extends Controller
{
    /** Pesan persis FR-CKOT-04 #4. */
    private const PESAN_MINIMAL_SATU = 'Minimal satu layanan kurir harus aktif';

    private const PESAN_TIDAK_DITEMUKAN = 'Kurir tidak ditemukan';

    public function daftar(Request $request): JsonResponse|View
    {
        $kurir = Courier::query()
            ->orderBy('kode')
            ->orderBy('layanan')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $kurir->map(fn (Courier $baris) => $this->ringkas($baris))->all(),
            ]);
        }

        $setting = ShopSetting::find(1);

        return view('admin.kurir.index', [
            'daftar' => $kurir->map(fn (Courier $baris) => $this->ringkas($baris))->all(),
            'jumlahAktif' => $kurir->where('is_aktif', true)->count(),
            'alamatAsal' => $setting ? [
                'alamat_jalan' => $setting->alamat_jalan,
                'kode_lokasi' => $setting->kode_lokasi,
                'label_lokasi' => $setting->label_lokasi,
            ] : null,
        ]);
    }

    public function aktifkan(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $kurir = Courier::find($id);

        if (! $kurir) {
            return $this->tidakDitemukan($request);
        }

        $kurir->update(['is_aktif' => true]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Layanan kurir diaktifkan',
                'data' => $this->ringkas($kurir),
            ]);
        }

        return redirect()
            ->route('kurir.index')
            ->with('success', 'Layanan kurir diaktifkan');
    }

    public function nonaktifkan(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $kurir = Courier::find($id);

        if (! $kurir) {
            return $this->tidakDitemukan($request);
        }

        // Aturan antar-baris: tidak bisa dijaga CHECK constraint PostgreSQL.
        if ($kurir->is_aktif && ! Courier::where('is_aktif', true)->whereKeyNot($kurir->getKey())->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => self::PESAN_MINIMAL_SATU], 422);
            }

            return redirect()
                ->route('kurir.index')
                ->with('error', self::PESAN_MINIMAL_SATU);
        }

        $kurir->update(['is_aktif' => false]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Layanan kurir dinonaktifkan',
                'data' => $this->ringkas($kurir),
            ]);
        }

        return redirect()
            ->route('kurir.index')
            ->with('success', 'Layanan kurir dinonaktifkan');
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkas(Courier $kurir): array
    {
        return [
            'id' => $kurir->id,
            'kode' => $kurir->kode,
            'nama' => $kurir->nama,
            'layanan' => $kurir->layanan,
            'is_aktif' => $kurir->is_aktif,
        ];
    }

    private function tidakDitemukan(Request $request): JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        abort(404, self::PESAN_TIDAK_DITEMUKAN);
    }
}
