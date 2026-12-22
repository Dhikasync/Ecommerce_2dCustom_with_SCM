<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Aturan timeline status pesanan S-ORDR-01 (SCREEN-SPECIFICATION.md §11):
 * - Pesanan custom 6 slot, produk jadi 5 slot tanpa `Validasi Desain`.
 * - Slot ke-4 selalu bernama `Produksi`.
 * - Chip hanya pada langkah berjalan dan hanya bila teks status SRS berbeda
 *   dari nama langkah.
 * - Sub-teks: lewat = tanggal+jam WIB peristiwa, berjalan = tanggal mulai /
 *   `Batas bayar ... WIB` / `Sedang berlangsung`, belum = `Belum berlangsung`.
 * - SLA hanya pada slot `Produksi` untuk produk custom.
 */
final class TimelinePesanan
{
    /**
     * @param  array<string, mixed>  $data  hasil RingkasanPesanan::untukDetail()
     * @return list<array{
     *     nama: string,
     *     keadaan: string,
     *     subteks: string,
     *     chip: array{domain: string, status: string}|null,
     *     sla: string|null
     * }>
     */
    public static function langkah(Order $pesanan, array $data): array
    {
        $custom = collect($data['item'])->contains(fn (array $item): bool => (bool) ($item['is_custom'] ?? false));
        $status = (string) $data['status'];
        $riwayat = collect($data['riwayat'] ?? []);

        $slot = $custom
            ? ['Pesanan Dibuat', 'Validasi Desain', 'Pembayaran', 'Produksi', 'Dikirim', 'Selesai']
            : ['Pesanan Dibuat', 'Pembayaran', 'Produksi', 'Dikirim', 'Selesai'];

        $statusAktif = $status;
        $waktuBatal = null;

        if ($status === 'dibatalkan') {
            $batal = $riwayat->last(fn (array $baris): bool => ($baris['status_baru'] ?? null) === 'dibatalkan');
            $waktuBatal = $batal['waktu'] ?? null;
            $statusAktif = (string) ($batal['status_lama'] ?? 'menunggu_pembayaran');
        }

        $langkahAktif = match ($statusAktif) {
            'menunggu_validasi', 'menunggu_revisi_desain' => $custom
                ? array_search('Validasi Desain', $slot, true)
                : array_search('Pembayaran', $slot, true),
            'menunggu_pembayaran' => array_search('Pembayaran', $slot, true),
            'diproses', 'sedang_dicetak', 'siap_kirim' => array_search('Produksi', $slot, true),
            'dikirim' => array_search('Dikirim', $slot, true),
            'selesai' => array_search('Selesai', $slot, true),
            default => 0,
        };

        $sla = collect($data['item'])
            ->filter(fn (array $item): bool => (bool) ($item['is_custom'] ?? false))
            ->pluck('sla_hari')
            ->filter()
            ->max();

        $chipAktif = self::chipAktif($status, (string) $slot[$langkahAktif]);

        $hasil = [];

        foreach ($slot as $indeks => $nama) {
            if ($indeks < $langkahAktif) {
                $keadaan = 'lewat';
                $subteks = self::formatWaktu(self::waktuLangkah($nama, $data, $pesanan, $riwayat))
                    ?? 'Sedang berlangsung';
            } elseif ($indeks === $langkahAktif) {
                $keadaan = 'berjalan';

                if ($status === 'dibatalkan') {
                    $subteks = self::formatWaktu($waktuBatal) ?? 'Sedang berlangsung';
                } elseif ($nama === 'Pembayaran' && $status === 'menunggu_pembayaran' && ! empty($data['kadaluwarsa_pada'])) {
                    $subteks = 'Batas bayar '.self::formatWaktu($data['kadaluwarsa_pada']);
                } else {
                    $waktu = $riwayat
                        ->filter(fn (array $baris): bool => ($baris['status_baru'] ?? null) === $status)
                        ->last()['waktu'] ?? null;

                    if ($waktu === null && $status === 'dikirim') {
                        $waktu = $data['dikirim_pada'] ?? null;
                    }
                    if ($waktu === null && $status === 'selesai') {
                        $waktu = $data['selesai_pada'] ?? null;
                    }

                    $subteks = self::formatWaktu($waktu) ?? 'Sedang berlangsung';
                }
            } else {
                $keadaan = 'belum';
                $subteks = 'Belum berlangsung';
            }

            $hasil[] = [
                'nama' => $nama,
                'keadaan' => $keadaan,
                'subteks' => $subteks,
                'chip' => $keadaan === 'berjalan' ? $chipAktif : null,
                'sla' => $nama === 'Produksi' && $custom && $sla !== null
                    ? 'SLA '.$sla.' hari kerja'
                    : null,
            ];
        }

        return $hasil;
    }

    /**
     * @return array{domain: string, status: string}|null
     */
    private static function chipAktif(string $status, string $namaLangkah): ?array
    {
        if ($status === 'dibatalkan') {
            return ['domain' => 'pesanan', 'status' => 'dibatalkan'];
        }

        // Langkah Validasi Desain memakai label status desain `Perlu Revisi`
        // sesuai contoh SCREEN-SPECIFICATION.md §11.
        if ($status === 'menunggu_revisi_desain') {
            return ['domain' => 'desain', 'status' => 'perlu_revisi'];
        }

        $label = LabelStatus::pesanan($status)['label'];

        if ($label === $namaLangkah) {
            return null;
        }

        return ['domain' => 'pesanan', 'status' => $status];
    }

    /**
     * Waktu peristiwa untuk langkah yang sudah lewat.
     *
     * @param  array<string, mixed>  $data
     * @param  Collection<int, array<string, mixed>>  $riwayat
     */
    private static function waktuLangkah(string $nama, array $data, Order $pesanan, Collection $riwayat): ?string
    {
        $waktuBaru = fn (string $status): ?string => $riwayat
            ->first(fn (array $baris): bool => ($baris['status_baru'] ?? null) === $status)['waktu'] ?? null;

        return match ($nama) {
            'Pesanan Dibuat' => $data['dibuat_pada'] ?? null,
            'Validasi Desain' => $riwayat
                ->first(fn (array $baris): bool => in_array($baris['status_lama'] ?? null, ['menunggu_validasi', 'menunggu_revisi_desain'], true)
                    && ($baris['status_baru'] ?? null) === 'menunggu_pembayaran')['waktu']
                ?? $waktuBaru('menunggu_validasi'),
            'Pembayaran' => $riwayat
                ->first(fn (array $baris): bool => ($baris['status_lama'] ?? null) === 'menunggu_pembayaran'
                    && ($baris['status_baru'] ?? null) !== 'dibatalkan')['waktu']
                ?? $pesanan->latestPayment?->dibayar_pada?->toIso8601String(),
            'Produksi' => $waktuBaru('siap_kirim')
                ?? $waktuBaru('dikirim')
                ?? ($data['dikirim_pada'] ?? null),
            'Dikirim' => $data['dikirim_pada'] ?? $waktuBaru('dikirim'),
            'Selesai' => $data['selesai_pada'] ?? $waktuBaru('selesai'),
            default => null,
        };
    }

    private static function formatWaktu(?string $iso): ?string
    {
        if ($iso === null || $iso === '') {
            return null;
        }

        return Carbon::parse($iso)
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('j F Y, H:i').' WIB';
    }
}
