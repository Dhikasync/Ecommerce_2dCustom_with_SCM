<?php

/**
 * Modul 4.10 Dashboard Admin (DASH), srs.md:806: FR-DASH-01.
 * Dashboard Ecommerce hanya untuk Admin Ecommerce (FR-AUTH-01 #7).
 */

use App\Http\Controllers\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', 'role:admin_ecommerce'])
    ->group(function () {
        Route::get('/admin/ecommerce/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard.index');
    });
