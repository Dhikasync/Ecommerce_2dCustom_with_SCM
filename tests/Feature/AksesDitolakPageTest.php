<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-LINTAS: layar 403 Akses Ditolak.
 * SCREEN-SPECIFICATION.md bagian 22: ikon lock 24 px, judul "Akses Ditolak",
 * penjelasan singkat, tombol "Kembali ke Halaman Utama" sesuai role.
 * Kontrak JSON lama untuk permintaan JSON tetap utuh.
 */
class AksesDitolakPageTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $role = 'user'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_user_yang_membuka_url_admin_mendapat_halaman_403_dengan_tombol_ke_beranda(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->get('/admin/produk')
            ->assertForbidden()
            ->assertSee('data-halaman-403', false)
            ->assertSee('data-storefront-header', false)
            ->assertSee('data-lucide="lock"', false)
            ->assertSee('Akses Ditolak')
            ->assertSee('Anda tidak memiliki akses ke halaman ini')
            ->assertSee('Kembali ke Halaman Utama')
            ->assertSee('href="'.e(route('home')).'"', false)
            ->assertSee('min-h-[44px]', false);
    }

    public function test_admin_scm_yang_membuka_url_ecommerce_mendapat_403_dengan_tombol_ke_stok_gudang(): void
    {
        $adminScm = $this->pengguna('admin_scm');

        $this->actingAs($adminScm)
            ->get('/admin/produk')
            ->assertForbidden()
            ->assertSee('data-admin-layout', false)
            ->assertSee('Akses Ditolak')
            ->assertSee('Anda tidak memiliki akses ke halaman ini')
            ->assertSee('Kembali ke Halaman Utama')
            ->assertSee('href="'.e(route('admin.stok.index')).'"', false)
            ->assertDontSee('href="'.e(route('home')).'"', false);
    }

    public function test_admin_ecommerce_yang_membuka_url_scm_mendapat_403_dengan_tombol_ke_antrian_pesanan(): void
    {
        $admin = $this->pengguna('admin_ecommerce');

        $this->actingAs($admin)
            ->get('/admin/stok')
            ->assertForbidden()
            ->assertSee('data-admin-layout', false)
            ->assertSee('Akses Ditolak')
            ->assertSee('Anda tidak memiliki akses ke halaman ini')
            ->assertSee('Kembali ke Halaman Utama')
            ->assertSee('href="'.e(route('admin.pesanan.index')).'"', false)
            ->assertDontSee('href="'.e(route('home')).'"', false);
    }

    public function test_permintaan_json_tetap_mendapat_kontrak_json_lama(): void
    {
        $user = $this->pengguna();
        $adminScm = $this->pengguna('admin_scm');
        $admin = $this->pengguna('admin_ecommerce');

        $this->actingAs($user)
            ->getJson('/admin/produk')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Anda tidak memiliki akses ke halaman ini']);

        $this->actingAs($adminScm)
            ->getJson('/admin/produk')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Anda tidak memiliki akses ke halaman ini']);

        $this->actingAs($admin)
            ->getJson('/admin/stok')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Anda tidak memiliki akses ke halaman ini']);
    }

    public function test_ikon_lock_berukuran_24_px_dan_terdaftar_di_bundel_ikon(): void
    {
        $user = $this->pengguna();

        $html = $this->actingAs($user)
            ->get('/admin/produk')
            ->assertForbidden()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<i[^>]*data-lucide="lock"[^>]*class="[^"]*h-6[^"]*w-6[^"]*"/',
            $html,
        );

        $ikon = file_get_contents(resource_path('js/icons.js'));
        $this->assertSame(2, preg_match_all('/\bLock\b/', (string) $ikon));
    }

    public function test_tamu_yang_membuka_url_admin_tetap_diarahkan_ke_login_bukan_halaman_403(): void
    {
        $this->get('/admin/produk')->assertRedirect(route('login'));
    }
}
