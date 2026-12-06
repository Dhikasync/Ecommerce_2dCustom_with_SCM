<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-SCM-04 #4 (UC-52): Admin melihat satu halaman PO berisi status dan histori
 * (item, penerimaan barang, catatan komunikasi, pembatalan) untuk disampaikan
 * manual ke distributor. Distributor tidak punya akses ke sistem.
 */
class DetailPurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function po(string $status = 'dikirim', ?string $catatan = 'Restock mingguan'): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'distributor_id' => Distributor::create([
                'nama_toko' => 'CV Kain Nusantara',
                'no_hp' => '081234567890',
            ])->id,
            'nomor_po' => 'PO-20261206-ABCDEFGH',
            'status' => $status,
            'total_biaya' => 80000,
            'catatan' => $catatan,
        ]);

        $po->purchaseOrderItems()->createMany([
            [
                'nama_produk' => 'Tote Bag',
                'nama_varian' => 'M',
                'sku' => 'TOTE-M',
                'quantity' => 5,
                'harga_beli' => 10000,
            ],
            [
                'nama_produk' => 'Tote Bag',
                'nama_varian' => 'L',
                'sku' => 'TOTE-L',
                'quantity' => 3,
                'harga_beli' => 10000,
            ],
        ]);

        return $po;
    }

    public function test_admin_melihat_detail_po_beserta_item_dan_distributor(): void
    {
        $po = $this->po();

        $this->actingAs($this->adminScm())
            ->getJson('/admin/purchase-order/'.$po->id)
            ->assertOk()
            ->assertJsonPath('data.id', $po->id)
            ->assertJsonPath('data.nomor_po', 'PO-20261206-ABCDEFGH')
            ->assertJsonPath('data.status', 'dikirim')
            ->assertJsonPath('data.total_biaya', 80000)
            ->assertJsonPath('data.catatan', 'Restock mingguan')
            ->assertJsonPath('data.alasan_pembatalan', null)
            ->assertJsonPath('data.distributor.nama_toko', 'CV Kain Nusantara')
            ->assertJsonPath('data.distributor.no_hp', '081234567890')
            ->assertJsonPath('data.items.0.sku', 'TOTE-M')
            ->assertJsonPath('data.items.0.quantity', 5)
            ->assertJsonPath('data.items.0.harga_beli', 10000)
            ->assertJsonPath('data.items.0.subtotal', 50000)
            ->assertJsonPath('data.items.0.jumlah_diterima', 0)
            ->assertJsonPath('data.items.1.sku', 'TOTE-L')
            ->assertJsonPath('data.barang_masuk', []);
    }

    public function test_detail_menampilkan_histori_barang_masuk_jumlah_aktual(): void
    {
        $po = $this->po();
        $items = $po->purchaseOrderItems()->orderBy('id')->get();

        $admin = $this->adminScm();
        $this->actingAs($admin)
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-08',
                'items' => [
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => 5],
                    [
                        'purchase_order_item_id' => $items[1]->id,
                        'jumlah_diterima' => 2,
                        'catatan_selisih' => 'Kurang 1, dikirim menyusul',
                    ],
                ],
            ])
            ->assertOk();

        $res = $this->actingAs($admin)
            ->getJson('/admin/purchase-order/'.$po->id)
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.items.0.jumlah_diterima', 5)
            ->assertJsonPath('data.items.1.jumlah_diterima', 2);

        $masuk = collect($res->json('data.barang_masuk'));
        $this->assertCount(2, $masuk);
        $this->assertSame('2026-12-08', $masuk[0]['tanggal_terima']);
        $this->assertSame('TOTE-M', $masuk[0]['sku']);
        $this->assertSame(5, $masuk[0]['jumlah_diterima']);
        $this->assertSame('Kurang 1, dikirim menyusul', $masuk[1]['catatan_selisih']);
    }

    public function test_detail_menampilkan_alasan_po_dibatalkan(): void
    {
        $po = $this->po('dibuat');
        $admin = $this->adminScm();

        $this->actingAs($admin)
            ->postJson('/admin/purchase-order/'.$po->id.'/batal', [
                'alasan_pembatalan' => 'Harga distributor naik',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->getJson('/admin/purchase-order/'.$po->id)
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan')
            ->assertJsonPath('data.alasan_pembatalan', 'Harga distributor naik');
    }

    public function test_detail_menampilkan_catatan_komunikasi_terbaru(): void
    {
        $po = $this->po(catatan: null);
        $admin = $this->adminScm();

        $this->actingAs($admin)
            ->postJson('/admin/purchase-order/'.$po->id.'/catatan', ['catatan' => 'Nego harga Rp9.500'])
            ->assertCreated();

        $this->actingAs($admin)
            ->getJson('/admin/purchase-order/'.$po->id)
            ->assertOk()
            ->assertJsonPath('data.catatan', fn ($nilai) => str_contains($nilai, 'Nego harga Rp9.500'));
    }

    public function test_detail_purchase_order_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/purchase-order/999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');
    }

    public function test_detail_po_hanya_admin_scm(): void
    {
        $po = $this->po();

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->getJson('/admin/purchase-order/'.$po->id)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/purchase-order/'.$po->id)
            ->assertForbidden();
    }
}
