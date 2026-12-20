<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * S-AUTH-01 frame Verifikasi Email (Figma 12:30860): halaman `Cek Email Anda`
 * dengan ikon mail, penjelasan, tombol kirim ulang, dan tautan ke Login.
 */
class VerifyEmailPageTest extends TestCase
{
    public function test_halaman_cek_email_merender_view_storefront(): void
    {
        $this->get('/email/verify')
            ->assertOk()
            ->assertViewIs('storefront.auth.verify-email');
    }

    public function test_halaman_cek_email_memuat_konten_frame(): void
    {
        $this->get('/email/verify')
            ->assertOk()
            ->assertSee('Nichibag.id')
            ->assertSee('Cek Email Anda')
            ->assertSee('Kami telah mengirim tautan verifikasi sekali pakai')
            ->assertSee('Tautan berlaku 24 jam')
            ->assertSee('Kirim Ulang Email Verifikasi')
            ->assertSee('Kembali ke Halaman Masuk');
    }

    public function test_tombol_kirim_ulang_punya_form_dan_hook_interaksi(): void
    {
        $this->get('/email/verify')
            ->assertOk()
            ->assertSee('action="'.route('verification.send').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('data-auth-form="verify"', false)
            ->assertSee('data-auth-alert', false)
            ->assertSee('role="alert"', false)
            ->assertSee('data-button-loading', false)
            ->assertSee('Memproses...')
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_email_dari_query_dipakai_untuk_kirim_ulang(): void
    {
        $this->get('/email/verify?email=budi%40example.test')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('value="budi@example.test"', false);
    }
}
