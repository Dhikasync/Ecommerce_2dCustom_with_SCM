<?php

use App\Http\Controllers\Notifikasi\NotifikasiController;
use Illuminate\Support\Facades\Route;

/*
 * Sisi terima notifikasi in-app. Banyak AC WAJIB berbunyi "User/Admin menerima
 * notifikasi"; bagian pengiriman sudah ada, daftar dan tanda baca ada di sini.
 * Satu tabel untuk semua peran, jadi route ini dipakai User maupun Admin.
 */

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])
        ->name('notifikasi.index');

    Route::get('/notifikasi/jumlah', [NotifikasiController::class, 'jumlah'])
        ->name('notifikasi.jumlah');

    Route::put('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])
        ->name('notifikasi.baca-semua');

    Route::put('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])
        ->whereNumber('id')
        ->name('notifikasi.baca');
});
