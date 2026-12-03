<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-SCM-03 #2 + FR-SCM-04 #1 (UC-49): sistem menyusun ringkasan PO sebagai
 * tautan WhatsApp yang dikirim manual Admin. Status PO baru menjadi `dikirim`
 * setelah Admin mengonfirmasi pesan sudah terkirim.
 */
class KirimPurchaseOrderTest extends TestCase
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
            'no_hp' => '+62 812-3456-7890',
        ]);

        $po = PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => $nomor,
            'status' => $status,
            'total_biaya' => 250000,
            'catatan' => 'Restock mingguan',
        ]);

        $po->purchaseOrderItems()->createMany([
            [
                'nama_produk' => 'Tote Bag',
                'nama_varian' => 'M / Hitam',
                'sku' => 'TOTE-1',
                'quantity' => 10,
                'harga_beli' => 15000,
            ],
            [
                'nama_produk' => 'Tote Bag',
                'nama_varian' => 'L / Hitam',
                'sku' => 'TOTE-2',
                'quantity' => 5,
                'harga_beli' => 20000,
            ],
        ]);

        return $po;
    }

    public function test_admin_scm_mendapat_tautan_whatsapp_berisi_ringkasan_po(): void
    {
        $po = $this->po();

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/purchase-order/'.$po->id.'/whatsapp')
            ->assertOk();

        $tautan = $res->json('data.tautan');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $tautan);

        $pesan = $res->json('data.pesan');
        $this->assertStringContainsString('PO-20261203-ABCDEFGH', $pesan);
        $this->assertStringContainsString('CV Kain Nusantara', $pesan);
        $this->assertStringContainsString('Tote Bag - M / Hitam', $pesan);
        $this->assertStringContainsString('10 x Rp15.000 = Rp150.000', $pesan);
        $this->assertStringContainsString('5 x Rp20.000 = Rp100.000', $pesan);
        $this->assertStringContainsString('Total: Rp250.000', $pesan);
        $this->assertStringContainsString('Catatan: Restock mingguan', $pesan);

        // Membuat tautan tidak mengubah status: Admin masih harus mengonfirmasi.
        $this->assertSame('dibuat', $po->refresh()->status);
    }

    public function test_konfirmasi_kirim_mengubah_status_menjadi_dikirim(): void
    {
        $po = $this->po();

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/kirim')
            ->assertOk()
            ->assertJsonPath('data.nomor_po', 'PO-20261203-ABCDEFGH')
            ->assertJsonPath('data.status', 'dikirim');

        $this->assertSame('dikirim', $po->refresh()->status);
    }

    public function test_kirim_ditolak_bila_status_bukan_dibuat(): void
    {
        $dikirim = $this->po('dikirim');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$dikirim->id.'/kirim')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Perubahan status tidak valid');

        $this->assertSame('dikirim', $dikirim->refresh()->status);

        $batal = $this->po('dibatalkan', 'PO-20261203-IJKLMNOP');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$batal->id.'/kirim')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Perubahan status tidak valid');

        $this->assertSame('dibatalkan', $batal->refresh()->status);
    }

    public function test_po_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/purchase-order/999999/whatsapp')
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/999999/kirim')
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');
    }

    public function test_kirim_po_hanya_admin_scm(): void
    {
        $po = $this->po();

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/purchase-order/'.$po->id.'/kirim')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/purchase-order/'.$po->id.'/whatsapp')
            ->assertForbidden();

        $this->assertSame('dibuat', $po->refresh()->status);
    }
}
