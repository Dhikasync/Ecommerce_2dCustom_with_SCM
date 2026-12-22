<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * CMP-17: hitung mundur batas bayar. Tenggat selalu ditentukan server (WIB);
 * sisi klien hanya memperbarui angka tiap detik. Status mengikuti
 * COMPONENT-SPECIFICATION.md: normal (> 1 jam), mendesak (< 1 jam), kedaluwarsa.
 */
final class HitungMundurPembayaran
{
    /**
     * @return array{
     *     status: string,
     *     label: string,
     *     sisa: string|null,
     *     tenggat: string,
     *     ikon: string
     * }
     */
    public static function untuk(?string $iso): array
    {
        $sekarang = now();

        if ($iso === null || $iso === '') {
            return [
                'status' => 'kedaluwarsa',
                'label' => 'Waktu habis',
                'sisa' => null,
                'tenggat' => '',
                'ikon' => 'circle-x',
            ];
        }

        $tenggat = Carbon::parse($iso)->timezone('Asia/Jakarta');
        $detik = $tenggat->getTimestamp() - $sekarang->getTimestamp();

        $tenggatTeks = 'Berakhir '
            .$tenggat->locale('id')->translatedFormat('j F Y, H:i')
            .' WIB';

        if ($detik <= 0) {
            return [
                'status' => 'kedaluwarsa',
                'label' => 'Waktu habis',
                'sisa' => null,
                'tenggat' => $tenggatTeks,
                'ikon' => 'circle-x',
            ];
        }

        $mendesak = $detik < 3600;

        return [
            'status' => $mendesak ? 'mendesak' : 'normal',
            'label' => 'Sisa waktu pembayaran:',
            'sisa' => self::formatSisa($detik),
            'tenggat' => $tenggatTeks,
            'ikon' => $mendesak ? 'triangle-alert' : 'clock',
        ];
    }

    private static function formatSisa(int $detik): string
    {
        $hari = intdiv($detik, 86400);
        $sisaHari = $detik % 86400;
        $jam = intdiv($sisaHari, 3600);
        $menit = intdiv($sisaHari % 3600, 60);
        $sisaDetik = $sisaHari % 60;

        $hms = sprintf('%02d:%02d:%02d', $jam, $menit, $sisaDetik);

        // CMP-17: tenggat > 24 jam wajib menampilkan hari, bukan hanya jam.
        return $hari > 0 ? $hari.' hari '.$hms : $hms;
    }
}
