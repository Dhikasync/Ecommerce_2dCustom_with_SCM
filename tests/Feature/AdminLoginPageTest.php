<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * S-AUTH-01 frame Login Admin (Figma 12:29447 Default, 12:29600 Loading,
 * 12:29751 Error Login, 12:29924 Sesi Berakhir). GET /admin/login merender
 * view admin polos; form tetap memakai POST /login yang sama.
 */
class AdminLoginPageTest extends TestCase
{
    public function test_halaman_login_admin_dapat_diakses_guest(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertViewIs('admin.auth.login');

        $this->assertSame(url('/admin/login'), route('admin.login'));
    }

    public function test_halaman_login_admin_polos_dengan_topbar_dan_kartu_tengah(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('data-admin-auth', false)
            ->assertSee('bg-maroon-deep', false)
            ->assertSee('Panel Internal')
            ->assertSee('Login Admin')
            ->assertSee('Masuk untuk mengelola operasional toko atau rantai pasok')
            ->assertSee('* wajib diisi')
            ->assertSee('Lupa password?')
            ->assertSee('Masuk');
    }

    public function test_halaman_login_admin_tidak_memuat_hero_atau_tautan_daftar_storefront(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('Daftar sekarang')
            ->assertDontSee('Kembali ke Katalog')
            ->assertDontSee('Kemasan yang bikin hadiahmu terasa istimewa')
            ->assertDontSee('data-storefront-header', false)
            ->assertDontSee('data-storefront-footer', false)
            ->assertDontSee('data-announcement-bar', false);
    }

    public function test_form_login_admin_mengirim_post_ke_route_login_store(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_form_login_admin_punya_hook_interaksi_loading_error_dan_lihat_password(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('data-auth-form="login"', false)
            ->assertSee('data-resend-url="'.route('verification.send').'"', false)
            ->assertSee('data-auth-alert', false)
            ->assertSee('role="alert"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('data-auth-resend', false)
            ->assertSee('Kirim Ulang Verifikasi')
            ->assertSee('data-button-idle', false)
            ->assertSee('data-button-loading', false)
            ->assertSee('Memproses...')
            ->assertSee('data-field-error="email"', false)
            ->assertSee('data-field-error="password"', false)
            ->assertSee('data-password-icon', false)
            ->assertSee('Lihat password');
    }
}
