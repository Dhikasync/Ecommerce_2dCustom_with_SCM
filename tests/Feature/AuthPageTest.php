<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * S-AUTH-01 frame Login User (Figma 12:28239 Default, 12:28689 Error Login,
 * 12:28935 Belum Diverifikasi). GET /login sebelumnya membalas JSON; sekarang
 * merender halaman Blade storefront.
 */
class AuthPageTest extends TestCase
{
    public function test_halaman_login_user_merender_view_storefront(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('storefront.auth.login');
    }

    public function test_halaman_login_user_memuat_hero_dan_kartu_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Nichibag.id')
            ->assertSee('Kemasan yang bikin hadiahmu terasa istimewa')
            ->assertSee('Masuk ke Akun')
            ->assertSee('Kembali ke Katalog')
            ->assertSee('Lupa password?')
            ->assertSee('Daftar sekarang');
    }

    public function test_form_login_mengirim_post_ke_route_login_store(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_input_password_punya_tombol_lihat_password(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lihat password')
            ->assertSee('type="password"', false);
    }
}
