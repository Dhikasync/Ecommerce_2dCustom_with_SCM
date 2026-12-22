<?php

namespace Tests\Feature;

use App\Mail\Auth\VerifyNewEmailMail;
use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * S-PROF-01 langkah 1/7: kerangka Profil User + halaman "Profil Saya" baca saja.
 * - Tamu diarahkan ke login.
 * - Browser mendapat halaman Blade; permintaan JSON tetap mendapat kontrak lama.
 * - Sidebar/tab profil: Profil Saya, Daftar Alamat, Pesanan Saya, Riwayat Pembayaran, Draft Desain.
 * - Data diri (nama, telepon, email, foto/inisial) dan pending_email tampil.
 */
class ProfilStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login_saat_membuka_profil(): void
    {
        $this->get('/profil')->assertRedirect(route('login'));
    }

    public function test_browser_menampilkan_halaman_profil_dengan_data_diri_dan_sidebar(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'no_hp' => '+628123456789',
            'foto_profil' => 'profil/budi.jpg',
        ]);

        $response = $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertViewIs('storefront.profil.index')
            ->assertHeader('Cache-Control', 'no-store, private');

        $xpath = $this->xpath($response->getContent());

        $this->assertNotNull($xpath->query('//*[@data-halaman-profil]')->item(0));

        // CMP-11: skeleton profil tersedia untuk state memuat.
        $this->assertNotNull($xpath->query('//*[@data-skeleton-profil]')->item(0));

        $nav = $xpath->query('//*[@data-nav-profil]')->item(0);
        $this->assertNotNull($nav);

        $harapan = [
            'profil' => route('profil.tampil'),
            'alamat' => route('alamat.index'),
            'pesanan' => route('pesanan.index'),
            'pembayaran' => route('riwayat-pembayaran.index'),
            'draft' => route('desain.index'),
        ];

        $tautan = $xpath->query('.//a[@data-tab-profil]', $nav);
        $this->assertSame(5, $tautan->length);

        foreach ($tautan as $satu) {
            $kunci = $satu->getAttribute('data-tab-profil');
            $this->assertArrayHasKey($kunci, $harapan);
            $this->assertSame($harapan[$kunci], $satu->getAttribute('href'));

            if ($kunci === 'profil') {
                $this->assertSame('page', $satu->getAttribute('aria-current'));
            } else {
                $this->assertFalse($satu->hasAttribute('aria-current'));
            }
        }

        $this->assertStringContainsString('Profil Saya', $xpath->query('.//a[@data-tab-profil="profil"]', $nav)->item(0)->textContent);
        $this->assertStringContainsString('Daftar Alamat', $xpath->query('.//a[@data-tab-profil="alamat"]', $nav)->item(0)->textContent);
        $this->assertStringContainsString('Pesanan Saya', $xpath->query('.//a[@data-tab-profil="pesanan"]', $nav)->item(0)->textContent);
        $this->assertStringContainsString('Riwayat Pembayaran', $xpath->query('.//a[@data-tab-profil="pembayaran"]', $nav)->item(0)->textContent);
        $this->assertStringContainsString('Draft Desain', $xpath->query('.//a[@data-tab-profil="draft"]', $nav)->item(0)->textContent);

        $this->assertStringContainsString(
            'Budi Santoso',
            $xpath->query('//*[@data-profil-nama]')->item(0)->textContent
        );
        $this->assertStringContainsString(
            'budi@example.test',
            $xpath->query('//*[@data-profil-email]')->item(0)->textContent
        );
        $this->assertStringContainsString(
            '+628123456789',
            $xpath->query('//*[@data-profil-no-hp]')->item(0)->textContent
        );

        $foto = $xpath->query('//img[@data-foto-profil]')->item(0);
        $this->assertNotNull($foto);
        $this->assertStringContainsString('profil/budi.jpg', $foto->getAttribute('src'));
        $this->assertSame(0, $xpath->query('//*[@data-inisial-profil]')->length);

        // Belum ada pengajuan email baru: banner pending_email tidak dirender.
        $this->assertSame(0, $xpath->query('//*[@data-pending-email]')->length);
    }

    public function test_profil_tanpa_foto_menampilkan_inisial_dan_telepon_kosong(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.test',
            'no_hp' => null,
            'foto_profil' => null,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $this->assertSame(0, $xpath->query('//img[@data-foto-profil]')->length);

        $inisial = $xpath->query('//*[@data-inisial-profil]')->item(0);
        $this->assertNotNull($inisial);
        $this->assertSame('SA', trim($inisial->textContent));

        $telepon = $xpath->query('//*[@data-profil-no-hp]')->item(0);
        $this->assertNotNull($telepon);
        $this->assertStringContainsString('Belum diisi', $telepon->textContent);
    }

    public function test_pending_email_ditampilkan_sebagai_pemberitahuan(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'lama@example.test',
        ]);
        $user->forceFill(['pending_email' => 'baru@example.test'])->save();

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $banner = $xpath->query('//*[@data-pending-email]')->item(0);
        $this->assertNotNull($banner);
        $this->assertSame('status', $banner->getAttribute('role'));
        $this->assertStringContainsString('Menunggu verifikasi', $banner->textContent);
        $this->assertStringContainsString('baru@example.test', $banner->textContent);

        // Email aktif tetap email lama sampai verifikasi selesai.
        $this->assertStringContainsString(
            'lama@example.test',
            $xpath->query('//*[@data-profil-email]')->item(0)->textContent
        );
    }

    public function test_respons_json_profil_tidak_berubah(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'no_hp' => '+628123456789',
            'foto_profil' => 'profil/budi.jpg',
        ]);

        $this->actingAs($user)
            ->getJson('/profil')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'name' => 'Budi Santoso',
                    'email' => 'budi@example.test',
                    'no_hp' => '+628123456789',
                    'foto_profil' => 'profil/budi.jpg',
                    'pending_email' => null,
                    'alamat' => [],
                ],
            ]);
    }

    public function test_admin_dapat_melihat_halaman_profil_sendiri(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Nichibag',
            'email' => 'admin@nichibag.test',
            'role' => 'admin_ecommerce',
        ]);

        $xpath = $this->xpath(
            $this->actingAs($admin)->get('/profil')->assertOk()->getContent()
        );

        $this->assertStringContainsString(
            'Admin Nichibag',
            $xpath->query('//*[@data-profil-nama]')->item(0)->textContent
        );
    }

    public function test_profil_menampilkan_form_ubah_nama_dan_nomor_telepon(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'no_hp' => '+628123456789',
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $form = $xpath->query('//form[@data-form-profil]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame(route('profil.ubah'), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertTrue($form->hasAttribute('novalidate'));

        $method = $xpath->query('.//input[@name="_method"]', $form)->item(0);
        $this->assertNotNull($method);
        $this->assertSame('PUT', $method->getAttribute('value'));

        $nama = $xpath->query('.//input[@name="name"]', $form)->item(0);
        $this->assertNotNull($nama);
        $this->assertSame('Budi Santoso', $nama->getAttribute('value'));
        $this->assertTrue($nama->hasAttribute('required'));
        $this->assertSame('name', $nama->getAttribute('autocomplete'));

        $telepon = $xpath->query('.//input[@name="no_hp"]', $form)->item(0);
        $this->assertNotNull($telepon);
        $this->assertSame('+628123456789', $telepon->getAttribute('value'));
        $this->assertSame('tel', $telepon->getAttribute('inputmode'));
        $this->assertSame('tel', $telepon->getAttribute('autocomplete'));
        $this->assertStringContainsString('+62', $telepon->getAttribute('placeholder'));

        $this->assertStringContainsString('Nama Lengkap', $form->textContent);
        $this->assertStringContainsString('Nomor Telepon', $form->textContent);

        foreach (['name', 'no_hp'] as $field) {
            $wadah = $xpath->query('.//*[@data-field-error="'.$field.'"]', $form)->item(0);
            $this->assertNotNull($wadah, "Wadah error field {$field} tidak ada.");
            $this->assertTrue($wadah->hasAttribute('hidden'));
            $this->assertNotNull($xpath->query('.//*[@data-field-error-message]', $wadah)->item(0));
        }

        $simpan = $xpath->query('.//button[@data-simpan-profil]', $form)->item(0);
        $this->assertNotNull($simpan);
        $this->assertSame('submit', $simpan->getAttribute('type'));
        $this->assertSame('primary', $simpan->getAttribute('data-varian'));
        $this->assertStringContainsString('Simpan Perubahan', $simpan->textContent);

        // Satu tombol Primary per layar.
        $this->assertSame(1, $xpath->query('//*[@data-varian="primary"]')->length);

        // CMP-08: wadah toast tersedia untuk pesan sukses/gagal.
        $this->assertNotNull($xpath->query('//*[@data-toast]')->item(0));
    }

    public function test_form_profil_mengosongkan_telepon_yang_belum_diisi(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.test',
            'no_hp' => null,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $nama = $xpath->query('//form[@data-form-profil]//input[@name="name"]')->item(0);
        $this->assertSame('Siti Aminah', $nama->getAttribute('value'));

        $telepon = $xpath->query('//form[@data-form-profil]//input[@name="no_hp"]')->item(0);
        $this->assertNotNull($telepon);
        $this->assertSame('', trim((string) $telepon->getAttribute('value')));
    }

    public function test_skrip_profil_terdaftar_dan_memuat_kontrak_ubah_profil(): void
    {
        $this->assertFileExists(resource_path('js/profil.js'));

        $js = file_get_contents(resource_path('js/profil.js'));

        foreach ([
            'data-form-profil',
            'data-simpan-profil',
            'data-field-error',
            'data-field-error-message',
            'data-profil-nama',
            'data-profil-no-hp',
            'data-url-login',
            'window.axios.put',
            'Memproses...',
            'Profil berhasil diperbarui',
            'Nama wajib diisi',
            'Format nomor telepon tidak valid',
            'Nama maksimal 255 karakter',
            '=== 422',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di profil.js.");
        }

        $this->assertStringContainsString(
            "import './profil'",
            file_get_contents(resource_path('js/app.js'))
        );
    }

    public function test_profil_menampilkan_kartu_dan_form_ubah_email(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'lama@example.test',
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $this->assertStringContainsString(
            'lama@example.test',
            $xpath->query('//*[@data-email-saat-ini-tampil]')->item(0)->textContent
        );

        $status = $xpath->query('//*[@data-status-email]')->item(0);
        $this->assertNotNull($status);
        $this->assertTrue($status->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-pending-email-tujuan]', $status)->item(0));

        $form = $xpath->query('//form[@data-form-email]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame(route('profil.email.ajukan'), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertSame('lama@example.test', $form->getAttribute('data-email-saat-ini'));
        $this->assertTrue($form->hasAttribute('novalidate'));

        $method = $xpath->query('.//input[@name="_method"]', $form)->item(0);
        $this->assertNotNull($method);
        $this->assertSame('PUT', $method->getAttribute('value'));

        $email = $xpath->query('.//input[@name="email"]', $form)->item(0);
        $this->assertNotNull($email);
        $this->assertSame('email', $email->getAttribute('type'));
        $this->assertTrue($email->hasAttribute('required'));
        $this->assertSame('email', $email->getAttribute('autocomplete'));
        $this->assertSame('255', $email->getAttribute('maxlength'));
        $this->assertSame('', trim((string) $email->getAttribute('value')));

        $this->assertStringContainsString('Email Baru', $form->textContent);
        $this->assertStringContainsString('Tautan konfirmasi', $form->textContent);

        $wadah = $xpath->query('.//*[@data-field-error="email"]', $form)->item(0);
        $this->assertNotNull($wadah);
        $this->assertTrue($wadah->hasAttribute('hidden'));

        $kirim = $xpath->query('.//button[@data-kirim-email]', $form)->item(0);
        $this->assertNotNull($kirim);
        $this->assertSame('submit', $kirim->getAttribute('type'));
        $this->assertSame('secondary', $kirim->getAttribute('data-varian'));
        $this->assertStringContainsString('Kirim Tautan Verifikasi', $kirim->textContent);

        // Tombol Primary tetap hanya Simpan Perubahan dari form profil.
        $this->assertSame(1, $xpath->query('//*[@data-varian="primary"]')->length);
    }

    public function test_kartu_email_menampilkan_status_pending_saat_ada_pengajuan(): void
    {
        $user = User::factory()->create(['email' => 'lama@example.test']);
        $user->forceFill(['pending_email' => 'baru@example.test'])->save();

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $status = $xpath->query('//*[@data-status-email]')->item(0);
        $this->assertNotNull($status);
        $this->assertFalse($status->hasAttribute('hidden'));
        $this->assertStringContainsString('Menunggu verifikasi ke', $status->textContent);
        $this->assertStringContainsString('baru@example.test', $status->textContent);
    }

    public function test_halaman_verifikasi_email_berhasil_di_browser(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'lama@example.test']);

        $this->actingAs($user)
            ->putJson('/profil/email', ['email' => 'baru@example.test'])
            ->assertOk();

        $token = null;
        Mail::assertSent(VerifyNewEmailMail::class, function (VerifyNewEmailMail $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });
        $this->assertNotNull($token);

        $tautan = VerifyNewEmailMail::urlFor($user->fresh(), $token);

        // Buka tautan seperti dari aplikasi email (tanpa sesi login).
        $this->postJson('/logout')->assertOk();

        $response = $this->get($tautan)
            ->assertOk()
            ->assertViewIs('storefront.profil.verifikasi-email')
            ->assertHeader('Cache-Control', 'no-store, private');

        $xpath = $this->xpath($response->getContent());
        $akar = $xpath->query('//*[@data-verifikasi-email]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('berhasil', $akar->getAttribute('data-status'));
        $this->assertStringContainsString('Email berhasil diubah', $akar->textContent);
        $this->assertStringContainsString('baru@example.test', $akar->textContent);
        $this->assertNotNull($xpath->query('.//a[@href="'.route('login').'"]', $akar)->item(0));

        $this->assertSame('baru@example.test', $user->fresh()->email);
    }

    public function test_halaman_verifikasi_email_gagal_untuk_token_salah(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'lama@example.test']);

        $this->actingAs($user)
            ->putJson('/profil/email', ['email' => 'baru@example.test'])
            ->assertOk();

        $tautanSalah = VerifyNewEmailMail::urlFor($user->fresh(), 'token-palsu');

        $response = $this->get($tautanSalah)
            ->assertStatus(403)
            ->assertViewIs('storefront.profil.verifikasi-email')
            ->assertHeader('Cache-Control', 'no-store, private');

        $xpath = $this->xpath($response->getContent());
        $akar = $xpath->query('//*[@data-verifikasi-email]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('gagal', $akar->getAttribute('data-status'));
        $this->assertStringContainsString('Tautan konfirmasi tidak valid', $akar->textContent);

        $this->assertSame('lama@example.test', $user->fresh()->email);
    }

    public function test_halaman_verifikasi_email_gagal_saat_email_sudah_dipakai(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'lama@example.test']);

        $this->actingAs($user)
            ->putJson('/profil/email', ['email' => 'baru@example.test'])
            ->assertOk();

        $token = null;
        Mail::assertSent(VerifyNewEmailMail::class, function (VerifyNewEmailMail $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });
        $tautan = VerifyNewEmailMail::urlFor($user->fresh(), (string) $token);

        User::factory()->create(['email' => 'baru@example.test']);

        $response = $this->get($tautan)
            ->assertStatus(409)
            ->assertViewIs('storefront.profil.verifikasi-email');

        $xpath = $this->xpath($response->getContent());
        $akar = $xpath->query('//*[@data-verifikasi-email]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('gagal', $akar->getAttribute('data-status'));
        $this->assertStringContainsString('Email sudah digunakan', $akar->textContent);

        $this->assertSame('lama@example.test', $user->fresh()->email);
    }

    public function test_skrip_profil_memuat_kontrak_ubah_email(): void
    {
        $js = file_get_contents(resource_path('js/profil.js'));

        foreach ([
            'data-form-email',
            'data-kirim-email',
            'data-label-kirim-email',
            'data-email-saat-ini',
            'data-status-email',
            'data-pending-email-tujuan',
            'Mengirim...',
            'Kirim Tautan Verifikasi',
            'Email wajib diisi',
            'Format email tidak valid',
            'Email baru sama dengan email saat ini',
            'Tautan konfirmasi sudah dikirim ke email baru',
            'window.axios.put',
            '=== 422',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di profil.js.");
        }
    }

    public function test_profil_menampilkan_kartu_dan_form_ubah_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil')->assertOk()->getContent()
        );

        $form = $xpath->query('//form[@data-form-password]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame(route('profil.password.ubah'), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertTrue($form->hasAttribute('novalidate'));

        $method = $xpath->query('.//input[@name="_method"]', $form)->item(0);
        $this->assertNotNull($method);
        $this->assertSame('PUT', $method->getAttribute('value'));

        $fields = [
            'password_lama' => 'current-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];

        foreach ($fields as $field => $autocomplete) {
            $input = $xpath->query('.//input[@name="'.$field.'"]', $form)->item(0);
            $this->assertNotNull($input, "Input {$field} tidak ada.");
            $this->assertSame('password', $input->getAttribute('type'));
            $this->assertTrue($input->hasAttribute('required'));
            $this->assertSame($autocomplete, $input->getAttribute('autocomplete'));

            $wadah = $xpath->query('.//*[@data-field-error="'.$field.'"]', $form)->item(0);
            $this->assertNotNull($wadah, "Wadah error field {$field} tidak ada.");
            $this->assertTrue($wadah->hasAttribute('hidden'));
            $this->assertNotNull($xpath->query('.//*[@data-field-error-message]', $wadah)->item(0));

            $toggle = $xpath->query('.//button[@data-toggle-password="'.$field.'"]', $form)->item(0);
            $this->assertNotNull($toggle, "Tombol lihat password {$field} tidak ada.");
            $this->assertSame('button', $toggle->getAttribute('type'));
            $this->assertSame('Lihat password', $toggle->getAttribute('aria-label'));
        }

        $this->assertStringContainsString('Password Lama', $form->textContent);
        $this->assertStringContainsString('Password Baru', $form->textContent);
        $this->assertStringContainsString('Konfirmasi Password Baru', $form->textContent);
        $this->assertStringContainsString('Minimal 8 karakter', $form->textContent);

        $simpan = $xpath->query('.//button[@data-simpan-password]', $form)->item(0);
        $this->assertNotNull($simpan);
        $this->assertSame('submit', $simpan->getAttribute('type'));
        $this->assertSame('secondary', $simpan->getAttribute('data-varian'));
        $this->assertStringContainsString('Ubah Password', $simpan->textContent);

        // Tombol Primary tetap hanya Simpan Perubahan dari form profil.
        $this->assertSame(1, $xpath->query('//*[@data-varian="primary"]')->length);
    }

    public function test_skrip_profil_memuat_kontrak_ubah_password(): void
    {
        $js = file_get_contents(resource_path('js/profil.js'));

        foreach ([
            'data-form-password',
            'data-simpan-password',
            'data-label-simpan-password',
            'Menyimpan...',
            'Ubah Password',
            'Password lama wajib diisi',
            'Password baru wajib diisi',
            'Password minimal 8 karakter',
            'Konfirmasi password tidak sesuai',
            'Password lama tidak sesuai',
            'Password berhasil diubah',
            'window.axios.put',
            '=== 422',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di profil.js.");
        }
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
