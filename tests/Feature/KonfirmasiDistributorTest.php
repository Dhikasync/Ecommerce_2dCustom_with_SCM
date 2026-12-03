<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-SCM-03 #3 (UC-49): setelah distributor mengonfirmasi lewat WhatsApp,
 * Admin mengubah status menjadi `diproses_distributor` beserta estimasi
 * tanggal kirim, supaya kedatangan barang bisa dipantau.
 */
class KonfirmasiDistributorTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function po(string $status = 'dikirim', string $nomor = 'PO-20261203-ABCDEFGH'): PurchaseOrder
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

    public function test_admin_scm_mengonfirmasi_distributor_dengan_estimasi(): void
    {
        $po = $this->po();

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertOk()
            ->assertJsonPath('data.nomor_po', 'PO-20261203-ABCDEFGH')
            ->assertJsonPath('data.status', 'diproses_distributor')
            ->assertJsonPath('data.estimasi_tanggal_kirim', '2026-12-10');

        $po->refresh();
        $this->assertSame('diproses_distributor', $po->status);
        $this->assertSame('2026-12-10', $po->estimasi_tanggal_kirim?->toDateString());
    }

    public function test_estimasi_tanggal_kirim_wajib_dan_bertipe_tanggal(): void
    {
        $po = $this->po();

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/konfirmasi-distributor', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('estimasi_tanggal_kirim');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => 'bukan-tanggal',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('estimasi_tanggal_kirim');

        $po->refresh();
        $this->assertSame('dikirim', $po->status);
        $this->assertNull($po->estimasi_tanggal_kirim);
    }

    public function test_konfirmasi_ditolak_bila_status_bukan_dikirim(): void
    {
        $dibuat = $this->po('dibuat');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$dibuat->id.'/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Perubahan status tidak valid');

        $this->assertSame('dibuat', $dibuat->refresh()->status);

        $selesai = $this->po('selesai', 'PO-20261203-IJKLMNOP');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$selesai->id.'/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertStatus(422);

        $this->assertSame('selesai', $selesai->refresh()->status);
    }

    public function test_po_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/999999/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');
    }

    public function test_konfirmasi_po_hanya_admin_scm(): void
    {
        $po = $this->po();

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/purchase-order/'.$po->id.'/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->postJson('/admin/purchase-order/'.$po->id.'/konfirmasi-distributor', [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertForbidden();

        $this->assertSame('dikirim', $po->refresh()->status);
    }
}
