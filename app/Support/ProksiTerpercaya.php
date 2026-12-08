<?php

namespace App\Support;

/**
 * NFR-SEC-02: seluruh lalu lintas memakai HTTPS. TLS hampir selalu diputus di
 * reverse proxy atau tunnel (Nginx, ngrok, cloudflared), sehingga Laravel hanya
 * melihat permintaan `http`. Tanpa daftar proxy tepercaya, `route()` menghasilkan
 * `http://` dan cookie `Secure` tidak pernah terkirim — gejalanya "login berhasil
 * tetapi kembali ke halaman login".
 *
 * Daftar ini sengaja tidak memakai `*`: percaya pada semua alamat membuat siapa
 * pun yang bisa menghubungi server langsung dapat memalsukan `X-Forwarded-*`.
 */
final class ProksiTerpercaya
{
    /** Proxy yang berjalan di mesin yang sama: Nginx lokal, ngrok, cloudflared. */
    private const LOKAL = ['127.0.0.1', '::1'];

    /**
     * @return array<int, string>
     */
    public static function daftar(): array
    {
        $tambahan = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));

        return array_values(array_unique([...self::LOKAL, ...$tambahan]));
    }
}
