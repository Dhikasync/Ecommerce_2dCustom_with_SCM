<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-SCM-03 #6 (UC-51): PO berstatus `dibuat` boleh dibatalkan langsung dengan
 * alasan. PO yang sudah dikirim hanya boleh dibatalkan dengan persetujuan
 * distributor. Pembatalan tidak mencatat biaya dan tidak menyentuh stok.
 */
class BatalkanPurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function po(string $status = 'dibuat', string $nomor = 'PO-20261203-ABCDEFGH'): PurchaseOrder
    {
        $distributor = Distributor::create([
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
        ]);

        return PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => $nomor,
            'status' => $status,
            'total_biaya' => 250000,
        ]);
    }

    public function test_po_dibuat_dibatalkan_dengan_alasan(): void
    {
        $po = $this->po();

        $res = $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => 'Distributor tidak punya stok',
            ])
            ->assertOk()
            ->assertJsonPath('data.nomor_po', 'PO-20261203-ABCDEFGH')
            ->assertJsonPath('data.status', 'dibatalkan')
            ->assertJsonPath('data.alasan_pembatalan', 'Distributor tidak punya stok');

        $this->assertNotNull($res->json('data.dibatalkan_pada'));

        $po->refresh();
        $this->assertSame('dibatalkan', $po->status);
        $this->assertSame('Distributor tidak punya stok', $po->alasan_pembatalan);
        $this->assertSame(250000, $po->total_biaya);

        // Tidak ada pencatatan biaya maupun gerakan stok dari pembatalan.
        $this->assertSame(0, StockMovement::count());
    }

    public function test_po_dikirim_butuh_persetujuan_distributor(): void
    {
        $po = $this->po('dikirim');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => 'Barang tidak tersedia',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('persetujuan_distributor');

        $this->assertSame('dikirim', $po->refresh()->status);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => 'Barang tidak tersedia',
                'persetujuan_distributor' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        $this->assertSame('dibatalkan', $po->refresh()->status);
    }

    public function test_po_diproses_distributor_butuh_persetujuan_distributor(): void
    {
        $po = $this->po('diproses_distributor');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => 'Distributor membatalkan kesepakatan',
                'persetujuan_distributor' => false,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('persetujuan_distributor');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => 'Distributor membatalkan kesepakatan',
                'persetujuan_distributor' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');
    }

    public function test_alasan_pembatalan_wajib(): void
    {
        $po = $this->po();

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_pembatalan');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_pembatalan');

        $this->assertSame('dibuat', $po->refresh()->status);
        $this->assertNull($po->alasan_pembatalan);
    }

    public function test_po_selesai_atau_sudah_dibatalkan_ditolak(): void
    {
        $selesai = $this->po('selesai');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$selesai->id.'/batal', [
                'alasan_pembatalan' => 'Telat',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Perubahan status tidak valid');

        $this->assertSame('selesai', $selesai->refresh()->status);

        $batal = $this->po('dibatalkan', 'PO-20261203-IJKLMNOP');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$batal->id.'/batal', [
                'alasan_pembatalan' => 'Batal lagi',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Perubahan status tidak valid');

        $this->assertSame('dibatalkan', $batal->refresh()->status);
    }

    public function test_po_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/999999/batal', [
                'alasan_pembatalan' => 'Tidak ada',
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');
    }

    public function test_batal_po_hanya_admin_scm(): void
    {
        $po = $this->po();
        $payload = ['alasan_pembatalan' => 'Tidak jadi'];

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', $payload)
            ->assertForbidden();

        $this->assertSame('dibuat', $po->refresh()->status);
    }
}
