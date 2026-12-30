<?php

use App\Http\Middleware\Auth\EnsureUserHasRole;
use App\Http\Middleware\Auth\EnsureUserIsActive;
use App\Support\BatasPermintaan;
use App\Support\HalamanUtama;
use App\Support\PenandaSesi;
use App\Support\ProksiTerpercaya;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Modul SRS dipisah per file. Middleware `web` ditulis eksplisit di
        // sini karena group itu hanya otomatis untuk routes/web.php.
        then: function () {
            Route::middleware('web')->group(base_path('routes/auth.php'));
            Route::middleware('web')->group(base_path('routes/profil.php'));
            Route::middleware('web')->group(base_path('routes/produk.php'));
            Route::middleware('web')->group(base_path('routes/desain.php'));
            Route::middleware('web')->group(base_path('routes/katalog.php'));
            Route::middleware('web')->group(base_path('routes/keranjang.php'));
            Route::middleware('web')->group(base_path('routes/checkout.php'));
            Route::middleware('web')->group(base_path('routes/pembayaran.php'));
            Route::middleware('web')->group(base_path('routes/pesanan.php'));
            Route::middleware('web')->group(base_path('routes/dashboard.php'));
            Route::middleware('web')->group(base_path('routes/notifikasi.php'));
            Route::middleware('web')->group(base_path('routes/scm.php'));
            // Webhook gateway: tanpa `web` (tanpa sesi/CSRF), diverifikasi tanda tangan.
            Route::group([], base_path('routes/notifikasi-pembayaran.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // FR-AUTH-04: memutus sesi lain saat password berubah. SessionGuard
        // menyimpan hash password di sesi saat login; middleware ini
        // membandingkannya dengan hash terbaru pada setiap request.
        $middleware->web(append: [
            AuthenticateSession::class,
        ]);

        $middleware->alias([
            // FR-AUTH-01 #7: `role:admin_ecommerce` dan sejenisnya.
            'role' => EnsureUserHasRole::class,
            // FR-AUTH-01: `active` menolak sesi milik akun yang dinonaktifkan.
            'active' => EnsureUserIsActive::class,
        ]);

        // NFR-SEC-02: TLS diputus di reverse proxy/tunnel, jadi header
        // `X-Forwarded-Proto` dari proxy tepercaya harus dipercaya. Tanpa ini
        // setiap tautan kembali ke `http://` dan cookie `Secure` hilang.
        $middleware->trustProxies(at: ProksiTerpercaya::daftar());

        // S-AUTH-01: akun yang sudah login dan membuka halaman guest
        // (login/register) diarahkan ke halaman utama sesuai role-nya.
        RedirectIfAuthenticated::redirectUsing(
            fn (Request $request) => HalamanUtama::untuk($request->user()),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // S-LINTAS 22 / FR-AUTH-01 #5: browser yang membawa penanda sesi
        // tetapi sudah tidak terautentikasi berarti sesinya habis. Arahkan ke
        // login sesuai area (admin ke /admin/login) dengan menyimpan intended
        // URL; kontrak JSON 401 dibiarkan memakai handler bawaan.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || ! PenandaSesi::ada($request)) {
                return null;
            }

            $tujuan = $request->is('admin', 'admin/*')
                ? route('admin.login')
                : route('login');

            return redirect()->guest($tujuan);
        });

        // Tautan bertanda tangan ditolak sebelum controller berjalan. Tanpa
        // handler ini Laravel membalas halaman HTML 403, bukan JSON.
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            $expires = (int) $request->query('expires', 0);
            $kedaluwarsa = $expires > 0 && $expires < now()->getTimestamp();
            $pesan = $kedaluwarsa
                ? 'Tautan verifikasi sudah kedaluwarsa'
                : 'Tautan verifikasi tidak valid';

            // Tautan verifikasi dibuka langsung dari email di browser: arahkan
            // ke halaman Login dengan pesan, bukan JSON mentah.
            if ($request->routeIs('verification.verify')) {
                return redirect()->route('login')->with('error', $pesan);
            }

            if ($kedaluwarsa) {
                return response()->json([
                    'message' => $pesan,
                    'can_resend' => true,
                ], 403);
            }

            return response()->json(['message' => $pesan], 403);
        });

        // NFR-LOC-01: middleware `throttle` melempar pesan Inggris
        // ("Too Many Attempts.") tanpa sisa waktu tunggu. Diterjemahkan di satu
        // tempat ini supaya semua route yang dibatasi bicara sama.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $headers = $e->getHeaders();

            return BatasPermintaan::respons((int) ($headers['Retry-After'] ?? 0), $headers);
        });
    })->create();
