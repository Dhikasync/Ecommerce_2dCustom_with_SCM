<?php

use App\Http\Controllers\Pembayaran\PembayaranController;
use App\Http\Controllers\Pembayaran\RiwayatPembayaranController;
use Illuminate\Support\Facades\Route;

/*
 * FR-PAYM-01: pembayaran hanya lewat payment gateway (SI-01).
 * FR-PAYM-04: riwayat transaksi dan bukti bayar milik User.
 */

Route::middleware(['auth', 'active'])->group(function () {
    // FR-PAYM-04 #1: daftar transaksi pembayaran milik User.
    Route::get('/riwayat-pembayaran', [RiwayatPembayaranController::class, 'index'])
        ->name('riwayat-pembayaran.index');

    // FR-PAYM-04 #3: unduh bukti bayar untuk transaksi Lunas.
    Route::get('/riwayat-pembayaran/{id}/bukti', [RiwayatPembayaranController::class, 'bukti'])
        ->whereNumber('id')
        ->name('riwayat-pembayaran.bukti');

    // FR-PAYM-01 #1, UC-31: buat/reuse transaksi Snap untuk pesanan produk jadi.
    // Tiap permintaan bisa memanggil Midtrans, jadi dibatasi per User.
    Route::post('/pesanan/{nomor}/pembayaran', [PembayaranController::class, 'buat'])
        ->middleware('throttle:10,1,pembayaran-buat')
        ->name('pembayaran.buat');

    // FR-PAYM-01 #5, UC-33: tiap pemeriksaan memanggil gateway, jadi dibatasi.
    Route::post('/pesanan/{nomor}/pembayaran/cek', [PembayaranController::class, 'cek'])
        ->middleware('throttle:6,1,pembayaran-cek')
        ->name('pembayaran.cek');
});
