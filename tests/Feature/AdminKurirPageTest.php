<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-05 (1/4): halaman Kurir & Ongkir — daftar layanan kurir.
 * FR-CKOT-04 #2-#4: Admin Ecommerce melihat nama, layanan, dan status
 * Aktif/Nonaktif, lalu mengaktifkan atau menonaktifkan layanan. Minimal satu
 * layanan harus tetap aktif; menonaktifkan yang terakhir ditolak dengan pesan
 * spesifik. Kontrak JSON lama tetap utuh lewat content negotiation.
 */
class AdminKurirPageTest extends TestCase
{
    use RefreshDatabase;

    /** Pesan persis FR-CKOT-04 #4. */
    private const PESAN_MINIMAL_SATU = 'Minimal satu layanan kurir harus aktif';

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Ecommerce']);
    }

    private function kurir(
        string $kode = 'jne',
        string $nama = 'JNE',
        string $layanan = 'REG',
        bool $aktif = false,
    ): Courier {
        return Courier::create([
            'kode' => $kode,
            'nama' => $nama,
            'layanan' => $layanan,
            'is_aktif' => $aktif,
        ]);
    }

    public function test_halaman_kurir_merender_layout_admin_daftar_layanan_dan_sidebar_aktif(): void
    {
        $aktif = $this->kurir('jne', 'JNE', 'REG', true);
        $nonaktif = $this->kurir('jne', 'JNE', 'YES', false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk()
            ->assertViewIs('admin.kurir.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-halaman-kurir', false)
            ->assertSee('Kurir &amp; Ongkir', false)
            ->assertDontSee('Kurir &amp;amp; Ongkir', false)
            ->assertSee('Layanan Kurir')
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('kurir.index').'"', false)
            ->assertSeeInOrder(['Kurir', 'Layanan', 'Status', 'Aksi'])
            ->assertSee('JNE')
            ->assertSee('REG')
            ->assertSee('YES')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertSee('data-baris-kurir="'.$aktif->id.'"', false)
            ->assertSee('data-baris-kurir="'.$nonaktif->id.'"', false)
            ->assertSee('data-status-kurir', false)
            ->assertSee('data-status="aktif"', false)
            ->assertSee('data-status="nonaktif"', false)
            ->assertSee('data-form-kurir-nonaktif', false)
            ->assertSee('data-form-kurir-aktif', false)
            ->assertSee('action="'.route('kurir.nonaktif', $aktif->id).'"', false)
            ->assertSee('action="'.route('kurir.aktif', $nonaktif->id).'"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('Nonaktifkan')
            ->assertSee('Aktifkan')
            ->assertSee('data-kurir-skeleton', false)
            ->assertSee('data-tabel-kurir-wrapper', false)
            ->assertSee('data-dialog-kurir', false)
            ->assertSee('data-konfirmasi-nonaktif-kurir', false)
            ->assertSee('data-batal-dialog-kurir', false)
            ->assertSee('data-tutup-dialog-kurir', false)
            ->assertSee('data-konten-terakhir-kurir', false)
            ->assertSee(self::PESAN_MINIMAL_SATU)
            ->assertDontSee('data-banner-kurir-kosong', false);
    }

    public function test_banner_amber_dan_aksi_aktifkan_tampil_saat_tidak_ada_kurir_aktif(): void
    {
        $this->kurir('jne', 'JNE', 'REG', false);
        $this->kurir('pos', 'POS', 'Pos Reguler', false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk()
            ->assertSee('data-banner-kurir-kosong', false)
            ->assertSee('Tidak ada layanan kurir aktif')
            ->assertSee('Aktifkan Kurir')
            ->assertSee('data-lucide="triangle-alert"', false)
            ->assertSee('bg-warning/10', false)
            ->assertSee('href="#daftar-kurir"', false);
    }

    public function test_daftar_kurir_kosong_menampilkan_empty_state(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk()
            ->assertSee('data-kurir-kosong', false)
            ->assertSee('Belum ada layanan kurir')
            ->assertDontSee('data-tabel-kurir-wrapper', false);
    }

    public function test_tombol_nonaktif_ditandai_terakhir_hanya_saat_tersisa_satu_layanan_aktif(): void
    {
        $satu = $this->kurir('jne', 'JNE', 'REG', true);
        $this->kurir('pos', 'POS', 'Pos Reguler', false);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk()
            ->assertSee('data-baris-kurir="'.$satu->id.'"', false)
            ->assertSee('data-kurir-terakhir="true"', false)
            ->assertSee('data-kurir-nama="JNE"', false)
            ->assertSee('data-kurir-layanan="REG"', false);

        $this->kurir('jne', 'JNE', 'YES', true);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/kurir')
            ->assertOk()
            ->assertDontSee('data-kurir-terakhir="true"', false)
            ->assertSee('data-kurir-terakhir="false"', false);
    }

    public function test_browser_mengaktifkan_layanan_kurir_redirect_dan_flash(): void
    {
        $kurir = $this->kurir('jne', 'JNE', 'REG', false);

        $this->actingAs($this->adminEcommerce())
            ->put('/admin/kurir/'.$kurir->id.'/aktif')
            ->assertRedirect(route('kurir.index'))
            ->assertSessionHas('success', 'Layanan kurir diaktifkan');

        $this->assertTrue($kurir->refresh()->is_aktif);
    }

    public function test_browser_menonaktifkan_layanan_kurir_redirect_dan_flash(): void
    {
        $tetapAktif = $this->kurir('pos', 'POS', 'Pos Reguler', true);
        $dimatikan = $this->kurir('jne', 'JNE', 'YES', true);

        $this->actingAs($this->adminEcommerce())
            ->put('/admin/kurir/'.$dimatikan->id.'/nonaktif')
            ->assertRedirect(route('kurir.index'))
            ->assertSessionHas('success', 'Layanan kurir dinonaktifkan');

        $this->assertFalse($dimatikan->refresh()->is_aktif);
        $this->assertTrue($tetapAktif->refresh()->is_aktif);
    }

    public function test_browser_menonaktifkan_layanan_terakhir_ditolak_dengan_flash_error(): void
    {
        $terakhir = $this->kurir('jne', 'JNE', 'REG', true);

        $this->actingAs($this->adminEcommerce())
            ->put('/admin/kurir/'.$terakhir->id.'/nonaktif')
            ->assertRedirect(route('kurir.index'))
            ->assertSessionHas('error', self::PESAN_MINIMAL_SATU);

        $this->assertTrue($terakhir->refresh()->is_aktif);
    }

    public function test_kontrak_json_lama_tetap_utuh_untuk_daftar_aktif_dan_nonaktif(): void
    {
        $admin = $this->adminEcommerce();
        $terakhir = $this->kurir('jne', 'JNE', 'REG', true);

        $this->actingAs($admin)
            ->getJson('/admin/kurir')
            ->assertOk()
            ->assertJsonPath('data.0.id', $terakhir->id)
            ->assertJsonPath('data.0.is_aktif', true);

        $this->actingAs($admin)
            ->putJson('/admin/kurir/'.$terakhir->id.'/nonaktif')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_MINIMAL_SATU);
    }

    public function test_kurir_tidak_dikenal_untuk_browser_dibalas_404(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->put('/admin/kurir/999/aktif')
            ->assertNotFound();
    }

    public function test_halaman_kurir_hanya_bisa_dibuka_admin_ecommerce_dan_guest_diarahkan_login(): void
    {
        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get('/admin/kurir')
                ->assertForbidden();
        }

        auth()->logout();

        $this->get('/admin/kurir')
            ->assertRedirect(route('login'));
    }
}
