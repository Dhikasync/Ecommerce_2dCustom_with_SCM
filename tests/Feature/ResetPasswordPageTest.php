<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-AUTH-01 frame Atur Ulang Password (Figma, kartu kanan pada frame
 * Lupa/Reset): password baru + konfirmasi dengan tombol mata, token dan
 * email dari tautan reset dibawa sebagai input tersembunyi.
 */
class ResetPasswordPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_atur_ulang_password_merender_view_storefront(): void
    {
        $this->get('/reset-password/token-uji?email=budi%40example.test')
            ->assertOk()
            ->assertViewIs('storefront.auth.reset-password');
    }

    public function test_halaman_atur_ulang_password_memuat_konten_frame(): void
    {
        $this->get('/reset-password/token-uji?email=budi%40example.test')
            ->assertOk()
            ->assertSee('Nichibag.id')
            ->assertSee('Atur Ulang Password')
            ->assertSee('wajib diisi')
            ->assertSee('Password Baru')
            ->assertSee('Minimal 8 karakter')
            ->assertSee('Konfirmasi Password Baru')
            ->assertSee('Simpan Password Baru');
    }

    public function test_form_reset_membawa_token_dan_email_tersembunyi(): void
    {
        $this->get('/reset-password/token-uji?email=budi%40example.test')
            ->assertOk()
            ->assertSee('action="'.route('password.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="token"', false)
            ->assertSee('value="token-uji"', false)
            ->assertSee('name="email"', false)
            ->assertSee('value="budi@example.test"', false);
    }

    public function test_form_reset_punya_hook_interaksi_loading_dan_toggle_password(): void
    {
        $this->get('/reset-password/token-uji?email=budi%40example.test')
            ->assertOk()
            ->assertSee('data-auth-form="reset"', false)
            ->assertSee('data-auth-alert', false)
            ->assertSee('role="alert"', false)
            ->assertSee('data-button-loading', false)
            ->assertSee('Memproses...')
            ->assertSee('data-field-error="password"', false)
            ->assertSee('data-field-error="password_confirmation"', false)
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('data-toggle-password="password_confirmation"', false)
            ->assertSee('Lihat password');
    }

    public function test_user_yang_sudah_login_diarahkan_keluar_dari_halaman_reset(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/reset-password/token-uji?email=budi%40example.test')
            ->assertRedirect(route('home'));
    }
}
