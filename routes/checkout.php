<?php

/**
 * Modul 4.6 Keranjang & Checkout (CKOT), srs.md:507: FR-CKOT-01 (User) dan
 * FR-CKOT-04 (Admin Ecommerce, ditegakkan middleware `role` + `active`).
 */

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Checkout\KurirController;
use App\Http\Controllers\Checkout\PengaturanPengirimanController;
use App\Http\Controllers\Checkout\VoucherController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])
    ->prefix('checkout')
    ->group(function () {
        // FR-CKOT-01 #2/#3/#6: ringkasan pilihan sebelum pesanan dibentuk.
        Route::get('/', [CheckoutController::class, 'tampil'])
            ->name('checkout.tampil');

        // FR-CKOT-01 #3/#8: ongkir dari berat total, asal toko, dan lokasi tujuan.
        // Satu panggilan = satu kuota RajaOngkir, jadi dibatasi per User; awalan
        // `checkout-ongkir` membuat hitungannya terpisah dari route lain.
        Route::post('/ongkir', [CheckoutController::class, 'ongkir'])
            ->middleware('throttle:10,1,checkout-ongkir')
            ->name('checkout.ongkir');

        // FR-CKOT-02 #1-#3/#5: validasi kode voucher sebelum pesanan dibentuk.
        // Kode bisa ditebak, jadi pembatasannya terpisah dari route lain.
        Route::post('/voucher', [CheckoutController::class, 'voucher'])
            ->middleware('throttle:20,1,checkout-voucher')
            ->name('checkout.voucher');

        // FR-CKOT-01 #1/#4/#5/#7: pesanan dibentuk dan stok direservasi.
        // Lebih ketat dari hitung ongkir karena tiap pesanan mengunci stok.
        Route::post('/', [CheckoutController::class, 'buat'])
            ->middleware('throttle:6,1,checkout-buat')
            ->name('checkout.buat');
    });

Route::middleware(['auth', 'active', 'role:admin_ecommerce'])
    ->prefix('admin')
    ->group(function () {
        // FR-CKOT-04 #2-#4: aktif/nonaktif layanan; tidak ada route tambah.
        Route::get('/kurir', [KurirController::class, 'daftar'])
            ->name('kurir.index');

        Route::put('/kurir/{id}/aktif', [KurirController::class, 'aktifkan'])
            ->name('kurir.aktif');

        Route::put('/kurir/{id}/nonaktif', [KurirController::class, 'nonaktifkan'])
            ->name('kurir.nonaktif');

        // FR-CKOT-04 #1: alamat asal toko sebagai titik awal ongkir.
        Route::get('/pengaturan-pengiriman', [PengaturanPengirimanController::class, 'tampil'])
            ->name('pengaturan-pengiriman.tampil');

        Route::put('/pengaturan-pengiriman', [PengaturanPengirimanController::class, 'simpan'])
            ->name('pengaturan-pengiriman.simpan');

        // FR-CKOT-03 #1-#8: kelola voucher diskon.
        Route::get('/voucher', [VoucherController::class, 'daftar'])
            ->name('voucher.index');

        Route::post('/voucher', [VoucherController::class, 'simpan'])
            ->name('voucher.store');

        Route::get('/voucher/{id}', [VoucherController::class, 'detail'])
            ->whereNumber('id')
            ->name('voucher.show');

        Route::put('/voucher/{id}', [VoucherController::class, 'ubah'])
            ->whereNumber('id')
            ->name('voucher.update');

        Route::delete('/voucher/{id}', [VoucherController::class, 'hapus'])
            ->whereNumber('id')
            ->name('voucher.destroy');
    });
