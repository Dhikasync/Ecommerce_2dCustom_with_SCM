<?php

use App\Http\Controllers\Scm\PurchaseOrderController;
use App\Http\Controllers\Scm\StokController;
use Illuminate\Support\Facades\Route;

/** FR-SCM-01: stok gudang hanya untuk Admin SCM (NFR-SEC-03). */
Route::middleware(['auth', 'active', 'role:admin_scm'])->group(function () {
    Route::post('/admin/purchase-order', [PurchaseOrderController::class, 'simpan'])
        ->name('admin.purchase-order.simpan');

    Route::get('/admin/stok', [StokController::class, 'daftar'])
        ->name('admin.stok.index');

    Route::get('/admin/stok/varian/{id}/kartu', [StokController::class, 'kartu'])
        ->whereNumber('id')
        ->name('admin.stok.kartu');

    Route::put('/admin/stok/varian/{id}/minimum', [StokController::class, 'minimum'])
        ->whereNumber('id')
        ->name('admin.stok.minimum');

    Route::post('/admin/stok/varian/{id}/opname', [StokController::class, 'opname'])
        ->whereNumber('id')
        ->name('admin.stok.opname');

    Route::post('/admin/stok/varian/{id}/awal', [StokController::class, 'awal'])
        ->whereNumber('id')
        ->name('admin.stok.awal');
});
