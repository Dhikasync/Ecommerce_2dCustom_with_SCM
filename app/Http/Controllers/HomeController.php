<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Halaman utama. Isinya tetap seperti sebelumnya, tetapi dipindah dari Closure
 * di `routes/web.php` ke controller karena `php artisan route:cache` menolak
 * route yang isinya Closure (Closure tidak bisa disimpan ke berkas cache).
 *
 * Aplikasi ini backend tanpa Blade, jadi yang dibalas tetap JSON penanda.
 */
class HomeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'message' => 'Halaman utama Nichibag',
        ]);
    }
}
