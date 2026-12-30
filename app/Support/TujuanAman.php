<?php

namespace App\Support;

/**
 * S-LINTAS 22: tujuan kembali setelah login hanya boleh URL milik aplikasi
 * sendiri (skema, host, dan port sama dengan APP_URL) atau path relatif, agar
 * tidak menjadi open redirect maupun tautan ke scheme berbahaya.
 */
final class TujuanAman
{
    public static function aman(?string $tujuan): ?string
    {
        if (! is_string($tujuan)) {
            return null;
        }

        $tujuan = trim($tujuan);

        if ($tujuan === '' || str_contains($tujuan, '\\') || preg_match('/[\x00-\x1F\x7F]/', $tujuan) === 1) {
            return null;
        }

        if (str_starts_with($tujuan, '/')) {
            return str_starts_with($tujuan, '//') ? null : $tujuan;
        }

        $bagian = parse_url($tujuan);
        $aplikasi = parse_url((string) config('app.url'));

        if (! is_array($bagian) || ! is_array($aplikasi)) {
            return null;
        }

        $skema = strtolower((string) ($bagian['scheme'] ?? ''));
        $host = strtolower((string) ($bagian['host'] ?? ''));
        $skemaAplikasi = strtolower((string) ($aplikasi['scheme'] ?? ''));
        $hostAplikasi = strtolower((string) ($aplikasi['host'] ?? ''));

        if (! in_array($skema, ['http', 'https'], true) || $host === '' || $hostAplikasi === '') {
            return null;
        }

        if ($skema !== $skemaAplikasi || $host !== $hostAplikasi) {
            return null;
        }

        $port = $bagian['port'] ?? ($skema === 'https' ? 443 : 80);
        $portAplikasi = $aplikasi['port'] ?? ($skemaAplikasi === 'https' ? 443 : 80);

        if ($port !== $portAplikasi) {
            return null;
        }

        return $tujuan;
    }
}
