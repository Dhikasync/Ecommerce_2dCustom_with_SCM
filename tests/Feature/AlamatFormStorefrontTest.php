<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Profil\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-PROF-01 langkah 6: tambah & ubah alamat dengan pencarian lokasi
 * (FR-PROF-01 #4/#5/#11/#12). Form berada di modal CMP-09, lokasi hanya
 * bisa dipilih dari hasil pencarian server (CMP-02 autocomplete).
 */
class AlamatFormStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_alamat_menyediakan_modal_form_tambah_ubah_dan_autocomplete_lokasi(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $alamat = Address::create([
            'user_id' => $user->getKey(),
            'nama_penerima' => 'Budi Santoso',
            'no_hp' => '+628123456789',
            'alamat_lengkap' => 'Jl. Airlangga No. 10',
            'kode_lokasi' => '1140',
            'label_lokasi' => 'AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286',
            'is_utama' => true,
        ]);

        $response = $this->actingAs($user)
            ->get('/profil/alamat')
            ->assertOk()
            ->assertViewIs('storefront.profil.alamat');

        $xpath = $this->xpath($response->getContent());

        $akar = $xpath->query('//*[@data-halaman-alamat]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('alamat.store'), $akar->getAttribute('data-url-store'));
        $this->assertSame(route('lokasi.cari'), $akar->getAttribute('data-url-lokasi'));

        $dialog = $xpath->query('.//dialog[@data-dialog-alamat]', $akar)->item(0);
        $this->assertNotNull($dialog);
        $this->assertSame('judul-form-alamat', $dialog->getAttribute('aria-labelledby'));
        $this->assertFalse($dialog->hasAttribute('open'));

        $form = $xpath->query('.//form[@data-form-alamat]', $dialog)->item(0);
        $this->assertNotNull($form);
        $this->assertTrue($form->hasAttribute('novalidate'));

        $judul = $xpath->query('.//*[@id="judul-form-alamat"][@data-judul-form-alamat]', $dialog)->item(0);
        $this->assertNotNull($judul);
        $this->assertStringContainsString('Tambah Alamat Baru', $judul->textContent);

        $nama = $xpath->query('.//input[@name="nama_penerima"]', $form)->item(0);
        $this->assertNotNull($nama);
        $this->assertSame('text', $nama->getAttribute('type'));
        $this->assertTrue($nama->hasAttribute('required'));
        $this->assertSame('255', $nama->getAttribute('maxlength'));
        $this->assertSame('profil-galat-nama-penerima', $nama->getAttribute('aria-describedby'));

        $hp = $xpath->query('.//input[@name="no_hp"]', $form)->item(0);
        $this->assertNotNull($hp);
        $this->assertSame('tel', $hp->getAttribute('type'));
        $this->assertTrue($hp->hasAttribute('required'));
        $this->assertSame('profil-galat-no-hp', $hp->getAttribute('aria-describedby'));

        $jalan = $xpath->query('.//textarea[@name="alamat_lengkap"]', $form)->item(0);
        $this->assertNotNull($jalan);
        $this->assertTrue($jalan->hasAttribute('required'));
        $this->assertSame('profil-galat-alamat-lengkap', $jalan->getAttribute('aria-describedby'));

        $cari = $xpath->query('.//input[@data-cari-lokasi]', $form)->item(0);
        $this->assertNotNull($cari);
        $this->assertSame('search', $cari->getAttribute('type'));
        $this->assertSame('off', $cari->getAttribute('autocomplete'));
        $this->assertSame('profil-galat-kode-lokasi', $cari->getAttribute('aria-describedby'));

        $labelCari = $xpath->query('.//label[@for="'.$cari->getAttribute('id').'"]', $form)->item(0);
        $this->assertNotNull($labelCari);
        $this->assertStringContainsString('Cari lokasi (kecamatan/kelurahan)', $labelCari->textContent);

        $kode = $xpath->query('.//input[@type="hidden"][@name="kode_lokasi"][@data-kode-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($kode);

        $hasil = $xpath->query('.//*[@data-hasil-lokasi]', $form)->item(0);
        $this->assertNotNull($hasil);
        $this->assertTrue($hasil->hasAttribute('hidden'));
        $this->assertSame('listbox', $hasil->getAttribute('role'));

        $pesanLokasi = $xpath->query('.//*[@data-pesan-lokasi]', $form)->item(0);
        $this->assertNotNull($pesanLokasi);
        $this->assertTrue($pesanLokasi->hasAttribute('hidden'));
        $this->assertSame('status', $pesanLokasi->getAttribute('role'));

        $terpilih = $xpath->query('.//*[@data-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($terpilih);
        $this->assertTrue($terpilih->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-label-lokasi-terpilih]', $terpilih)->item(0));

        foreach ([
            'nama_penerima' => 'profil-galat-nama-penerima',
            'no_hp' => 'profil-galat-no-hp',
            'alamat_lengkap' => 'profil-galat-alamat-lengkap',
            'kode_lokasi' => 'profil-galat-kode-lokasi',
        ] as $field => $id) {
            $galat = $xpath->query(
                './/*[@data-galat-alamat="'.$field.'"][@id="'.$id.'"][@role="alert"][@hidden]',
                $form
            )->item(0);
            $this->assertNotNull($galat, "Kotak galat untuk {$field} tidak ada.");
            $this->assertNotNull($xpath->query('.//i[@data-lucide="circle-alert"]', $galat)->item(0));
            $this->assertNotNull($xpath->query('.//*[@data-teks-galat]', $galat)->item(0));
        }

        $pesanForm = $xpath->query('.//*[@data-pesan-form-alamat][@role="alert"][@hidden]', $form)->item(0);
        $this->assertNotNull($pesanForm);

        $simpan = $xpath->query('.//button[@type="submit"][@data-simpan-alamat]', $form)->item(0);
        $this->assertNotNull($simpan);
        $this->assertNotNull($xpath->query('.//*[@data-label-simpan-alamat]', $simpan)->item(0));
        $this->assertStringContainsString('Simpan Alamat', $simpan->textContent);
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));

        $this->assertGreaterThanOrEqual(1, $xpath->query('.//button[@data-tutup-form-alamat]', $form)->length);

        $ubah = $xpath->query('.//*[@data-ubah-alamat]', $akar)->item(0);
        $this->assertNotNull($ubah);
        $this->assertSame(route('alamat.update', $alamat->getKey()), $ubah->getAttribute('data-url'));
        $this->assertSame('Budi Santoso', $ubah->getAttribute('data-nama-penerima'));
        $this->assertSame('+628123456789', $ubah->getAttribute('data-no-hp'));
        $this->assertSame('Jl. Airlangga No. 10', $ubah->getAttribute('data-alamat-lengkap'));
        $this->assertSame('1140', $ubah->getAttribute('data-kode-lokasi'));
        $this->assertSame(
            'AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286',
            $ubah->getAttribute('data-label-lokasi')
        );
    }

    public function test_tombol_ubah_alamat_tanpa_lokasi_membawa_atribut_lokasi_kosong(): void
    {
        $user = User::factory()->create();

        Address::create([
            'user_id' => $user->getKey(),
            'nama_penerima' => 'Budi Santoso',
            'no_hp' => '+628123456789',
            'alamat_lengkap' => 'Jl. Airlangga No. 10',
            'kode_lokasi' => null,
            'label_lokasi' => null,
            'is_utama' => true,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil/alamat')->assertOk()->getContent()
        );

        $ubah = $xpath->query('//*[@data-ubah-alamat]')->item(0);
        $this->assertNotNull($ubah);
        $this->assertSame('', $ubah->getAttribute('data-kode-lokasi'));
        $this->assertSame('', $ubah->getAttribute('data-label-lokasi'));
    }

    public function test_skrip_alamat_memuat_kontrak_form_tambah_ubah_dan_lokasi(): void
    {
        $js = file_get_contents(resource_path('js/alamat.js'));

        foreach ([
            'data-halaman-alamat',
            'data-url-lokasi',
            'data-url-store',
            'data-tambah-alamat',
            'data-ubah-alamat',
            'data-dialog-alamat',
            'data-form-alamat',
            'data-judul-form-alamat',
            'data-tutup-form-alamat',
            'data-cari-lokasi',
            'data-hasil-lokasi',
            'data-pilih-lokasi',
            'data-kode-lokasi',
            'data-label-lokasi',
            'data-kode-lokasi-terpilih',
            'data-lokasi-terpilih',
            'data-label-lokasi-terpilih',
            'data-pesan-lokasi',
            'data-simpan-alamat',
            'data-label-simpan-alamat',
            'data-galat-alamat',
            'data-teks-galat',
            'data-pesan-form-alamat',
            'data-nama-penerima',
            'data-no-hp',
            'data-alamat-lengkap',
            'nama_penerima',
            'no_hp',
            'alamat_lengkap',
            'kode_lokasi',
            'label_lokasi',
            'window.axios.get',
            'window.axios.post',
            'window.axios.put',
            'Lokasi tidak ditemukan, coba kata kunci lain',
            'Layanan lokasi sedang bermasalah, silakan coba lagi',
            'Lokasi wajib dipilih',
            'Nama penerima wajib diisi',
            'Nomor telepon wajib diisi',
            'Alamat lengkap wajib diisi',
            'Format nomor telepon tidak valid',
            'Alamat berhasil ditambahkan',
            'Alamat berhasil diperbarui',
            'Gagal menyimpan alamat. Silakan coba lagi.',
            'Menyimpan Alamat...',
            'Simpan Alamat',
            'Tambah Alamat Baru',
            'Ubah Alamat',
            'setTimeout',
            'showModal',
            'window.location.reload',
            '=== 401',
            'aria-busy',
            'pasangIkon',
            'tampilkanToast',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di alamat.js.");
        }
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
