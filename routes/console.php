<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// FR-SYS-01 #1: batas bayar 24 jam (FR-PAYM-01 #4, FR-PAYM-02 #3). Tiap menit
// karena `kadaluwarsa_pada` berpresisi detik; query memakai index kolom itu.
Schedule::command('orders:kedaluwarsa')->everyMinute()->withoutOverlapping();

// FR-SYS-01 #2 (WAJIB): masa revisi 3 hari kalender (FR-CDSN-05 #8).
Schedule::command('orders:revisi-kedaluwarsa')->everyMinute()->withoutOverlapping();

// FR-SYS-01 #5: konfirmasi otomatis 3 hari kalender sejak paket terkirim
// (FR-ORDR-04 #4). Tiap menit supaya pesanan selesai tepat setelah batasnya.
Schedule::command('orders:selesai-otomatis')->everyMinute()->withoutOverlapping();

// FR-SYS-01 #3: pengingat masa revisi desain tersisa satu hari kalender.
Schedule::command('desain:pengingat-revisi')->everyMinute()->withoutOverlapping();

// FR-SYS-01 #4 + FR-CDSN-05 #10: validasi desain lewat dua hari kerja.
Schedule::command('desain:validasi-terlambat')->everyMinute()->withoutOverlapping();

// FR-SYS-01 #6 + FR-SCM-02 #4: pengingat stok menipis berulang tiap 24 jam.
Schedule::command('stok:pengingat-menipis')->everyMinute()->withoutOverlapping();

// NFR-AVL-01 (OPSIONAL) + NFR-SAF-05: cadangan harian database dan berkas
// penting, retensi minimal 7 hari. Dini hari dipilih supaya `pg_dump` tidak
// berebut dengan pemakaian toko; `withoutOverlapping` menjaga dua proses
// `pg_dump` tidak menulis berkas yang sama saat cadangan kemarin belum selesai.
Schedule::command('backup:harian')->dailyAt('01:00')->withoutOverlapping();
