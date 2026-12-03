<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-03 #1 (UC-49): Admin SCM membuat PO berstatus "Dibuat" berisi item,
 * quantity restock, harga beli, total biaya, dan tanggal. PO belum menambah
 * stok dan belum menjadi pengeluaran sampai barang masuk (FR-SCM-05).
 */
class BuatPurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function distributor(): Distributor
    {
        return Distributor::create([
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
        ]);
    }

    private function produk(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
        ]);
    }

    private function varian(Product $produk, string $ukuran, int $fisik = 5): Variant
    {
        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'ukuran' => $ukuran,
            'warna' => 'Hitam',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => 0,
        ]);
    }

    public function test_admin_scm_membuat_po_dengan_total_biaya(): void
    {
        $distributor = $this->distributor();
        $produk = $this->produk();
        $m = $this->varian($produk, 'M');
        $l = $this->varian($produk, 'L');

        $res = $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [
                'distributor_id' => $distributor->id,
                'catatan' => 'Restock mingguan',
                'items' => [
                    ['variant_id' => $m->id, 'quantity' => 10, 'harga_beli' => 15000],
                    ['variant_id' => $l->id, 'quantity' => 5, 'harga_beli' => 20000],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'dibuat')
            ->assertJsonPath('data.distributor.nama_toko', 'CV Kain Nusantara')
            ->assertJsonPath('data.total_biaya', 250000)
            ->assertJsonPath('data.catatan', 'Restock mingguan')
            ->assertJsonCount(2, 'data.items');

        $nomor = $res->json('data.nomor_po');
        $this->assertStringStartsWith('PO-', $nomor);

        $this->assertSame('M / Hitam', $res->json('data.items.0.nama_varian'));
        $this->assertSame('Tote Bag', $res->json('data.items.0.nama_produk'));
        $this->assertSame(150000, $res->json('data.items.0.subtotal'));
        $this->assertSame($m->sku, $res->json('data.items.0.sku'));

        $po = PurchaseOrder::with('purchaseOrderItems')->sole();
        $this->assertSame($distributor->id, $po->distributor_id);
        $this->assertSame($nomor, $po->nomor_po);
        $this->assertSame('dibuat', $po->status);
        $this->assertSame(250000, $po->total_biaya);
        $this->assertCount(2, $po->purchaseOrderItems);
        $this->assertSame('Restock mingguan', $po->catatan);
    }

    public function test_po_belum_mengubah_stok_dan_belum_jadi_pengeluaran(): void
    {
        $distributor = $this->distributor();
        $varian = $this->varian($this->produk(), 'M', 5);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [
                'distributor_id' => $distributor->id,
                'items' => [
                    ['variant_id' => $varian->id, 'quantity' => 10, 'harga_beli' => 15000],
                ],
            ])
            ->assertCreated();

        // Stok baru bertambah saat "Barang Masuk" (FR-SCM-03 #4).
        $varian->refresh();
        $this->assertSame(5, $varian->stok_fisik);
        $this->assertSame(0, $varian->stok_direservasi);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_nomor_po_berbeda_untuk_setiap_po(): void
    {
        $distributor = $this->distributor();
        $varian = $this->varian($this->produk(), 'M');
        $admin = $this->adminScm();

        $pertama = $this->actingAs($admin)->postJson('/admin/purchase-order', [
            'distributor_id' => $distributor->id,
            'items' => [['variant_id' => $varian->id, 'quantity' => 1, 'harga_beli' => 15000]],
        ])->assertCreated()->json('data.nomor_po');

        $kedua = $this->actingAs($admin)->postJson('/admin/purchase-order', [
            'distributor_id' => $distributor->id,
            'items' => [['variant_id' => $varian->id, 'quantity' => 1, 'harga_beli' => 15000]],
        ])->assertCreated()->json('data.nomor_po');

        $this->assertNotSame($pertama, $kedua);
    }

    public function test_po_wajib_punya_distributor_dan_item_valid(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['distributor_id', 'items']);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [
                'distributor_id' => $this->distributor()->id,
                'items' => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $varian = $this->varian($this->produk(), 'M');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [
                'distributor_id' => $this->distributor()->id,
                'items' => [['variant_id' => $varian->id, 'quantity' => 0, 'harga_beli' => 15000]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.quantity');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [
                'distributor_id' => $this->distributor()->id,
                'items' => [['variant_id' => $varian->id, 'quantity' => 2, 'harga_beli' => -1]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.harga_beli');

        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_distributor_dan_varian_harus_ada(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order', [
                'distributor_id' => 999999,
                'items' => [['variant_id' => 999999, 'quantity' => 1, 'harga_beli' => 1000]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['distributor_id', 'items.0.variant_id']);

        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_buat_po_hanya_admin_scm(): void
    {
        $payload = [
            'distributor_id' => $this->distributor()->id,
            'items' => [['variant_id' => $this->varian($this->produk(), 'M')->id, 'quantity' => 1, 'harga_beli' => 1000]],
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/purchase-order', $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->postJson('/admin/purchase-order', $payload)
            ->assertForbidden();

        $this->assertSame(0, PurchaseOrder::count());
    }
}
