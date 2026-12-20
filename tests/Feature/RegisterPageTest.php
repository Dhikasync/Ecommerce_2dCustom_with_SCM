<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-AUTH-01 frame Register (Figma 12:30097 Default, 12:30585 Error Validasi):
 * split hero seperti Login User, field Nama Lengkap, Email, Password (min 8),
 * Konfirmasi Password, tanpa pilihan role dan tanpa no_hp.
 */
class RegisterPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_register_merender_view_storefront(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertViewIs('storefront.auth.register');

        $this->assertSame(url('/register'), route('register'));
    }

    public function test_halaman_register_memuat_hero_dan_kartu_form(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Nichibag.id')
            ->assertSee('Kemasan yang bikin hadiahmu terasa istimewa')
            ->assertSee('Kembali ke Katalog')
            ->assertSee('Buat Akun Baru')
            ->assertSee('Nama Lengkap')
            ->assertSee('Minimal 8 karakter')
            ->assertSee('Konfirmasi Password')
            ->assertSee('Daftar')
            ->assertSee('Sudah punya akun?')
            ->assertSee('Masuk');
    }

    public function test_form_register_mengirim_post_ke_route_register_store(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('action="'.route('register.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee('name="no_hp"', false);
    }

    public function test_form_register_punya_hook_interaksi_dan_loading(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('data-auth-form="register"', false)
            ->assertSee('data-success-url="'.route('verification.notice').'"', false)
            ->assertSee('data-auth-alert', false)
            ->assertSee('role="alert"', false)
            ->assertSee('data-button-loading', false)
            ->assertSee('Memproses...');
    }

    public function test_setiap_field_register_punya_wadah_error_dan_toggle_password(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('data-field-error="name"', false)
            ->assertSee('data-field-error="email"', false)
            ->assertSee('data-field-error="password"', false)
            ->assertSee('data-field-error="password_confirmation"', false)
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('data-toggle-password="password_confirmation"', false)
            ->assertSee('Lihat password');
    }

    public function test_user_yang_sudah_login_diarahkan_keluar_dari_halaman_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/register')
            ->assertRedirect(route('home'));
    }
}
