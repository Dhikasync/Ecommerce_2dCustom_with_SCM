<?php

/**
 * NFR-AVL-01, NFR-SAF-05, DP-05: cadangan harian database dan berkas penting
 * (hasil desain, gambar produk, template) dengan retensi minimal 7 hari.
 *
 * Folder cadangan sengaja bisa dipindah lewat `.env`, karena cadangan yang
 * berada di disk yang sama dengan aplikasi ikut hilang saat disk itu rusak.
 */
return [

    // Tempat semua berkas cadangan. Bila diisi jalur relatif, dihitung dari
    // `storage_path()`, supaya `.env` cukup menyebut "backup" atau "backup/nas".
    'folder' => env('BACKUP_FOLDER', storage_path('app/backup')),

    // Lama berkas cadangan disimpan, dalam hari. Dokumen menetapkan minimal 7.
    'retensi_hari' => (int) env('BACKUP_RETENSI_HARI', 7),

    // Biner `pg_dump`. Diisi jalur penuh bila tidak ada di PATH server.
    'pg_dump' => env('BACKUP_PG_DUMP', 'pg_dump'),

];
