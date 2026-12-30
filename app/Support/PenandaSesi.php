<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * S-LINTAS 22 / FR-AUTH-01 #5: penanda sesi berakhir.
 *
 * Sesi Laravel berumur 24 jam tanpa aktivitas dan cookie sesinya ikut hilang
 * saat kedaluwarsa. Cookie penanda ini berumur lebih panjang dan hanya berisi
 * `1`, supaya permintaan berikutnya yang tiba sebagai tamu bisa dibedakan
 * antara tamu baru dan pengguna yang sesinya baru habis. Penanda dihapus saat
 * logout atau setelah pesan sesi berakhir ditampilkan di halaman login.
 */
final class PenandaSesi
{
    public const COOKIE = 'nichibag-sesi-aktif';

    public const UMUR_MENIT = 60 * 24 * 30;

    public const PESAN = 'Sesi Anda telah berakhir, silakan login kembali';

    public static function ada(Request $request): bool
    {
        return $request->cookie(self::COOKIE) === '1';
    }

    public static function ingat(): void
    {
        Cookie::queue(self::COOKIE, '1', self::UMUR_MENIT);
    }

    public static function lupakan(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }
}
