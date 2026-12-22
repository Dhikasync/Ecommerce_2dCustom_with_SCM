<?php

namespace App\Http\Controllers\Profil;

use App\Http\Controllers\Controller;
use App\Models\Auth\User;
use App\Rules\NomorTelepon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** FR-PROF-01 #1-#3, #8-#10, UC-06: email dan password punya endpoint sendiri karena perubahannya butuh verifikasi. */
class ProfilController extends Controller
{
    private const PESAN_NAMA_WAJIB = 'Nama wajib diisi';

    private const PESAN_EMAIL_TIDAK_VALID = 'Format email tidak valid';

    private const PESAN_EMAIL_TERPAKAI = 'Email sudah digunakan';

    /** FR-PROF-01 #1; `pending_email` tambahan di luar dokumen agar perubahan tertunda terlihat. */
    public function tampil(Request $request): JsonResponse|View|Response
    {
        $profil = $this->dataProfil($request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $profil,
            ]);
        }

        return response()->view('storefront.profil.index', [
            'profil' => $profil,
        ])->header('Cache-Control', 'no-store, private');
    }

    /** FR-PROF-01 #2, #3, #10 */
    public function ubah(Request $request): JsonResponse
    {
        $nama = $request->input('name');

        if (is_string($nama)) {
            $request->merge(['name' => trim($nama)]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // `sometimes`: form yang hanya mengirim nama tidak menghapus nomor telepon; kirim null untuk mengosongkannya.
            'no_hp' => ['sometimes', 'nullable', new NomorTelepon],
        ], [
            'name.required' => self::PESAN_NAMA_WAJIB,
            'name.max' => 'Nama maksimal 255 karakter',
        ]);

        $user = $request->user();

        // Lewat model agar cast dan mutator tetap berlaku.
        $user->update($data);

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'data' => $this->dataProfil($user->refresh()),
        ]);
    }

    /** FR-PROF-01 #9: `AuthenticateSession` memutus sesi lain setelah hash password berubah. */
    public function ubahPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi',
            'password.required' => 'Password baru wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sesuai',
        ]);

        $user = $request->user();

        if (! Hash::check($data['password_lama'], $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama tidak sesuai',
            ]);
        }

        // Password dikirim apa adanya; cast `hashed` yang meng-hash sekali (NFR-SEC-01). `remember_token` diganti agar cookie "ingat saya" di perangkat lain mati.
        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return response()->json([
            'message' => 'Password berhasil diubah',
        ]);
    }

    /** FR-PROF-01 #8, FR-AUTH-06 #7: email baru hanya disimpan sebagai `pending_email` sampai dikonfirmasi. */
    public function ajukanEmail(Request $request): JsonResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $user = $request->user();

        $data = $request->validate([
            // Email milik sendiri tidak dianggap terpakai, agar pesan "email sudah digunakan" tidak salah muncul.
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
        ], [
            'email.required' => 'Email wajib diisi',
            'email.email' => self::PESAN_EMAIL_TIDAK_VALID,
            'email.unique' => self::PESAN_EMAIL_TERPAKAI,
        ]);

        if ($data['email'] === $user->email) {
            throw ValidationException::withMessages([
                'email' => 'Email baru sama dengan email saat ini',
            ]);
        }

        $token = $user->ajukanPerubahanEmail($data['email']);

        // Dikirim langsung, bukan `defer()`: pesan "email sudah digunakan" memang sudah terbuka (FR-AUTH-02 #2).
        $user->kirimTautanPerubahanEmail($token);

        return response()->json([
            'message' => 'Tautan konfirmasi sudah dikirim ke email baru',
            'pending_email' => $user->pending_email,
        ]);
    }

    /** FR-AUTH-06 #7: tanpa `auth`, keamanan bertumpu pada tanda tangan URL dan hash token. */
    public function konfirmasiEmail(Request $request, string $id, string $hash): JsonResponse|View|Response
    {
        $user = User::find($id);

        if (! $user || ! $user->pending_email || ! hash_equals(sha1($user->pending_email), $hash)) {
            return $this->responsVerifikasi($request, 403, 'Tautan konfirmasi tidak valid');
        }

        $token = (string) $request->query('token', '');

        if (! $user->pending_email_token || ! hash_equals($user->pending_email_token, hash('sha256', $token))) {
            return $this->responsVerifikasi($request, 403, 'Tautan konfirmasi tidak valid');
        }

        // Alamat baru bisa saja sudah dipakai akun lain setelah permintaan dibuat.
        if (User::where('email', $user->pending_email)->whereKeyNot($user->getKey())->exists()) {
            return $this->responsVerifikasi($request, 409, self::PESAN_EMAIL_TERPAKAI);
        }

        $user->forceFill([
            'email' => $user->pending_email,
            // Tautan sampai ke alamat baru, jadi alamat itu terbukti milik User.
            'email_verified_at' => now(),
            'pending_email' => null,
            'pending_email_token' => null,
            'email_verification_token' => null,
        ])->save();

        return $this->responsVerifikasi(
            $request,
            200,
            'Email berhasil diubah',
            ['email' => $user->email],
            $user->email,
        );
    }

    /** JSON tetap sama untuk klien; browser mendapat halaman hasil verifikasi. */
    private function responsVerifikasi(
        Request $request,
        int $status,
        string $pesan,
        array $dataJson = [],
        ?string $email = null,
    ): JsonResponse|View|Response {
        if ($request->expectsJson()) {
            return response()->json(array_merge(['message' => $pesan], $dataJson), $status);
        }

        return response()->view('storefront.profil.verifikasi-email', [
            'berhasil' => $status === 200,
            'pesan' => $pesan,
            'email' => $email,
        ], $status)->header('Cache-Control', 'no-store, private');
    }

    private function dataProfil(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            // FR-PROF-01 #1 "jika ada"; belum ada jalur unggah karena dokumen tidak memuat skenarionya.
            'foto_profil' => $user->foto_profil,
            'pending_email' => $user->pending_email,
            'alamat' => $user->addresses()
                ->orderByDesc('is_utama')
                ->orderBy('id')
                ->get()
                ->map(fn ($item) => $item->ringkas())
                ->all(),
        ];
    }
}
