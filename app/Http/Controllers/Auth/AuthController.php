<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\Auth\ResetPasswordMail;
use App\Models\Auth\User;
use App\Rules\NomorTelepon;
use App\Support\BatasPermintaan;
use App\Support\HalamanUtama;
use App\Support\PenandaSesi;
use App\Support\TujuanAman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** NFR-SEC-02 */
    private const BATAS_GAGAL_PER_AKUN = 5;

    private const BATAS_GAGAL_PER_IP = 20;

    private const JENDELA_KUNCI_DETIK = 15 * 60;

    /** Hash bcrypt palsu, agar waktu verifikasi sama saat email tidak ditemukan. */
    private const HASH_PALSU = '$2y$12$Zcb8I3ItxN3/X42kvYN/2uryGwYsvm2zEmfKBecaTDYhAjOlghQ0i';

    /** FR-AUTH-06 #5/#6 */
    private const BATAS_KIRIM_ULANG = 5;

    private const ATURAN_EMAIL = 'required|string|email|max:255';

    private const PESAN_TAUTAN_VERIFIKASI_TIDAK_VALID = 'Tautan verifikasi tidak valid';

    private const PESAN_TAUTAN_RESET_TIDAK_VALID = 'Link reset tidak valid atau sudah dipakai';

    /** FR-AUTH-02 #1 */
    public function register(Request $request)
    {
        $this->normalisasiEmail($request);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => self::ATURAN_EMAIL.'|unique:users',
            'no_hp' => ['nullable', new NomorTelepon],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'] ?? null,
            'password' => $data['password'],
            'role' => 'user',
            'is_aktif' => true,
        ]);

        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Cek email Anda',
            'email' => $user->email,
        ], 201);
    }

    /** FR-AUTH-06 #2-#4 */
    public function verify(Request $request, string $id, string $hash)
    {
        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->tautanVerifikasiTidakValid();
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')->with('status', 'Email sudah diverifikasi, silakan login');
        }

        $token = (string) $request->query('token', '');

        if (! $user->email_verification_token || ! hash_equals($user->email_verification_token, hash('sha256', $token))) {
            return $this->tautanVerifikasiTidakValid();
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_token' => null,
        ])->save();

        return redirect()->route('login')->with('status', 'Email berhasil diverifikasi, silakan login');
    }

    /** S-AUTH-01: halaman Cek Email Anda (storefront). */
    public function notice()
    {
        return view('storefront.auth.verify-email');
    }

    /** FR-AUTH-06 #5/#6: balasan selalu generik agar email terdaftar tidak terbuka. */
    public function resend(Request $request)
    {
        $this->normalisasiEmail($request);

        $data = $request->validate([
            'email' => self::ATURAN_EMAIL,
        ]);

        $key = 'kirim-verifikasi:'.$data['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::BATAS_KIRIM_ULANG)) {
            return $this->terlaluBanyak();
        }

        RateLimiter::hit($key, self::JENDELA_KUNCI_DETIK);

        $user = User::where('email', $data['email'])->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            defer(fn () => $user->sendEmailVerificationNotification());
        }

        return response()->json([
            'message' => 'Jika email terdaftar dan belum diverifikasi, tautan verifikasi sudah dikirim',
        ]);
    }

    /** S-AUTH-01: halaman Login User (storefront, split hero). */
    public function showLogin(Request $request)
    {
        $this->simpanTujuanDariParameter($request);

        return view('storefront.auth.login', $this->dataSesiBerakhir($request));
    }

    /** S-AUTH-01: halaman Login Admin (polos, topbar gelap, kartu tengah). */
    public function showAdminLogin(Request $request)
    {
        return view('admin.auth.login', $this->dataSesiBerakhir($request));
    }

    /**
     * S-LINTAS 22 / FR-AUTH-01 #5: bila penanda sesi ada, tampilkan pesan
     * sesi berakhir beserta tautan kembali ke halaman sebelumnya hanya kalau
     * tujuannya aman. Penanda lalu dihapus agar pesan tidak muncul berulang.
     */
    private function dataSesiBerakhir(Request $request): array
    {
        $sesiBerakhir = PenandaSesi::ada($request);
        $tujuanKembali = null;

        if ($sesiBerakhir) {
            $tujuanKembali = TujuanAman::aman($request->session()->get('url.intended'));
            PenandaSesi::lupakan();
        }

        return [
            'sesiBerakhir' => $sesiBerakhir,
            'tujuanKembali' => $tujuanKembali,
        ];
    }

    /**
     * S-KTLG-02: Guest yang menekan CTA membawa return URL lewat `?redirect=`.
     * Hanya path relatif atau host aplikasi sendiri yang disimpan, supaya tidak
     * menjadi open redirect; pemeriksaan host tetap diulang di tujuanSetelahLogin().
     */
    private function simpanTujuanDariParameter(Request $request): void
    {
        $tujuan = $request->query('redirect');

        if (! is_string($tujuan) || $tujuan === '') {
            return;
        }

        $relatif = str_starts_with($tujuan, '/') && ! str_starts_with($tujuan, '//');
        $hostTujuan = parse_url($tujuan, PHP_URL_HOST);
        $hostAplikasi = parse_url((string) config('app.url'), PHP_URL_HOST);
        $hostSama = $hostTujuan !== null && $hostAplikasi !== null && $hostTujuan === $hostAplikasi;

        if ($relatif) {
            $request->session()->put('url.intended', url($tujuan));

            return;
        }

        if ($hostSama) {
            $request->session()->put('url.intended', $tujuan);
        }
    }

    /** S-AUTH-01: halaman Register (storefront, split hero). */
    public function showRegister()
    {
        return view('storefront.auth.register');
    }

    /** FR-AUTH-01 #2/#3/#6, FR-AUTH-03 #1-#4: kredensial salah, email tidak terdaftar, dan akun nonaktif dijawab sama. */
    public function login(Request $request)
    {
        $this->normalisasiEmail($request);

        $data = $request->validate([
            'email' => self::ATURAN_EMAIL,
            'password' => 'required|string',
        ], [
            'email.required' => 'Email dan password wajib diisi',
            'password.required' => 'Password wajib diisi',
        ]);

        $kunciAkun = 'login-akun:'.$data['email'];
        $kunciIp = 'login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunciAkun, self::BATAS_GAGAL_PER_AKUN)
            || RateLimiter::tooManyAttempts($kunciIp, self::BATAS_GAGAL_PER_IP)) {
            return $this->terlaluBanyak();
        }

        $user = User::where('email', $data['email'])->first();

        // Hash tetap diperiksa saat email tidak ditemukan, agar waktu respons tidak membocorkan email mana yang terdaftar.
        $hash = $user?->password ?? self::HASH_PALSU;
        $cocok = Hash::check($data['password'], $hash);

        $kredensialSalah = ! $user || ! $cocok;

        if ($kredensialSalah || ! $user->is_aktif) {
            RateLimiter::hit($kunciAkun, self::JENDELA_KUNCI_DETIK);
            RateLimiter::hit($kunciIp, self::JENDELA_KUNCI_DETIK);

            return response()->json([
                'message' => 'Email atau password salah',
            ], 422);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Silakan verifikasi email Anda terlebih dahulu',
                'can_resend_verification' => true,
            ], 403);
        }

        Auth::login($user);
        $request->session()->regenerate();
        PenandaSesi::ingat();

        // Hanya hitungan akun yang dibersihkan; hitungan IP dibiarkan agar penyerang tidak mereset jatahnya dengan login ke akun sendiri.
        RateLimiter::clear($kunciAkun);

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user->only(['id', 'name', 'email', 'role']),
            'redirect' => $this->tujuanSetelahLogin($request, $user),
        ]);
    }

    /** FR-AUTH-01 #5, FR-AUTH-03 */
    public function logout(Request $request)
    {
        Auth::logout();
        PenandaSesi::lupakan();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout berhasil',
        ]);
    }

    /** FR-AUTH-04 #1/#2 */
    /** S-AUTH-01: halaman Lupa Password (storefront). */
    public function showForgot()
    {
        return view('storefront.auth.forgot-password');
    }

    public function forgotPassword(Request $request)
    {
        $this->normalisasiEmail($request);

        $data = $request->validate([
            'email' => self::ATURAN_EMAIL,
        ]);

        $user = User::where('email', $data['email'])->first();

        // Keputusan produk: email tidak terdaftar dijawab jelas, bukan pesan generik.
        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email tidak ditemukan',
            ]);
        }

        // Dikirim setelah respons supaya halaman tidak menunggu proses SMTP.
        defer(function () use ($user) {
            $token = Password::createToken($user);

            Mail::to($user->email)->send(new ResetPasswordMail($user, $token));
        });

        return response()->json([
            'message' => 'Tautan reset password telah dikirim ke email Anda',
        ]);
    }

    /** FR-AUTH-04 #3; S-AUTH-01: halaman Atur Ulang Password (storefront). */
    public function showReset(Request $request, string $token)
    {
        return view('storefront.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /** FR-AUTH-04 #3-#5: kedaluwarsa diperiksa lebih dulu agar bisa dibedakan dari token tak dikenal. */
    public function resetPassword(Request $request)
    {
        $this->normalisasiEmail($request);

        $data = $request->validate([
            'token' => 'required|string',
            'email' => self::ATURAN_EMAIL,
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'Password baru wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sesuai',
        ]);

        $tabel = config('auth.passwords.users.table');
        $record = DB::table($tabel)->where('email', $data['email'])->first();

        if (! $record) {
            return $this->tautanResetTidakValid();
        }

        $kedaluwarsa = Carbon::parse($record->created_at)
            ->addMinutes(config('auth.passwords.users.expire'))
            ->isPast();

        if ($kedaluwarsa) {
            DB::table($tabel)->where('email', $data['email'])->delete();

            return response()->json([
                'message' => 'Link reset sudah kedaluwarsa, silakan minta ulang',
            ], 422);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return $this->tautanResetTidakValid();
        }

        return $this->keLogin('Password berhasil diubah, silakan login');
    }

    private function terlaluBanyak(): JsonResponse
    {
        return response()->json(['message' => BatasPermintaan::PESAN], 429);
    }

    /** Hash email salah dan token salah dijawab sama persis. */
    private function tautanVerifikasiTidakValid(): RedirectResponse
    {
        return redirect()->route('login')->with('error', self::PESAN_TAUTAN_VERIFIKASI_TIDAK_VALID);
    }

    /** Token tidak dikenal dan token sudah dipakai dijawab sama. */
    private function tautanResetTidakValid(): JsonResponse
    {
        return response()->json(['message' => self::PESAN_TAUTAN_RESET_TIDAK_VALID], 422);
    }

    private function keLogin(string $pesan): JsonResponse
    {
        return response()->json([
            'message' => $pesan,
            'redirect' => url('/login'),
        ]);
    }

    /** Email tidak membedakan huruf besar/kecil, jadi disamakan sebelum validasi. */
    private function normalisasiEmail(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }

    /**
     * FR-AUTH-01 #5, FR-AUTH-03 #2: host di luar APP_URL diabaikan agar login
     * tidak jadi open redirect. Tanpa intended URL, tujuan mengikuti role:
     * Admin Ecommerce ke dashboard ecommerce, Admin SCM ke dashboard SCM,
     * user ke storefront.
     */
    private function tujuanSetelahLogin(Request $request, User $user): string
    {
        $tujuanBawaan = HalamanUtama::untuk($user);
        $tujuan = (string) $request->session()->pull('url.intended', $tujuanBawaan);

        return TujuanAman::aman($tujuan) ?? $tujuanBawaan;
    }
}
