<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * S-AUTH-01 Login User - state interaksi: loading tombol `Memproses...`,
 * error generik, akun belum diverifikasi + kirim ulang verifikasi, toggle
 * password, dan error per field (SCREEN-SPECIFICATION bagian 3).
 *
 * Halaman dirender server; resources/js/auth.js bekerja lewat hook data-*
 * yang dijamin keberadaannya oleh test ini.
 */
class LoginInteractionTest extends TestCase
{
    public function test_form_login_punya_hook_interaksi_dan_region_alert(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-auth-form="login"', false)
            ->assertSee('data-resend-url="'.route('verification.send').'"', false)
            ->assertSee('data-auth-alert', false)
            ->assertSee('role="alert"', false)
            ->assertSee('aria-live="polite"', false);
    }

    public function test_tombol_kirim_ulang_verifikasi_tersembunyi_di_dalam_alert(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-auth-resend', false)
            ->assertSee('Kirim Ulang Verifikasi');
    }

    public function test_tombol_masuk_punya_state_loading_memproses(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-button-idle', false)
            ->assertSee('data-button-loading', false)
            ->assertSee('Memproses...');
    }

    public function test_setiap_field_punya_wadah_error_untuk_js(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-field-error="email"', false)
            ->assertSee('data-field-error="password"', false);
    }

    public function test_tombol_lihat_password_punya_wadah_ikon(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-password-icon', false);
    }

    public function test_modul_skrip_auth_terpasang_di_app_js(): void
    {
        $this->assertFileExists(resource_path('js/auth.js'));
        $this->assertStringContainsString("import './auth';", file_get_contents(resource_path('js/app.js')));
    }
}
