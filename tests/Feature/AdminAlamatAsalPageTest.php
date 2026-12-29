<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\ShopSetting;
use App\Services\Profil\LokasiDitawarkan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-05 (2/4): alamat asal pengiriman di halaman Kurir & Ongkir.
 * FR-CKOT-04 #1 + FR-PROF-01 #11/#12: alamat jalan + lokasi hasil pencarian
 * berlabel lengkap (CMP-02 autocomplete), bukan diketik bebas. Tanpa lokasi
 * terpilih, alamat tidak bisa disimpan. Kontrak JSON lama tetap utuh.
 */
class AdminAlamatAsalPageTest extends TestCase
{
    use RefreshDatabase;

    /** Pesan persis FR-PROF-01 #11, dirujuk FR-CKOT-04 #1. */
    private const PESAN_LOKASI_TIDAK_DIKENAL = 'Lokasi tidak ditemukan, coba kata kunci lain';

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Ecommerce']);
    }

    /** Lokasi asal hanya sah bila pernah muncul di hasil pencarian (srs.md:174). */
    private function tawarkanLokasi(string $kode = '4816', string $label = 'CIBEUNYING, BANDUNG, JAWA BARAT, 40191'): void
    {
        app(LokasiDitawarkan::class)->catat([
            ['kode_lokasi' => $kode, 'label_lokasi' => $label],
        ]);
    }

    private function aturAlamatTersimpan(
        string $alamatJalan = 'Jl. Cibeunying No. 12',
        string $kode = '4816',
        string $label = 'CIBEUNYING, BANDUNG, JAWA BARAT, 40191',
    ): ShopSetting {
        $setting = new ShopSetting([
            'alamat_jalan' => $alamatJalan,
            'kode_lokasi' => $kode,
            'label_lokasi' => $label,
        ]);
        $setting->id = 1;
        $setting->save();

        return $setting;
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }

    public function test_halaman_kurir_menampilkan_form_alamat_asal_dengan_autocomplete_lokasi(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk()
            ->assertViewIs('admin.kurir.index');

        $xpath = $this->xpath($response->getContent());

        $akar = $xpath->query('//*[@data-halaman-kurir]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('lokasi.cari'), $akar->getAttribute('data-url-lokasi'));
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));

        $bagian = $xpath->query('.//*[@id="alamat-asal"][@data-alamat-asal]', $akar)->item(0);
        $this->assertNotNull($bagian);
        $this->assertStringContainsString('Alamat Asal Pengiriman', $bagian->textContent);

        $form = $xpath->query('.//form[@data-form-alamat-asal]', $bagian)->item(0);
        $this->assertNotNull($form);
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertSame(route('pengaturan-pengiriman.simpan'), $form->getAttribute('action'));
        $this->assertTrue($form->hasAttribute('novalidate'));

        $method = $xpath->query('.//input[@type="hidden"][@name="_method"][@value="PUT"]', $form)->item(0);
        $this->assertNotNull($method);
        $this->assertNotNull($xpath->query('.//input[@type="hidden"][@name="_token"]', $form)->item(0));

        $jalan = $xpath->query('.//textarea[@name="alamat_jalan"]', $form)->item(0);
        $this->assertNotNull($jalan);
        $this->assertTrue($jalan->hasAttribute('required'));
        $this->assertSame('kurir-galat-alamat-jalan', $jalan->getAttribute('aria-describedby'));
        $this->assertSame('', trim($jalan->textContent));

        $labelJalan = $xpath->query('.//label[@for="'.$jalan->getAttribute('id').'"]', $form)->item(0);
        $this->assertNotNull($labelJalan);
        $this->assertStringContainsString('Alamat Jalan', $labelJalan->textContent);

        $cari = $xpath->query('.//input[@data-cari-lokasi]', $form)->item(0);
        $this->assertNotNull($cari);
        $this->assertSame('search', $cari->getAttribute('type'));
        $this->assertSame('off', $cari->getAttribute('autocomplete'));
        $this->assertSame('kurir-galat-kode-lokasi', $cari->getAttribute('aria-describedby'));
        $this->assertSame('', $cari->getAttribute('value'));

        $labelCari = $xpath->query('.//label[@for="'.$cari->getAttribute('id').'"]', $form)->item(0);
        $this->assertNotNull($labelCari);
        $this->assertStringContainsString('Cari lokasi (kecamatan/kelurahan)', $labelCari->textContent);

        $kode = $xpath->query('.//input[@type="hidden"][@name="kode_lokasi"][@data-kode-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($kode);
        $this->assertSame('', $kode->getAttribute('value'));

        $labelInput = $xpath->query('.//input[@type="hidden"][@name="label_lokasi"][@data-label-lokasi-input]', $form)->item(0);
        $this->assertNotNull($labelInput);
        $this->assertSame('', $labelInput->getAttribute('value'));

        $hasil = $xpath->query('.//ul[@data-hasil-lokasi][@role="listbox"]', $form)->item(0);
        $this->assertNotNull($hasil);
        $this->assertTrue($hasil->hasAttribute('hidden'));
        $this->assertSame('Hasil pencarian lokasi', $hasil->getAttribute('aria-label'));

        $pesan = $xpath->query('.//*[@data-pesan-lokasi][@role="status"]', $form)->item(0);
        $this->assertNotNull($pesan);
        $this->assertTrue($pesan->hasAttribute('hidden'));

        $terpilih = $xpath->query('.//*[@data-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($terpilih);
        $this->assertTrue($terpilih->hasAttribute('hidden'));
        $spanTerpilih = $xpath->query('.//*[@data-label-lokasi-terpilih]', $terpilih)->item(0);
        $this->assertNotNull($spanTerpilih);
        $this->assertSame('', trim($spanTerpilih->textContent));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="map-pin"]', $terpilih)->item(0));

        $this->assertNotNull($xpath->query('.//i[@data-lucide="search"]', $form)->item(0));

        foreach ([
            'alamat_jalan' => 'kurir-galat-alamat-jalan',
            'kode_lokasi' => 'kurir-galat-kode-lokasi',
        ] as $field => $id) {
            $galat = $xpath->query(
                './/*[@data-galat-alamat="'.$field.'"][@id="'.$id.'"][@role="alert"][@hidden]',
                $form
            )->item(0);
            $this->assertNotNull($galat, "Kotak galat untuk {$field} tidak ada.");
            $this->assertNotNull($xpath->query('.//i[@data-lucide="circle-alert"]', $galat)->item(0));
            $this->assertNotNull($xpath->query('.//*[@data-teks-galat]', $galat)->item(0));
        }

        $simpan = $xpath->query('.//button[@type="submit"][@data-simpan-alamat-asal]', $form)->item(0);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Alamat Asal', $simpan->textContent);
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//*[@data-label-simpan-alamat-asal]', $simpan)->item(0));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="save"]', $simpan)->item(0));
    }

    public function test_form_alamat_asal_menampilkan_data_tersimpan(): void
    {
        $this->aturAlamatTersimpan();

        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $form = $xpath->query('//form[@data-form-alamat-asal]')->item(0);
        $this->assertNotNull($form);

        $jalan = $xpath->query('.//textarea[@name="alamat_jalan"]', $form)->item(0);
        $this->assertNotNull($jalan);
        $this->assertSame('Jl. Cibeunying No. 12', trim($jalan->textContent));

        $kode = $xpath->query('.//input[@name="kode_lokasi"][@data-kode-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($kode);
        $this->assertSame('4816', $kode->getAttribute('value'));

        $labelInput = $xpath->query('.//input[@name="label_lokasi"][@data-label-lokasi-input]', $form)->item(0);
        $this->assertNotNull($labelInput);
        $this->assertSame('CIBEUNYING, BANDUNG, JAWA BARAT, 40191', $labelInput->getAttribute('value'));

        $cari = $xpath->query('.//input[@data-cari-lokasi]', $form)->item(0);
        $this->assertNotNull($cari);
        $this->assertSame('CIBEUNYING, BANDUNG, JAWA BARAT, 40191', $cari->getAttribute('value'));

        $terpilih = $xpath->query('.//*[@data-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($terpilih);
        $this->assertFalse($terpilih->hasAttribute('hidden'));
        $span = $xpath->query('.//*[@data-label-lokasi-terpilih]', $terpilih)->item(0);
        $this->assertNotNull($span);
        $this->assertSame('CIBEUNYING, BANDUNG, JAWA BARAT, 40191', trim($span->textContent));
    }

    public function test_browser_menyimpan_alamat_asal_dengan_lokasi_terpilih_redirect_dan_flash(): void
    {
        $this->tawarkanLokasi();

        $this->actingAs($this->adminEcommerce())
            ->put('/admin/pengaturan-pengiriman', [
                'alamat_jalan' => '  Jl. Cibeunying No. 12  ',
                'kode_lokasi' => '4816',
                // Label dari klien harus diabaikan; server memakai label tersimpan.
                'label_lokasi' => 'Palsu',
            ])
            ->assertRedirect(route('kurir.index').'#alamat-asal')
            ->assertSessionHas('success', 'Pengaturan pengiriman disimpan');

        $setting = ShopSetting::find(1);
        $this->assertNotNull($setting);
        $this->assertSame('Jl. Cibeunying No. 12', $setting->alamat_jalan);
        $this->assertSame('4816', $setting->kode_lokasi);
        $this->assertSame('CIBEUNYING, BANDUNG, JAWA BARAT, 40191', $setting->label_lokasi);
        $this->assertSame(1, ShopSetting::count());
    }

    public function test_browser_alamat_tanpa_lokasi_ditolak_dan_galat_tampil_di_form(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->put('/admin/pengaturan-pengiriman', ['alamat_jalan' => 'Jl. Cibeunying No. 12'])
            ->assertRedirect(route('kurir.index').'#alamat-asal')
            ->assertSessionHasErrors(['kode_lokasi' => 'Lokasi wajib dipilih']);

        $this->assertSame(0, ShopSetting::count());

        $response = $this->actingAs($admin)
            ->followingRedirects()
            ->put('/admin/pengaturan-pengiriman', ['alamat_jalan' => 'Jl. Cibeunying No. 12'])
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $galat = $xpath->query('//*[@data-galat-alamat="kode_lokasi"][@id="kurir-galat-kode-lokasi"]')->item(0);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Lokasi wajib dipilih', $galat->textContent);

        $jalan = $xpath->query('//textarea[@name="alamat_jalan"]')->item(0);
        $this->assertNotNull($jalan);
        $this->assertSame('Jl. Cibeunying No. 12', trim($jalan->textContent));
    }

    public function test_browser_alamat_kosong_dan_lokasi_kosong_menampilkan_kedua_galat(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->followingRedirects()
            ->put('/admin/pengaturan-pengiriman', ['alamat_jalan' => '   ', 'kode_lokasi' => ''])
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        foreach ([
            'alamat_jalan' => ['kurir-galat-alamat-jalan', 'Alamat jalan wajib diisi'],
            'kode_lokasi' => ['kurir-galat-kode-lokasi', 'Lokasi wajib dipilih'],
        ] as $field => [$id, $pesan]) {
            $galat = $xpath->query('//*[@data-galat-alamat="'.$field.'"][@id="'.$id.'"]')->item(0);
            $this->assertNotNull($galat);
            $this->assertFalse($galat->hasAttribute('hidden'));
            $this->assertStringContainsString($pesan, $galat->textContent);
        }
    }

    public function test_browser_kode_lokasi_yang_tidak_pernah_ditawarkan_diisi_galat_spesifik(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->put('/admin/pengaturan-pengiriman', [
                'alamat_jalan' => 'Jl. Cibeunying No. 12',
                'kode_lokasi' => '9999',
            ])
            ->assertRedirect(route('kurir.index').'#alamat-asal')
            ->assertSessionHasErrors(['kode_lokasi' => self::PESAN_LOKASI_TIDAK_DIKENAL]);

        $this->assertSame(0, ShopSetting::count());
    }

    public function test_browser_get_pengaturan_pengiriman_diarahkan_ke_bagian_alamat_asal(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/pengaturan-pengiriman')
            ->assertRedirect(route('kurir.index').'#alamat-asal');

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/pengaturan-pengiriman')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_alamat_asal_dan_pengaturan_pengiriman_hanya_untuk_admin_ecommerce(): void
    {
        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get('/admin/pengaturan-pengiriman')
                ->assertForbidden();

            $this->actingAs($akun)
                ->put('/admin/pengaturan-pengiriman', [
                    'alamat_jalan' => 'Jl. Cibeunying No. 12',
                    'kode_lokasi' => '4816',
                ])
                ->assertForbidden();
        }

        auth()->logout();

        $this->get('/admin/kurir')->assertRedirect(route('login'));
        $this->put('/admin/pengaturan-pengiriman', [
            'alamat_jalan' => 'Jl. Cibeunying No. 12',
            'kode_lokasi' => '4816',
        ])->assertRedirect(route('login'));
    }

    public function test_skrip_alamat_asal_memuat_kontrak_autocomplete_dan_validasi(): void
    {
        $path = resource_path('js/alamat-asal.js');
        $this->assertFileExists($path);

        $js = file_get_contents($path);
        $app = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString("import './alamat-asal';", $app);

        foreach ([
            'data-form-alamat-asal',
            'data-url-lokasi',
            'data-url-login',
            'data-cari-lokasi',
            'data-hasil-lokasi',
            'data-pilih-lokasi',
            'data-kode-lokasi',
            'data-label-lokasi',
            'data-kode-lokasi-terpilih',
            'data-label-lokasi-input',
            'data-lokasi-terpilih',
            'data-label-lokasi-terpilih',
            'data-pesan-lokasi',
            'data-galat-alamat',
            'data-teks-galat',
            'data-simpan-alamat-asal',
            'data-label-simpan-alamat-asal',
            'data-button-idle',
            'data-button-loading',
            'window.axios.get',
            'Lokasi tidak ditemukan, coba kata kunci lain',
            'Layanan lokasi sedang bermasalah, silakan coba lagi',
            'Alamat jalan wajib diisi',
            'Lokasi wajib dipilih',
            'Menyimpan...',
            'setTimeout',
            '=== 401',
            'aria-busy',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di alamat-asal.js.");
        }
    }
}
