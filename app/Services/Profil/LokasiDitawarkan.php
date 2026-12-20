<?php

namespace App\Services\Profil;

use Illuminate\Support\Facades\Cache;

/** FR-PROF-01 #4/#5: lokasi harus berasal dari pencarian; disimpan di cache karena SRS tidak punya tabel lokasi. */
class LokasiDitawarkan
{
    /** Dokumen tidak mengatur masanya; 24 jam cukup untuk satu sesi pengisian alamat. */
    private const MASA_BERLAKU_DETIK = 24 * 60 * 60;

    private const AWALAN = 'lokasi-ditawarkan:';

    /**
     * @param  list<array{kode_lokasi: string, label_lokasi: string}>  $lokasi
     */
    public function catat(array $lokasi): void
    {
        foreach ($lokasi as $item) {
            Cache::put(
                self::AWALAN.$item['kode_lokasi'],
                $item['label_lokasi'],
                self::MASA_BERLAKU_DETIK,
            );
        }
    }

    /** Null bila kode tidak pernah ditawarkan atau tawarannya sudah kedaluwarsa. */
    public function label(string $kodeLokasi): ?string
    {
        $label = Cache::get(self::AWALAN.$kodeLokasi);

        return is_string($label) ? $label : null;
    }
}
