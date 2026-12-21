<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_utama_dapat_diakses(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Katalog Produk');
        $response->assertDontSee('Halaman utama Nichibag');
    }

    public function test_route_home_mengarah_ke_root(): void
    {
        $this->assertSame(url('/'), route('home'));
    }
}
