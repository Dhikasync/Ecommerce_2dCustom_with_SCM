<?php

namespace App\Services\Audit;

use App\Models\AuditLog;

/**
 * NFR-SEC-07: aksi sensitif Admin dicatat dengan pelaku, waktu, dan
 * perubahan. Satu pintu supaya bentuk `data_lama`/`data_baru` sama untuk
 * semua aksi (penyesuaian stok, perubahan harga, persetujuan pembatalan).
 */
class JejakAudit
{
    /**
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     */
    public function catat(
        int $userId,
        string $aksi,
        string $entitas,
        int $entitasId,
        array $lama,
        array $baru,
    ): void {
        AuditLog::create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'data_lama' => $lama,
            'data_baru' => $baru,
        ]);
    }
}
