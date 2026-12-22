<?php

namespace App\Http\Controllers\Profil;

use App\Http\Controllers\Controller;
use App\Models\Auth\User;
use App\Models\Profil\Address;
use App\Rules\NomorTelepon;
use App\Services\Profil\LokasiDitawarkan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** FR-PROF-01 #4-#7, UC-07: `kode_lokasi` dan `label_lokasi` hanya boleh berasal dari hasil pencarian server. */
class AlamatController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Alamat tidak ditemukan';

    /** FR-PROF-01 Bab 4.2; kalimatnya keputusan proyek karena dokumen tidak menetapkannya. */
    private const PESAN_DIPAKAI_PESANAN = 'Alamat sedang dipakai pesanan berjalan, pilih alamat lain terlebih dahulu';

    /** FR-PROF-01 #11 */
    private const PESAN_LOKASI_TIDAK_DIKENAL = 'Lokasi tidak ditemukan, coba kata kunci lain';

    /** FR-PROF-01 #1 */
    public function daftar(Request $request): JsonResponse|View|Response
    {
        $alamat = $request->user()
            ->addresses()
            ->orderByDesc('is_utama')
            ->orderBy('id')
            ->get()
            ->map(fn (Address $item) => $item->ringkas())
            ->all();

        if ($request->expectsJson()) {
            return response()->json(['data' => $alamat]);
        }

        return response()->view('storefront.profil.alamat', [
            'alamat' => $alamat,
        ])->header('Cache-Control', 'no-store, private');
    }

    /** FR-PROF-01 #4: alamat pertama otomatis jadi utama. */
    public function simpan(Request $request, LokasiDitawarkan $ditawarkan): JsonResponse
    {
        $data = $this->validasi($request, $ditawarkan);
        $user = $request->user();

        $alamat = DB::transaction(function () use ($user, $data) {
            $pertama = ! $user->addresses()->exists();

            return $user->addresses()->create($data + ['is_utama' => $pertama]);
        });

        return response()->json([
            'message' => 'Alamat berhasil ditambahkan',
            'data' => $alamat->ringkas(),
        ], 201);
    }

    /** FR-PROF-01 #5 */
    public function ubah(Request $request, int $id, LokasiDitawarkan $ditawarkan): JsonResponse
    {
        $alamat = $this->milikUser($request->user(), $id);

        if (! $alamat) {
            return $this->tidakDitemukan();
        }

        // `is_utama` tidak lolos validasi, jadi tidak bisa diubah lewat endpoint ini.
        $alamat->update($this->validasi($request, $ditawarkan, $alamat));

        return response()->json([
            'message' => 'Alamat berhasil diperbarui',
            'data' => $alamat->refresh()->ringkas(),
        ]);
    }

    /** FR-PROF-01 #6: minimal satu alamat tersisa; bila alamat utama dihapus, alamat terlama menggantikannya. */
    public function hapus(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $alamat = $this->milikUser($user, $id);

        if (! $alamat) {
            return $this->tidakDitemukan();
        }

        // Lampiran A: hanya `selesai` dan `dibatalkan` yang final.
        if ($alamat->orders()->whereNotIn('status', ['selesai', 'dibatalkan'])->exists()) {
            return response()->json(['message' => self::PESAN_DIPAKAI_PESANAN], 422);
        }

        $jumlah = $user->addresses()->count();

        if ($jumlah <= 1) {
            return response()->json([
                'message' => 'Minimal satu alamat harus tetap tersimpan',
            ], 422);
        }

        DB::transaction(function () use ($user, $alamat) {
            $adalahUtama = $alamat->is_utama;
            $alamat->delete();

            if ($adalahUtama) {
                $user->addresses()->orderBy('id')->first()?->update(['is_utama' => true]);
            }
        });

        return response()->json(['message' => 'Alamat berhasil dihapus']);
    }

    /** FR-PROF-01 #7: alamat lain dilepas dulu karena PostgreSQL memeriksa unique index segera. */
    public function jadikanUtama(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $alamat = $this->milikUser($user, $id);

        if (! $alamat) {
            return $this->tidakDitemukan();
        }

        DB::transaction(function () use ($user, $alamat) {
            $user->addresses()->whereKeyNot($alamat->getKey())->update(['is_utama' => false]);
            $alamat->update(['is_utama' => true]);
        });

        return response()->json([
            'message' => 'Alamat utama berhasil ditetapkan',
            'data' => $alamat->refresh()->ringkas(),
        ]);
    }

    /** NFR-SEC-03: alamat milik orang lain dijawab 404 agar keberadaannya tidak terbuka. */
    private function milikUser(User $user, int $id): ?Address
    {
        return $user->addresses()->whereKey($id)->first();
    }

    private function validasi(Request $request, LokasiDitawarkan $ditawarkan, ?Address $alamat = null): array
    {
        // `no_hp` tidak dirapikan karena formatnya sudah diperiksa NomorTelepon.
        foreach (['nama_penerima', 'alamat_lengkap', 'kode_lokasi'] as $field) {
            $nilai = $request->input($field);

            if (is_string($nilai)) {
                $request->merge([$field => trim($nilai)]);
            }
        }

        $data = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', new NomorTelepon],
            'alamat_lengkap' => ['required', 'string'],
            'kode_lokasi' => ['required', 'string', 'max:255'],
            // Diterima agar bentuk request tidak berubah, tetapi nilainya selalu ditimpa label server.
            'label_lokasi' => ['sometimes', 'string', 'max:255'],
        ], [
            // Pesan turunan FR-PROF-01 #10; dokumen hanya menetapkan pesan nomor telepon (#3).
            'nama_penerima.required' => 'Nama penerima wajib diisi',
            'no_hp.required' => 'Nomor telepon wajib diisi',
            'alamat_lengkap.required' => 'Alamat lengkap wajib diisi',
            'kode_lokasi.required' => 'Lokasi wajib dipilih',
        ]);

        $kode = $data['kode_lokasi'];
        $label = $this->labelSah($kode, $ditawarkan, $alamat);

        if ($label === null) {
            throw ValidationException::withMessages([
                'kode_lokasi' => self::PESAN_LOKASI_TIDAK_DIKENAL,
            ]);
        }

        $data['label_lokasi'] = $label;

        return $data;
    }

    /** Tawaran cache bisa kedaluwarsa; pasangan yang sudah tersimpan di alamat itu tetap sah (FR-PROF-01 #5). */
    private function labelSah(string $kode, LokasiDitawarkan $ditawarkan, ?Address $alamat): ?string
    {
        $label = $ditawarkan->label($kode);

        if ($label !== null) {
            return $label;
        }

        if ($alamat?->kode_lokasi === $kode) {
            return $alamat->label_lokasi;
        }

        return null;
    }

    private function tidakDitemukan(): JsonResponse
    {
        return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
    }
}
