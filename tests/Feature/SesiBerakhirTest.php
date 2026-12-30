<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-LINTAS 22 / FR-AUTH-01 #5: Sesi Berakhir.
 * - Login memasang penanda sesi; logout menghapusnya.
 * - Sesi yang habis diarahkan ke halaman login dengan pesan
 *   `Sesi Anda telah berakhir, silakan login kembali`.
 * - Return URL hanya ditampilkan bila aman (host aplikasi sendiri atau path
 *   relatif); URL asing/scheme berbahaya tidak ditampilkan.
 * - Kontrak JSON 401 tidak berubah.
 */
class SesiBerakhirTest extends TestCase
{
    use RefreshDatabase;

    private const PENANDA = 'nichibag-sesi-aktif';

    private const PESAN = 'Sesi Anda telah berakhir, silakan login kembali';

    private const LABEL_KEMBALI = 'Kembali ke Halaman Sebelumnya';

    private function pengguna(array $override = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
            'role' => 'user',
        ], $override));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }

    public function test_login_memasang_penanda_sesi_dan_logout_menghapusnya(): void
    {
        $this->pengguna();

        $this->postJson('/login', [
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertCookie(self::PENANDA, '1');

        $this->postJson('/logout')
            ->assertOk()
            ->assertCookieExpired(self::PENANDA);
    }

    public function test_sesi_berakhir_user_diarahkan_ke_login_dengan_pesan_dan_tautan_kembali(): void
    {
        $this->withCookie(self::PENANDA, '1')
            ->get('/keranjang')
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', url('/keranjang'));

        $halaman = $this->get('/login')
            ->assertOk()
            ->assertSee(self::PESAN)
            ->assertSee(self::LABEL_KEMBALI)
            ->assertCookieExpired(self::PENANDA);

        $xpath = $this->xpath($halaman->getContent());

        $alert = $xpath->query('//*[@data-auth-alert]')->item(0);
        $this->assertNotNull($alert);
        $this->assertFalse($alert->hasAttribute('hidden'));
        $this->assertStringContainsString(self::PESAN, $alert->textContent);

        $tautan = $xpath->query('//a[@data-tautan-kembali]')->item(0);
        $this->assertNotNull($tautan);
        $this->assertSame(url('/keranjang'), $tautan->getAttribute('href'));
        $this->assertSame(
            self::LABEL_KEMBALI,
            trim(preg_replace('/\s+/', ' ', $tautan->textContent))
        );
    }

    public function test_sesi_berakhir_admin_diarahkan_ke_login_admin_dengan_pesan_dan_tautan_kembali(): void
    {
        $this->withCookie(self::PENANDA, '1')
            ->get('/admin/produk')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('url.intended', url('/admin/produk'));

        $halaman = $this->get(route('admin.login'))
            ->assertOk()
            ->assertViewIs('admin.auth.login')
            ->assertSee('data-admin-auth', false)
            ->assertSee(self::PESAN)
            ->assertSee(self::LABEL_KEMBALI)
            ->assertCookieExpired(self::PENANDA);

        $xpath = $this->xpath($halaman->getContent());

        $alert = $xpath->query('//*[@data-auth-alert]')->item(0);
        $this->assertNotNull($alert);
        $this->assertFalse($alert->hasAttribute('hidden'));
        $this->assertStringContainsString(self::PESAN, $alert->textContent);

        $tautan = $xpath->query('//a[@data-tautan-kembali]')->item(0);
        $this->assertNotNull($tautan);
        $this->assertSame(url('/admin/produk'), $tautan->getAttribute('href'));
    }

    public function test_return_url_tidak_aman_tidak_ditampilkan_sebagai_tautan_kembali(): void
    {
        $tujuanTidakAman = [
            'https://situs-palsu.example/masuk',
            '//situs-palsu.example/masuk',
            'javascript:alert(1)',
        ];

        foreach ($tujuanTidakAman as $tujuan) {
            $halaman = $this->withCookie(self::PENANDA, '1')
                ->withSession(['url.intended' => $tujuan])
                ->get('/login')
                ->assertOk()
                ->assertSee(self::PESAN)
                ->assertDontSee(self::LABEL_KEMBALI);

            $xpath = $this->xpath($halaman->getContent());

            $this->assertSame(0, $xpath->query('//a[@data-tautan-kembali]')->length);
            $this->assertStringNotContainsString($tujuan, $halaman->getContent());
        }
    }

    public function test_tamu_biasa_tidak_mendapat_pesan_sesi_berakhir(): void
    {
        $this->get('/keranjang')
            ->assertRedirect(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertDontSee(self::PESAN)
            ->assertDontSee(self::LABEL_KEMBALI);
    }

    public function test_pesan_sesi_berakhir_hanya_tampil_sekali_dan_parameter_redirect_aman_dipakai(): void
    {
        $this->withCookie(self::PENANDA, '1')
            ->get('/login?redirect=/keranjang')
            ->assertOk()
            ->assertSee(self::PESAN)
            ->assertSee(self::LABEL_KEMBALI)
            ->assertSee(url('/keranjang'), false)
            ->assertCookieExpired(self::PENANDA);

        // Setelah cookie dihapus browser (assertCookieExpired), kunjungan
        // berikutnya tidak lagi dianggap sesi berakhir.
        $this->withCookie(self::PENANDA, '0')
            ->get('/login')
            ->assertOk()
            ->assertDontSee(self::PESAN)
            ->assertDontSee(self::LABEL_KEMBALI);
    }

    public function test_skrip_401_mengarahkan_ke_login_dengan_return_url_halaman_sekarang(): void
    {
        $isi = (string) file_get_contents(resource_path('js/sesi.js'));

        foreach (['arahkanKeLogin', 'window.location.assign', 'encodeURIComponent', 'redirect='] as $potongan) {
            $this->assertStringContainsString($potongan, $isi, "Potongan '{$potongan}' tidak ada di sesi.js.");
        }

        foreach ([
            'alamat.js',
            'alamat-asal.js',
            'checkout.js',
            'daftar-draft.js',
            'keranjang.js',
            'pesanan.js',
            'profil.js',
            'voucher.js',
        ] as $berkas) {
            $skrip = (string) file_get_contents(resource_path('js/'.$berkas));
            $this->assertStringContainsString("from './sesi'", $skrip, "{$berkas} belum memakai sesi.js.");
            $this->assertStringContainsString('arahkanKeLogin(', $skrip, "{$berkas} belum memanggil arahkanKeLogin.");
        }
    }

    public function test_kontrak_json_401_tetap_utuh_saat_penanda_sesi_ada(): void
    {
        $this->withCookie(self::PENANDA, '1')
            ->getJson('/keranjang')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }
}
