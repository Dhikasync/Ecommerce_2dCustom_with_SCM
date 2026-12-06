<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * FR-SCM-04 #3 (UC-52): hasil komunikasi dengan distributor dicatat pada PO
 * sebagai bagian histori, dengan waktu WIB, sehingga catatan lama tidak hilang.
 */
class CatatanPurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function po(?string $catatan = null, string $status = 'dibuat'): PurchaseOrder
    {
        return PurchaseOrder::create([
            'distributor_id' => Distributor::create([
                'nama_toko' => 'CV Kain Nusantara',
                'no_hp' => '081234567890',
            ])->id,
            'nomor_po' => 'PO-20261206-ABCDEFGH',
            'status' => $status,
            'total_biaya' => 50000,
            'catatan' => $catatan,
        ]);
    }

    public function test_admin_menambahkan_catatan_komunikasi_ke_po(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 10:30:00'));
        $po = $this->po('Restock mingguan');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/catatan', [
                'catatan' => 'Harga turun Rp500 per unit',
            ])
            ->assertCreated()
            ->assertJsonPath('data.id', $po->id)
            ->assertJsonPath('data.nomor_po', 'PO-20261206-ABCDEFGH')
            ->assertJsonPath(
                'data.catatan',
                "Restock mingguan\n[06/12/2026 10.30 WIB] Harga turun Rp500 per unit",
            );

        $this->assertSame(
            "Restock mingguan\n[06/12/2026 10.30 WIB] Harga turun Rp500 per unit",
            $po->refresh()->catatan,
        );
    }

    public function test_catatan_pertama_tidak_diawali_baris_kosong(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 09:05:00'));
        $po = $this->po();

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/catatan', [
                'catatan' => 'Distributor minta DP 50%',
            ])
            ->assertCreated()
            ->assertJsonPath('data.catatan', '[06/12/2026 09.05 WIB] Distributor minta DP 50%');
    }

    public function test_catatan_berikutnya_ditambahkan_tanpa_menghapus_yang_lama(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 08:00:00'));
        $po = $this->po();

        $url = '/admin/purchase-order/'.$po->id.'/catatan';
        $this->actingAs($this->adminScm())->postJson($url, ['catatan' => 'Estimasi kirim 3 hari'])->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-07 14:15:00'));
        $this->actingAs($this->adminScm())->postJson($url, ['catatan' => 'Dikirim sebagian'])->assertCreated();

        $this->assertSame(
            "[06/12/2026 08.00 WIB] Estimasi kirim 3 hari\n[07/12/2026 14.15 WIB] Dikirim sebagian",
            $po->refresh()->catatan,
        );
    }

    public function test_catatan_wajib_diisi(): void
    {
        $po = $this->po();
        $url = '/admin/purchase-order/'.$po->id.'/catatan';
        $admin = $this->adminScm();

        $this->actingAs($admin)->postJson($url, [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('catatan');

        $this->actingAs($admin)->postJson($url, ['catatan' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('catatan');

        $this->assertNull($po->refresh()->catatan);
    }

    public function test_catatan_purchase_order_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/999999/catatan', ['catatan' => 'Halo'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');
    }

    public function test_catatan_po_hanya_admin_scm(): void
    {
        $po = $this->po();
        $url = '/admin/purchase-order/'.$po->id.'/catatan';

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson($url, ['catatan' => 'Halo'])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->postJson($url, ['catatan' => 'Halo'])
            ->assertForbidden();

        $this->assertNull($po->refresh()->catatan);
    }
}
