<?php

namespace App\Support;

/**
 * CMP-07: satu sumber label, ikon, dan warna chip status untuk domain status
 * SRS (pesanan, pembayaran, desain, stok). Label memakai ejaan Lampiran A
 * apa adanya; warna dan ikon mengikuti tabel CMP-07.
 */
final class LabelStatus
{
    /** @var array<string, array{label: string, ikon: string, warna: string}> */
    public const PESANAN = [
        'menunggu_validasi' => ['label' => 'Menunggu Validasi', 'ikon' => 'clock', 'warna' => 'info'],
        'menunggu_revisi_desain' => ['label' => 'Menunggu Revisi Desain', 'ikon' => 'clock', 'warna' => 'info'],
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'ikon' => 'clock', 'warna' => 'warning'],
        'diproses' => ['label' => 'Diproses', 'ikon' => 'package', 'warna' => 'info'],
        'sedang_dicetak' => ['label' => 'Sedang Dicetak', 'ikon' => 'package', 'warna' => 'info'],
        'siap_kirim' => ['label' => 'Siap Kirim', 'ikon' => 'package', 'warna' => 'info'],
        'dikirim' => ['label' => 'Dikirim', 'ikon' => 'truck', 'warna' => 'info'],
        'selesai' => ['label' => 'Selesai', 'ikon' => 'circle-check', 'warna' => 'success'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'ikon' => 'x', 'warna' => 'muted'],
    ];

    /** @var array<string, array{label: string, ikon: string, warna: string}> */
    public const PEMBAYARAN = [
        'belum_dibayar' => ['label' => 'Belum Dibayar', 'ikon' => 'clock', 'warna' => 'warning'],
        'lunas' => ['label' => 'Lunas', 'ikon' => 'circle-check', 'warna' => 'success'],
        'gagal' => ['label' => 'Gagal', 'ikon' => 'circle-x', 'warna' => 'danger'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'ikon' => 'circle-x', 'warna' => 'danger'],
        'dikembalikan' => ['label' => 'Dikembalikan', 'ikon' => 'refresh-cw', 'warna' => 'info'],
    ];

    /** @var array<string, array{label: string, ikon: string, warna: string}> */
    public const DESAIN = [
        'draft' => ['label' => 'Draft', 'ikon' => 'pencil', 'warna' => 'info'],
        'tidak_ada' => ['label' => 'Tidak Ada', 'ikon' => 'minus', 'warna' => 'muted'],
        'menunggu_validasi' => ['label' => 'Menunggu Validasi', 'ikon' => 'clock', 'warna' => 'info'],
        'disetujui' => ['label' => 'Disetujui', 'ikon' => 'circle-check', 'warna' => 'success'],
        'perlu_revisi' => ['label' => 'Perlu Revisi', 'ikon' => 'message-circle', 'warna' => 'warning'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'ikon' => 'circle-x', 'warna' => 'danger'],
    ];

    /** @var array<string, array{label: string, ikon: string, warna: string}> */
    public const STOK = [
        'aman' => ['label' => 'Aman', 'ikon' => 'circle-check', 'warna' => 'success'],
        'menipis' => ['label' => 'Menipis', 'ikon' => 'triangle-alert', 'warna' => 'warning'],
        'habis' => ['label' => 'Habis', 'ikon' => 'circle-x', 'warna' => 'danger'],
    ];

    /** @var array<string, array{label: string, ikon: string, warna: string}> */
    public const PO = [
        'dibuat' => ['label' => 'Dibuat', 'ikon' => 'clock', 'warna' => 'info'],
        'dikirim' => ['label' => 'Dikirim', 'ikon' => 'send', 'warna' => 'info'],
        'diproses_distributor' => ['label' => 'Diproses Distributor', 'ikon' => 'package', 'warna' => 'info'],
        'selesai' => ['label' => 'Selesai', 'ikon' => 'circle-check', 'warna' => 'success'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'ikon' => 'x', 'warna' => 'muted'],
    ];

    /**
     * @return array{label: string, ikon: string, warna: string}
     */
    public static function po(string $status): array
    {
        return self::PO[$status] ?? ['label' => $status, 'ikon' => 'clock', 'warna' => 'muted'];
    }

    /**
     * @return array{label: string, ikon: string, warna: string}
     */
    public static function pesanan(string $status): array
    {
        return self::PESANAN[$status] ?? ['label' => $status, 'ikon' => 'clock', 'warna' => 'muted'];
    }

    /**
     * @return array{label: string, ikon: string, warna: string}
     */
    public static function pembayaran(string $status): array
    {
        return self::PEMBAYARAN[$status] ?? ['label' => $status, 'ikon' => 'clock', 'warna' => 'muted'];
    }

    /**
     * @return array{label: string, ikon: string, warna: string}
     */
    public static function desain(string $status): array
    {
        return self::DESAIN[$status] ?? ['label' => $status, 'ikon' => 'clock', 'warna' => 'muted'];
    }

    /**
     * @return array{label: string, ikon: string, warna: string}
     */
    public static function stok(string $status): array
    {
        return self::STOK[$status] ?? ['label' => $status, 'ikon' => 'circle-alert', 'warna' => 'muted'];
    }

    /**
     * FR-ORDR-01 #1: filter hanya berisi status pesanan (Lampiran B), bukan
     * status desain.
     *
     * @return array<string, string>
     */
    public static function filterPesanan(): array
    {
        return array_map(fn (array $item): string => $item['label'], self::PESANAN);
    }
}
