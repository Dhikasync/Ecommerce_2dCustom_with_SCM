<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-AUTH-01 / FR-AUTH-01 #5: setelah login berhasil, Admin diarahkan ke
 * halaman utama sesuai role-nya. Dashboard Ecommerce dan Dashboard SCM
 * sudah dibangun, jadi Admin Ecommerce ke /admin/ecommerce/dashboard dan
 * Admin SCM ke /admin/scm/dashboard.
 */
class AdminLoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role, string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => 'rahasia123',
            'role' => $role,
        ]);
    }

    public function test_admin_ecommerce_diarahkan_ke_dashboard_setelah_login(): void
    {
        $admin = $this->admin('admin_ecommerce', 'admin-ecommerce@example.test');

        $this->postJson('/login', [
            'email' => 'admin-ecommerce@example.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Login berhasil',
                'user' => [
                    'id' => $admin->id,
                    'role' => 'admin_ecommerce',
                ],
                'redirect' => url('/admin/ecommerce/dashboard'),
            ]);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_scm_diarahkan_ke_dashboard_scm_setelah_login(): void
    {
        $admin = $this->admin('admin_scm', 'admin-scm@example.test');

        $this->postJson('/login', [
            'email' => 'admin-scm@example.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Login berhasil',
                'user' => [
                    'id' => $admin->id,
                    'role' => 'admin_scm',
                ],
                'redirect' => url('/admin/scm/dashboard'),
            ]);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_tetap_kembali_ke_halaman_yang_diminta_jika_aman(): void
    {
        $admin = $this->admin('admin_ecommerce', 'admin-ecommerce@example.test');

        $this->withSession(['url.intended' => url('/admin/pesanan')])
            ->postJson('/login', [
                'email' => 'admin-ecommerce@example.test',
                'password' => 'rahasia123',
            ])
            ->assertOk()
            ->assertJson(['redirect' => url('/admin/pesanan')]);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_tujuan_host_asing_untuk_admin_diarahkan_ke_halaman_utama_role(): void
    {
        $admin = $this->admin('admin_scm', 'admin-scm@example.test');

        $this->withSession(['url.intended' => 'https://situs-palsu.example/masuk'])
            ->postJson('/login', [
                'email' => 'admin-scm@example.test',
                'password' => 'rahasia123',
            ])
            ->assertOk()
            ->assertJson(['redirect' => url('/admin/scm/dashboard')]);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_biasa_tetap_diarahkan_ke_halaman_utama_storefront(): void
    {
        $user = $this->admin('user', 'user@example.test');

        $this->postJson('/login', [
            'email' => 'user@example.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_ecommerce_yang_sudah_login_diarahkan_dari_login_admin_ke_dashboard(): void
    {
        $admin = $this->admin('admin_ecommerce', 'admin-ecommerce@example.test');

        $this->actingAs($admin)
            ->get('/admin/login')
            ->assertRedirect(url('/admin/ecommerce/dashboard'));
    }

    public function test_admin_scm_yang_sudah_login_diarahkan_dari_login_storefront_ke_dashboard_scm(): void
    {
        $admin = $this->admin('admin_scm', 'admin-scm@example.test');

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect(url('/admin/scm/dashboard'));
    }

    public function test_user_yang_sudah_login_diarahkan_dari_login_admin_ke_storefront(): void
    {
        $user = $this->admin('user', 'user@example.test');

        $this->actingAs($user)
            ->get('/admin/login')
            ->assertRedirect(route('home'));
    }
}
