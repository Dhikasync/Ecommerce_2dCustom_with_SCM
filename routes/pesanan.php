<?php

use App\Http\Controllers\Desain\DesainController;
use App\Http\Controllers\Pesanan\PembatalanController;
use App\Http\Controllers\Pesanan\PermohonanPembatalanController;
use App\Http\Controllers\Pesanan\PesananController;
use App\Http\Controllers\Pesanan\ProduksiController;
use App\Http\Controllers\Pesanan\UlasanController;
use Illuminate\Support\Facades\Route;

/*
 * FR-ORDR-01, srs.md:581: User melacak status dan riwayat pesanannya. Admin
 * tidak memakai route ini; antrian Admin ada di FR-ORDR-03.
 */

Route::middleware(['auth', 'active'])->group(function () {
    // FR-ORDR-01 #1: "Pesanan Saya" dengan filter status pesanan.
    Route::get('/pesanan', [PesananController::class, 'index'])
        ->name('pesanan.index');

    // FR-ORDR-01 #2: detail terpisah per pesanan.
    Route::get('/pesanan/{nomor}', [PesananController::class, 'show'])
        ->name('pesanan.show');

    Route::post('/pesanan/{nomor}/terima', [PesananController::class, 'terima'])
        ->name('pesanan.terima');

    // FR-ORDR-02 #1: pembatalan mandiri sebelum Lunas.
    Route::post('/pesanan/{nomor}/batalkan', [PembatalanController::class, 'batalkan'])
        ->name('pesanan.batalkan');

    // FR-ORDR-02 #2: permohonan pembatalan setelah Lunas.
    Route::post('/pesanan/{nomor}/permohonan-pembatalan', [PembatalanController::class, 'ajukan'])
        ->name('pesanan.permohonan-pembatalan');

    // FR-ORDR-05 #1-#3: ulasan untuk pesanan Selesai, sekali per item, boleh diedit.
    Route::post('/pesanan/{nomor}/ulasan', [UlasanController::class, 'simpan'])
        ->name('pesanan.ulasan.store');

    Route::put('/pesanan/{nomor}/ulasan/{id}', [UlasanController::class, 'ubah'])
        ->whereNumber('id')
        ->name('pesanan.ulasan.update');
});

// FR-ORDR-03 #1/#2/#5/#6/#7 + FR-ORDR-04 #1/#2: aksi Admin Ecommerce.
Route::middleware(['auth', 'active', 'role:admin_ecommerce'])->group(function () {
    Route::get('/admin/pesanan', [ProduksiController::class, 'daftar'])
        ->name('admin.pesanan.index');

    // S-ADM-E-04 2/7 + FR-ORDR-03 #1/#4: detail pesanan Admin.
    Route::get('/admin/pesanan/{nomor}', [ProduksiController::class, 'tampil'])
        ->name('admin.pesanan.show');

    // FR-ORDR-06 #1: antrean permohonan pembatalan paling lama di atas.
    Route::get('/admin/permohonan-pembatalan', [PermohonanPembatalanController::class, 'index'])
        ->name('admin.permohonan-pembatalan.index');

    // FR-ORDR-06 #2: setujui + pilihan perlakuan stok.
    Route::post('/admin/permohonan-pembatalan/{id}/setujui', [PermohonanPembatalanController::class, 'setujui'])
        ->whereNumber('id')
        ->name('admin.permohonan-pembatalan.setujui');

    // FR-ORDR-06 #3/#4: tolak dengan alasan wajib.
    Route::post('/admin/permohonan-pembatalan/{id}/tolak', [PermohonanPembatalanController::class, 'tolak'])
        ->whereNumber('id')
        ->name('admin.permohonan-pembatalan.tolak');

    Route::put('/admin/pesanan/{nomor}/desain', [DesainController::class, 'ubahOlehAdmin'])
        ->name('admin.pesanan.desain.update');

    Route::get('/admin/pesanan/{nomor}/work-order', [ProduksiController::class, 'workOrder'])
        ->name('admin.pesanan.work-order');

    Route::post('/admin/pesanan/{nomor}/mulai-cetak', [ProduksiController::class, 'mulaiCetak'])
        ->name('admin.pesanan.mulai-cetak');

    Route::post('/admin/pesanan/{nomor}/siap-kirim', [ProduksiController::class, 'siapKirim'])
        ->name('admin.pesanan.siap-kirim');

    Route::post('/admin/pesanan/{nomor}/kirim', [ProduksiController::class, 'kirim'])
        ->name('admin.pesanan.kirim');
});
