<?php

use App\Http\Controllers\Scm\DashboardController;
use App\Http\Controllers\Scm\DistributorController;
use App\Http\Controllers\Scm\LaporanKeuanganController;
use App\Http\Controllers\Scm\PurchaseOrderController;
use App\Http\Controllers\Scm\StokController;
use Illuminate\Support\Facades\Route;

/** FR-SCM-01: stok gudang hanya untuk Admin SCM (NFR-SEC-03). */
Route::middleware(['auth', 'active', 'role:admin_scm'])->group(function () {
    Route::get('/admin/scm/dashboard', [DashboardController::class, 'index'])
        ->name('admin.scm.dashboard');

    Route::get('/admin/distributor', [DistributorController::class, 'index'])
        ->name('admin.distributor.index');

    Route::post('/admin/distributor', [DistributorController::class, 'simpan'])
        ->name('admin.distributor.simpan');

    Route::get('/admin/distributor/{id}/ubah', [DistributorController::class, 'formUbah'])
        ->whereNumber('id')
        ->name('admin.distributor.edit');

    Route::get('/admin/distributor/{id}', [DistributorController::class, 'detail'])
        ->whereNumber('id')
        ->name('admin.distributor.detail');

    Route::put('/admin/distributor/{id}', [DistributorController::class, 'ubah'])
        ->whereNumber('id')
        ->name('admin.distributor.ubah');

    Route::get('/admin/purchase-order', [PurchaseOrderController::class, 'index'])
        ->name('admin.purchase-order.index');

    Route::get('/admin/purchase-order/buat', [PurchaseOrderController::class, 'buat'])
        ->name('admin.purchase-order.buat');

    Route::post('/admin/purchase-order', [PurchaseOrderController::class, 'simpan'])
        ->name('admin.purchase-order.simpan');

    Route::get('/admin/purchase-order/{id}/whatsapp', [PurchaseOrderController::class, 'whatsapp'])
        ->whereNumber('id')
        ->name('admin.purchase-order.whatsapp');

    Route::get('/admin/purchase-order/{id}', [PurchaseOrderController::class, 'detail'])
        ->whereNumber('id')
        ->name('admin.purchase-order.detail');

    Route::post('/admin/purchase-order/{id}/catatan', [PurchaseOrderController::class, 'catatan'])
        ->whereNumber('id')
        ->name('admin.purchase-order.catatan');

    Route::post('/admin/purchase-order/{id}/kirim', [PurchaseOrderController::class, 'kirim'])
        ->whereNumber('id')
        ->name('admin.purchase-order.kirim');

    Route::post('/admin/purchase-order/{id}/konfirmasi-distributor', [PurchaseOrderController::class, 'konfirmasiDistributor'])
        ->whereNumber('id')
        ->name('admin.purchase-order.konfirmasi-distributor');

    Route::post('/admin/purchase-order/{id}/barang-masuk', [PurchaseOrderController::class, 'barangMasuk'])
        ->whereNumber('id')
        ->name('admin.purchase-order.barang-masuk');

    Route::post('/admin/purchase-order/{id}/batal', [PurchaseOrderController::class, 'batal'])
        ->whereNumber('id')
        ->name('admin.purchase-order.batal');

    Route::get('/admin/laporan-keuangan', [LaporanKeuanganController::class, 'index'])
        ->name('admin.laporan-keuangan.index');

    Route::get('/admin/laporan-keuangan/ekspor', [LaporanKeuanganController::class, 'ekspor'])
        ->name('admin.laporan-keuangan.ekspor');

    Route::get('/admin/laporan-stok', [LaporanKeuanganController::class, 'stok'])
        ->name('admin.laporan-stok.index');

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
