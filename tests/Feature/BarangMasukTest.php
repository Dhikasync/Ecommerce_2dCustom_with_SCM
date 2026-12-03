<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\GoodsReceipt;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-03 #4/#5 (UC-50): barang masuk dicatat berdasarkan jumlah aktual yang
 * diterima, bukan jumlah yang dipesan. Stok Fisik bertambah sesuai aktual,
 * selisih beserta catatannya tersimpan, lalu PO menjadi `selesai`.
 */
class BarangMasukTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function varian(string $ukuran, int $fisik = 0): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
        ]);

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

    /**
     * @param  list<array{variant: Variant, quantity: int}>  $baris
     */
    private function po(array $baris, string $status = 'diproses_distributor'): PurchaseOrder
    {
        $distributor = Distributor::create([
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
        ]);

        $po = PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => 'PO-20261203-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'total_biaya' => 150000,
        ]);

        foreach ($baris as $item) {
            $po->purchaseOrderItems()->create([
                'variant_id' => $item['variant']->id,
                'nama_produk' => 'Tote Bag',
                'nama_varian' => $item['variant']->ukuran.' / Hitam',
                'sku' => $item['variant']->sku,
                'quantity' => $item['quantity'],
                'harga_beli' => 15000,
            ]);
        }

        return $po->load('purchaseOrderItems');
    }

    public function test_barang_masuk_menambah_stok_sesuai_jumlah_aktual(): void
    {
        $m = $this->varian('M', 3);
        $l = $this->varian('L', 0);
        $po = $this->po([
            ['variant' => $m, 'quantity' => 10],
            ['variant' => $l, 'quantity' => 5],
        ]);

        $items = $po->purchaseOrderItems;

        $res = $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    [
                        'purchase_order_item_id' => $items[0]->id,
                        'jumlah_diterima' => 8,
                        'catatan_selisih' => 'Kurang 2 karena cacat',
                    ],
                    ['purchase_order_item_id' => $items[1]->id, 'jumlah_diterima' => 5],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonCount(2, 'data.items');

        // Stok bertambah dari jumlah aktual (8), bukan jumlah pesanan (10).
        $this->assertSame(11, $m->refresh()->stok_fisik);
        $this->assertSame(5, $l->refresh()->stok_fisik);

        $this->assertSame('selesai', $po->refresh()->status);
        $this->assertSame(-2, $res->json('data.items.0.selisih'));
        $this->assertSame('Kurang 2 karena cacat', $res->json('data.items.0.catatan_selisih'));
        $this->assertSame(0, $res->json('data.items.1.selisih'));

        $gerakan = StockMovement::where('tipe', 'restock')->orderBy('id')->get();
        $this->assertCount(2, $gerakan);
        $this->assertSame(8, $gerakan[0]->jumlah_masuk);
        $this->assertSame(11, $gerakan[0]->stok_fisik_setelah);
        $this->assertSame('po:'.$po->nomor_po, $gerakan[0]->referensi);
        $this->assertSame($po->nomor_po, $gerakan[0]->alasan);

        $this->assertSame(2, GoodsReceipt::count());
        $this->assertSame('2026-12-05', GoodsReceipt::first()->tanggal_terima->toDateString());
    }

    public function test_selisih_wajib_catatan(): void
    {
        $m = $this->varian('M');
        $po = $this->po([['variant' => $m, 'quantity' => 10]]);
        $item = $po->purchaseOrderItems[0];

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $item->id, 'jumlah_diterima' => 7],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.catatan_selisih');

        $this->assertSame(0, $m->refresh()->stok_fisik);
        $this->assertSame('diproses_distributor', $po->refresh()->status);
        $this->assertSame(0, GoodsReceipt::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_sebagian_diterima_tetap_selesai_dan_tercatat(): void
    {
        $m = $this->varian('M');
        $l = $this->varian('L');
        $po = $this->po([
            ['variant' => $m, 'quantity' => 4],
            ['variant' => $l, 'quantity' => 2],
        ]);

        $items = $po->purchaseOrderItems;

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    [
                        'purchase_order_item_id' => $items[0]->id,
                        'jumlah_diterima' => 4,
                    ],
                    [
                        'purchase_order_item_id' => $items[1]->id,
                        'jumlah_diterima' => 0,
                        'catatan_selisih' => 'Belum dikirim distributor',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertSame(4, $m->refresh()->stok_fisik);
        $this->assertSame(0, $l->refresh()->stok_fisik);
        $this->assertSame(2, GoodsReceipt::count());
        $this->assertSame(1, StockMovement::where('tipe', 'restock')->count());
    }

    public function test_barang_masuk_butuh_po_yang_sudah_dikirim(): void
    {
        $m = $this->varian('M');

        foreach (['dibuat', 'selesai', 'dibatalkan'] as $status) {
            $po = $this->po([['variant' => $m, 'quantity' => 1]], $status);

            $this->actingAs($this->adminScm())
                ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                    'tanggal_terima' => '2026-12-05',
                    'items' => [
                        ['purchase_order_item_id' => $po->purchaseOrderItems[0]->id, 'jumlah_diterima' => 1],
                    ],
                ])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Perubahan status tidak valid');

            $this->assertSame($status, $po->refresh()->status);
        }

        // PO yang masih "dikirim" (estimasi belum dicatat) tetap boleh diterima.
        $dikirim = $this->po([['variant' => $m, 'quantity' => 1]], 'dikirim');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$dikirim->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $dikirim->purchaseOrderItems[0]->id, 'jumlah_diterima' => 1],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');
    }

    public function test_item_wajib_lengkap_dan_milik_po(): void
    {
        $m = $this->varian('M');
        $l = $this->varian('L');
        $po = $this->po([
            ['variant' => $m, 'quantity' => 2],
            ['variant' => $l, 'quantity' => 1],
        ]);
        $items = $po->purchaseOrderItems;

        // Item kurang satu.
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => 2],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        // Item milik PO lain.
        $lain = $this->po([['variant' => $m, 'quantity' => 1]], 'dikirim');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => 2],
                    ['purchase_order_item_id' => $lain->purchaseOrderItems[0]->id, 'jumlah_diterima' => 1],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.1.purchase_order_item_id');

        // Item dobel, jumlah negatif, dan semua nol.
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => 1],
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => 1],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => -1],
                    ['purchase_order_item_id' => $items[1]->id, 'jumlah_diterima' => 0],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.jumlah_diterima');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $items[0]->id, 'jumlah_diterima' => 0, 'catatan_selisih' => 'Kosong'],
                    ['purchase_order_item_id' => $items[1]->id, 'jumlah_diterima' => 0, 'catatan_selisih' => 'Kosong'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $this->assertSame(0, GoodsReceipt::count());
        $this->assertSame('diproses_distributor', $po->refresh()->status);
    }

    public function test_po_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/999999/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [],
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Purchase Order tidak ditemukan');
    }

    public function test_varian_terhapus_tetap_mencatat_penerimaan(): void
    {
        $m = $this->varian('M');
        $po = $this->po([['variant' => $m, 'quantity' => 2]]);
        $item = $po->purchaseOrderItems[0];

        // FR-PROD-01 #5: varian boleh dihapus; baris PO tetap ada.
        $item->update(['variant_id' => null]);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', [
                'tanggal_terima' => '2026-12-05',
                'items' => [
                    ['purchase_order_item_id' => $item->id, 'jumlah_diterima' => 2],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertSame(1, GoodsReceipt::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_barang_masuk_hanya_admin_scm(): void
    {
        $m = $this->varian('M');
        $po = $this->po([['variant' => $m, 'quantity' => 1]]);
        $payload = [
            'tanggal_terima' => '2026-12-05',
            'items' => [
                ['purchase_order_item_id' => $po->purchaseOrderItems[0]->id, 'jumlah_diterima' => 1],
            ],
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->postJson('/admin/purchase-order/'.$po->id.'/barang-masuk', $payload)
            ->assertForbidden();

        $this->assertSame('diproses_distributor', $po->refresh()->status);
        $this->assertSame(0, $m->refresh()->stok_fisik);
    }
}
