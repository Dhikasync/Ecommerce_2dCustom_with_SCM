<?php

namespace App\Support;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Notification as Notifikasi;
use App\Models\Order;

/**
 * Tampilan daftar notifikasi lintas peran (SCREEN-SPECIFICATION.md bagian 22).
 * Tabel `notifications` tidak menyimpan tautan, jadi tujuan diturunkan dari
 * peran + `tipe` + isi pesan yang memang ditulis pengirim notifikasi.
 */
final class TampilanNotifikasi
{
    private const IKON = [
        'sukses' => 'circle-check',
        'peringatan' => 'triangle-alert',
        'info' => 'info',
    ];

    /** `sukses` circle-check, `peringatan` triangle-alert, `info` info. */
    public static function jenis(Notifikasi $notifikasi): string
    {
        $judul = mb_strtolower((string) $notifikasi->judul);

        if (str_contains($judul, 'diterima')
            || str_contains($judul, 'selesai')
            || str_contains($judul, 'disetujui')) {
            return 'sukses';
        }

        $tipePeringatan = [
            'pengingat_revisi_desain',
            'pengingat_stok_habis',
            'pengingat_stok_menipis',
            'stok_habis',
            'validasi_terlambat',
            'stok_awal',
        ];

        if (in_array($notifikasi->tipe, $tipePeringatan, true)
            || str_contains($judul, 'revisi')
            || str_contains($judul, 'gagal')
            || str_contains($judul, 'dibatalkan')
            || str_contains($judul, 'ditolak')
            || str_contains($judul, 'menipis')
            || str_contains($judul, 'habis')
            || str_contains($judul, 'terlambat')
            || str_contains($judul, 'pengingat')
            || str_contains($judul, 'ditinjau')
            || str_contains($judul, 'pembatalan')) {
            return 'peringatan';
        }

        return 'info';
    }

    public static function ikon(string $jenis): string
    {
        return self::IKON[$jenis] ?? self::IKON['info'];
    }

    /** Tautan ke layar detail yang memang tersedia untuk peran penerima. */
    public static function tautan(Notifikasi $notifikasi, User $penerima): string
    {
        if ($penerima->role === 'admin_scm') {
            return match ($notifikasi->tipe) {
                'stok_habis', 'pengingat_stok_habis' => route('admin.stok.index', ['status' => 'habis']),
                'stok_menipis', 'pengingat_stok_menipis' => route('admin.stok.index', ['status' => 'menipis']),
                default => route('admin.stok.index'),
            };
        }

        if ($penerima->role === 'admin_ecommerce') {
            if ($notifikasi->tipe === 'permohonan_pembatalan') {
                return route('admin.permohonan-pembatalan.index');
            }

            if ($notifikasi->tipe === 'validasi_terlambat') {
                if (preg_match('/desain\s+#(\d+)/i', (string) $notifikasi->pesan, $cocok)
                    && Design::query()->whereKey((int) $cocok[1])->exists()) {
                    return route('validasi.show', (int) $cocok[1]);
                }

                return route('validasi.index');
            }

            $nomor = self::nomorPesanan($notifikasi->pesan);

            if ($nomor !== null && Order::query()->where('nomor_pesanan', $nomor)->exists()) {
                return route('admin.pesanan.show', $nomor);
            }

            return route('dashboard.index');
        }

        $tautanEditor = self::tautanEditor($notifikasi->pesan);

        if ($tautanEditor !== null) {
            return $tautanEditor;
        }

        $nomor = self::nomorPesanan($notifikasi->pesan);

        if ($nomor !== null && Order::query()
            ->where('nomor_pesanan', $nomor)
            ->where('user_id', $penerima->id)
            ->exists()) {
            return route('pesanan.show', $nomor);
        }

        return route('pesanan.index');
    }

    private static function nomorPesanan(string $pesan): ?string
    {
        return preg_match('/\bINV-[A-Z0-9]+\b/', $pesan, $cocok) === 1
            ? $cocok[0]
            : null;
    }

    /** Pengirim revisi/pengingat menyertakan URL editor langsung di pesan. */
    private static function tautanEditor(string $pesan): ?string
    {
        if (preg_match('/https?:\/\/[^\s]+/', $pesan, $cocok) !== 1) {
            return null;
        }

        $url = rtrim($cocok[0], '.,;:)');
        $jalur = parse_url($url, PHP_URL_PATH);

        return is_string($jalur) && preg_match('#^/desain/editor/\d+$#', $jalur) === 1
            ? $url
            : null;
    }
}
