<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * FR-DASH-01 #3: periode ringkasan penjualan Dashboard Admin Ecommerce.
 * Pilihan dokumen: hari ini, 7 hari, 30 hari, atau rentang tanggal.
 * rentang "7 hari" dan "30 hari" dihitung termasuk hari ini, misalnya
 * 30 hari pada 16 Des dimulai 17 Nov.
 */
final class PeriodePenjualan
{
    public const PILIHAN = [
        'hari_ini' => 'Hari Ini',
        '7_hari' => '7 Hari Terakhir',
        '30_hari' => '30 Hari Terakhir',
        'rentang' => 'Rentang Tanggal',
    ];

    /** Bawaan 30 hari supaya ringkasan langsung berguna tanpa parameter URL. */
    public const BAWAAN = '30_hari';

    /**
     * Aturan validasi parameter URL, dipakai juga oleh daftar terfilter yang
     * ditautkan dari kartu ringkasan supaya parameter tidak berbeda.
     *
     * @return array<string, mixed>
     */
    public static function aturanValidasi(): array
    {
        return [
            'periode' => ['nullable', 'string', Rule::in(array_keys(self::PILIHAN))],
            'dari' => ['nullable', 'required_if:periode,rentang', 'required_with:sampai', 'date'],
            'sampai' => ['nullable', 'required_if:periode,rentang', 'required_with:dari', 'date', 'after_or_equal:dari'],
        ];
    }

    /**
     * @return array{jenis: string, label: string, dari: Carbon, sampai: Carbon}
     */
    public static function dariRequest(Request $request): array
    {
        /** @var array{periode?: ?string, dari?: ?string, sampai?: ?string} $data */
        $data = $request->validate(self::aturanValidasi());

        return self::tentukan($data);
    }

    /**
     * @param  array{periode?: ?string, dari?: ?string, sampai?: ?string}  $data
     * @return array{jenis: string, label: string, dari: Carbon, sampai: Carbon}
     */
    public static function tentukan(array $data): array
    {
        $adaTanggal = filled($data['dari'] ?? null) || filled($data['sampai'] ?? null);
        $jenis = $adaTanggal ? 'rentang' : (($data['periode'] ?? null) ?: self::BAWAAN);

        if ($jenis === 'rentang') {
            $dari = Carbon::parse($data['dari'])->startOfDay();
            $sampai = Carbon::parse($data['sampai'])->endOfDay();
        } elseif ($jenis === 'hari_ini') {
            $dari = now()->startOfDay();
            $sampai = now()->endOfDay();
        } elseif ($jenis === '7_hari') {
            $dari = now()->subDays(6)->startOfDay();
            $sampai = now()->endOfDay();
        } else {
            // 30_hari: 30 hari kalender termasuk hari ini.
            $dari = now()->subDays(29)->startOfDay();
            $sampai = now()->endOfDay();
        }

        return [
            'jenis' => $jenis,
            'label' => self::PILIHAN[$jenis],
            'dari' => $dari,
            'sampai' => $sampai,
        ];
    }
}
