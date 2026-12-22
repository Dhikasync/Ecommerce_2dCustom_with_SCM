<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Profil\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-PROF-01 langkah 5: Daftar Alamat (FR-PROF-01 #4/#6/#7).
 * - Browser mendapat halaman Blade; permintaan JSON tetap kontrak lama.
 * - Sidebar profil aktif di Daftar Alamat.
 * - Kartu alamat menampilkan data + badge Utama, aksi utama/ubah/hapus.
 * - Hapus hanya tampil bila alamat lebih dari satu, dengan modal konfirmasi CMP-09.
 */
class AlamatStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login_saat_membuka_daftar_alamat(): void
    {
        $this->get('/profil/alamat')->assertRedirect(route('login'));
    }

    public function test_browser_menampilkan_daftar_alamat_dengan_kartu_aksi_dan_modal(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $utama = $this->buatAlamat($user, ['is_utama' => true]);
        $kedua = $this->buatAlamat($user, [
            'nama_penerima' => 'Siti Aminah',
            'no_hp' => '+628111111111',
            'alamat_lengkap' => 'Jl. Dharmawangsa No. 5',
            'kode_lokasi' => '2274',
            'label_lokasi' => 'KETABANG, GENTENG, SURABAYA, JAWA TIMUR, 60272',
            'is_utama' => false,
        ]);

        $response = $this->actingAs($user)
            ->get('/profil/alamat')
            ->assertOk()
            ->assertViewIs('storefront.profil.alamat')
            ->assertHeader('Cache-Control', 'no-store, private');

        $xpath = $this->xpath($response->getContent());

        $akar = $xpath->query('//*[@data-halaman-alamat]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));

        $skeleton = $xpath->query('.//*[@data-alamat-skeleton]', $akar)->item(0);
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-alamat]', $skeleton)->item(0));

        $nav = $xpath->query('//*[@data-nav-profil]')->item(0);
        $this->assertNotNull($nav);
        $this->assertSame(5, $xpath->query('.//a[@data-tab-profil]', $nav)->length);

        $tabAlamat = $xpath->query('.//a[@data-tab-profil="alamat"]', $nav)->item(0);
        $this->assertNotNull($tabAlamat);
        $this->assertSame('page', $tabAlamat->getAttribute('aria-current'));
        $this->assertFalse($xpath->query('.//a[@data-tab-profil="profil"]', $nav)->item(0)->hasAttribute('aria-current'));

        $this->assertStringContainsString('Daftar Alamat', $xpath->query('//h1')->item(0)->textContent);

        $kartu = $xpath->query('//*[@data-kartu-alamat]');
        $this->assertSame(2, $kartu->length);

        $kartuUtama = $kartu->item(0);
        $this->assertSame((string) $utama->getKey(), $kartuUtama->getAttribute('data-id'));
        $this->assertStringContainsString('Budi Santoso', $kartuUtama->textContent);
        $this->assertStringContainsString('+628123456789', $kartuUtama->textContent);
        $this->assertStringContainsString('Jl. Airlangga No. 10', $kartuUtama->textContent);
        $this->assertStringContainsString('AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286', $kartuUtama->textContent);

        $badge = $xpath->query('.//*[@data-badge-utama]', $kartuUtama)->item(0);
        $this->assertNotNull($badge);
        $this->assertStringContainsString('Utama', $badge->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-jadikan-utama]', $kartuUtama)->length);

        $ubahUtama = $xpath->query('.//*[@data-ubah-alamat]', $kartuUtama)->item(0);
        $this->assertNotNull($ubahUtama);
        $this->assertSame(route('alamat.update', $utama->getKey()), $ubahUtama->getAttribute('data-url'));
        $this->assertSame('secondary', $ubahUtama->getAttribute('data-varian'));
        $this->assertStringContainsString('Ubah', $ubahUtama->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="pencil"]', $ubahUtama)->item(0));

        $hapusUtama = $xpath->query('.//*[@data-hapus-alamat]', $kartuUtama)->item(0);
        $this->assertNotNull($hapusUtama);
        $this->assertSame(route('alamat.destroy', $utama->getKey()), $hapusUtama->getAttribute('data-url'));
        $this->assertSame('destructive', $hapusUtama->getAttribute('data-varian'));
        $this->assertStringContainsString('Hapus', $hapusUtama->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="trash-2"]', $hapusUtama)->item(0));

        $kartuKedua = $kartu->item(1);
        $this->assertSame((string) $kedua->getKey(), $kartuKedua->getAttribute('data-id'));
        $this->assertStringContainsString('Siti Aminah', $kartuKedua->textContent);
        $this->assertStringContainsString('Jl. Dharmawangsa No. 5', $kartuKedua->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-badge-utama]', $kartuKedua)->length);

        $jadikanUtama = $xpath->query('.//*[@data-jadikan-utama]', $kartuKedua)->item(0);
        $this->assertNotNull($jadikanUtama);
        $this->assertSame(route('alamat.utama', $kedua->getKey()), $jadikanUtama->getAttribute('data-url'));
        $this->assertSame('secondary', $jadikanUtama->getAttribute('data-varian'));
        $this->assertStringContainsString('Jadikan Alamat Utama', $jadikanUtama->textContent);

        $ubahKedua = $xpath->query('.//*[@data-ubah-alamat]', $kartuKedua)->item(0);
        $this->assertNotNull($ubahKedua);
        $this->assertSame(route('alamat.update', $kedua->getKey()), $ubahKedua->getAttribute('data-url'));

        $hapusKedua = $xpath->query('.//*[@data-hapus-alamat]', $kartuKedua)->item(0);
        $this->assertNotNull($hapusKedua);
        $this->assertSame(route('alamat.destroy', $kedua->getKey()), $hapusKedua->getAttribute('data-url'));

        $tambah = $xpath->query('//*[@data-tambah-alamat]')->item(0);
        $this->assertNotNull($tambah);
        $this->assertSame('primary', $tambah->getAttribute('data-varian'));
        $this->assertStringContainsString('Tambah Alamat Baru', $tambah->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="plus"]', $tambah)->item(0));

        // Satu tombol Primary per layar.
        $this->assertSame(1, $xpath->query('//*[@data-varian="primary"]')->length);

        $dialog = $xpath->query('//dialog[@data-dialog-hapus-alamat]')->item(0);
        $this->assertNotNull($dialog);
        $this->assertStringContainsString('Hapus Alamat?', $dialog->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-tutup-hapus-alamat]', $dialog)->item(0));
        $this->assertNotNull($xpath->query('.//*[@data-nama-hapus-alamat]', $dialog)->item(0));

        $batal = $xpath->query('.//*[@data-batal-hapus-alamat]', $dialog)->item(0);
        $this->assertNotNull($batal);
        $this->assertStringContainsString('Batal', $batal->textContent);

        $konfirmasi = $xpath->query('.//*[@data-konfirmasi-hapus-alamat]', $dialog)->item(0);
        $this->assertNotNull($konfirmasi);
        $this->assertSame('destructive', $konfirmasi->getAttribute('data-varian'));
        $this->assertStringContainsString('Ya, Hapus', $konfirmasi->textContent);

        $galat = $xpath->query('.//*[@data-error-hapus-alamat]', $dialog)->item(0);
        $this->assertNotNull($galat);
        $this->assertSame('alert', $galat->getAttribute('role'));
        $this->assertTrue($galat->hasAttribute('hidden'));

        $this->assertNotNull($xpath->query('//*[@data-toast]')->item(0));
    }

    public function test_alamat_tunggal_tidak_menampilkan_tombol_hapus(): void
    {
        $user = User::factory()->create();
        $this->buatAlamat($user, ['is_utama' => true]);

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil/alamat')->assertOk()->getContent()
        );

        $this->assertSame(1, $xpath->query('//*[@data-kartu-alamat]')->length);
        $this->assertNotNull($xpath->query('//*[@data-badge-utama]')->item(0));
        $this->assertSame(0, $xpath->query('//*[@data-hapus-alamat]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-jadikan-utama]')->length);
        $this->assertNotNull($xpath->query('//*[@data-tambah-alamat]')->item(0));
    }

    public function test_daftar_alamat_kosong_menampilkan_empty_state_dan_tombol_tambah(): void
    {
        $user = User::factory()->create();

        $xpath = $this->xpath(
            $this->actingAs($user)->get('/profil/alamat')->assertOk()->getContent()
        );

        $kosong = $xpath->query('//*[@data-alamat-kosong]')->item(0);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada alamat', $kosong->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-kartu-alamat]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-hapus-alamat]')->length);
        $this->assertNotNull($xpath->query('//*[@data-tambah-alamat]')->item(0));
    }

    public function test_respons_json_daftar_alamat_tidak_berubah(): void
    {
        $user = User::factory()->create();
        $alamat = $this->buatAlamat($user, ['is_utama' => true]);

        $this->actingAs($user)
            ->getJson('/profil/alamat')
            ->assertOk()
            ->assertExactJson([
                'data' => [[
                    'id' => $alamat->getKey(),
                    'nama_penerima' => 'Budi Santoso',
                    'no_hp' => '+628123456789',
                    'alamat_lengkap' => 'Jl. Airlangga No. 10',
                    'kode_lokasi' => '1140',
                    'label_lokasi' => 'AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286',
                    'is_utama' => true,
                ]],
            ]);
    }

    public function test_skrip_alamat_terdaftar_dan_memuat_kontrak_utama_hapus(): void
    {
        $this->assertFileExists(resource_path('js/alamat.js'));

        $js = file_get_contents(resource_path('js/alamat.js'));

        foreach ([
            'data-halaman-alamat',
            'data-url-login',
            'data-jadikan-utama',
            'data-hapus-alamat',
            'data-dialog-hapus-alamat',
            'data-form-hapus-alamat',
            'data-tutup-hapus-alamat',
            'data-batal-hapus-alamat',
            'data-konfirmasi-hapus-alamat',
            'data-nama-hapus-alamat',
            'data-error-hapus-alamat',
            'data-label-hapus-alamat',
            'showModal',
            'window.axios.put',
            'window.axios.delete',
            'Alamat utama berhasil ditetapkan',
            'Alamat berhasil dihapus',
            'Menghapus...',
            'window.location.reload',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
            'pasangIkon',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di alamat.js.");
        }

        $this->assertStringContainsString(
            "import './alamat'",
            file_get_contents(resource_path('js/app.js'))
        );
    }

    private function buatAlamat(User $user, array $ganti = []): Address
    {
        return Address::create($ganti + [
            'user_id' => $user->getKey(),
            'nama_penerima' => 'Budi Santoso',
            'no_hp' => '+628123456789',
            'alamat_lengkap' => 'Jl. Airlangga No. 10',
            'kode_lokasi' => '1140',
            'label_lokasi' => 'AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286',
            'is_utama' => false,
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
