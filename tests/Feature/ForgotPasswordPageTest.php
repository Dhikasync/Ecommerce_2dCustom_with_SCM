<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-AUTH-01 frame Lupa Password (Figma, kartu kiri pada frame Lupa/Reset):
 * kartu tengah tanpa split hero, field Email, tombol `Kirim Tautan Reset`,
 * pesan generik setelah submit, tautan kembali ke Login.
 */
class ForgotPasswordPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lupa_password_merender_view_storefront(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertViewIs('storefront.auth.forgot-password');

        $this->assertSame(url('/forgot-password'), route('password.request'));
    }

    public function test_halaman_lupa_password_memuat_konten_frame(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Nichibag.id')
            ->assertSee('Lupa Password')
            ->assertSee('Masukkan email terdaftar untuk menerima tautan atur ulang password')
            ->assertSee('wajib diisi')
            ->assertSee('Email')
            ->assertSee('Kirim Tautan Reset')
            ->assertSee('Kembali ke Halaman Masuk');
    }

    public function test_form_lupa_password_mengirim_post_ke_route_password_email(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_form_lupa_password_punya_hook_interaksi_dan_loading(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('data-auth-form="forgot"', false)
            ->assertSee('data-auth-alert', false)
            ->assertSee('role="alert"', false)
            ->assertSee('data-button-loading', false)
            ->assertSee('Memproses...')
            ->assertSee('data-field-error="email"', false);
    }

    public function test_user_yang_sudah_login_diarahkan_keluar_dari_halaman_lupa_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/forgot-password')
            ->assertRedirect(route('home'));
    }
}
