<?php

namespace Tests\Feature;

use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Dua hal yang hanya muncul saat aplikasi dipasang di server, bukan saat
 * dijalankan lokal:
 *
 * 1. `php artisan route:cache` menolak route yang isinya Closure, karena
 *    Closure tidak bisa disimpan ke berkas cache.
 * 2. NFR-SEC-02 (OPSIONAL) menuntut seluruh lalu lintas HTTPS. Bila TLS
 *    diputus di reverse proxy/tunnel, Laravel harus mempercayai header
 *    `X-Forwarded-Proto`, kalau tidak setiap tautan dan cookie `Secure`
 *    dianggap masih `http://`.
 */
class RouteDanProxyTest extends TestCase
{
    use RefreshDatabase;

    /** Syarat `route:cache`: tidak ada satu pun route yang memakai Closure. */
    public function test_tidak_ada_route_yang_memakai_closure(): void
    {
        $memakaiClosure = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $satu) => $satu->getAction('uses') instanceof Closure)
            ->map(fn (RoutingRoute $satu) => $satu->uri())
            ->values()
            ->all();

        $this->assertSame([], $memakaiClosure, 'Route berikut memakai Closure: '.implode(', ', $memakaiClosure));
    }

    /** Penggantian closure tidak boleh mengubah halaman utama storefront. */
    public function test_halaman_utama_merender_halaman_katalog_storefront(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('storefront.katalog.index');
    }

    /**
     * Disk `local` berisi berkas privat (`storage/app/private`). Route bawaan
     * `storage/{path}` membukanya lewat URL dan memakai Closure, sehingga
     * sekaligus menahan `route:cache`.
     */
    public function test_disk_privat_tidak_dibuka_lewat_url(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
    }

    /** NFR-SEC-02: proxy di mesin yang sama boleh menyatakan permintaan sudah HTTPS. */
    public function test_proto_https_dari_loopback_dipercaya(): void
    {
        $this->daftarkanRouteUji();

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/uji-proto')
            ->assertOk()
            ->assertJson(['secure' => true]);
    }

    /** Tanpa proxy tepercaya, header itu hanya karangan klien dan harus diabaikan. */
    public function test_proto_https_dari_ip_publik_tidak_dipercaya(): void
    {
        $this->daftarkanRouteUji();

        $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.9',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/uji-proto')
            ->assertOk()
            ->assertJson(['secure' => false]);
    }

    /** Route kecil khusus pengujian: melaporkan apakah Laravel menganggap permintaannya HTTPS. */
    private function daftarkanRouteUji(): void
    {
        Route::middleware('web')->get('/uji-proto', function () {
            return response()->json(['secure' => request()->isSecure()]);
        });
    }
}
