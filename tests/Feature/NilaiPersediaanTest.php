<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-05 #4 (UC-53): estimasi nilai persediaan = Stok Fisik x harga beli
 * terakhir dari PO `selesai`. Varian tanpa riwayat beli tetap tampil, nilainya 0.
 */
class NilaiPersediaanTest extends TestCase
{
    use RefreshDatabase;

    private ?Distributor $distributor = null;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function distributor(): Distributor
    {
        return $this->distributor ??= Distributor::create([
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
        ]);
    }

    private function varian(string $sku, int $fisik, int $direservasi = 0): Variant
    {
        $produk = Product::firstOrCreate(
            ['nama' => 'Tote Bag'],
            [
                'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
                'deskripsi' => 'Tas kanvas',
                'tipe' => 'jadi',
                'harga_dasar' => 20000,
                'is_aktif' => true,
            ],
        );

        return $produk->variants()->create([
            'sku' => $sku,
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => $direservasi,
            'stok_minimum' => 0,
        ]);
    }

    /** Mencatat pembelian satu varian beserta penerimaan barangnya. */
    private function beli(Variant $varian, int $hargaBeli, string $tanggalTerima, string $status = 'selesai'): void
    {
        $po = PurchaseOrder::create([
            'distributor_id' => $this->distributor()->id,
            'nomor_po' => 'PO-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'total_biaya' => $hargaBeli * 10,
        ]);

        $item = $po->purchaseOrderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => null,
            'sku' => $varian->sku,
            'quantity' => 10,
            'harga_beli' => $hargaBeli,
        ]);

        if ($status === 'selesai') {
            $item->goodsReceipts()->create([
                'jumlah_diterima' => 10,
                'tanggal_terima' => $tanggalTerima,
            ]);
        }
    }

    public function test_nilai_persediaan_stok_fisik_kali_harga_beli_terakhir(): void
    {
        $m = $this->varian('TOTE-M', 5);
        $this->varian('TOTE-L', 3);
        $this->beli($m, 10000, '2026-12-01');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-stok')
            ->assertOk()
            ->assertJsonPath('data.total_nilai', 50000)
            ->assertJsonPath('data.items.0.sku', 'TOTE-L')
            ->assertJsonPath('data.items.0.stok_fisik', 3)
            ->assertJsonPath('data.items.0.harga_beli_terakhir', null)
            ->assertJsonPath('data.items.0.nilai', 0)
            ->assertJsonPath('data.items.1.sku', 'TOTE-M')
            ->assertJsonPath('data.items.1.stok_fisik', 5)
            ->assertJsonPath('data.items.1.harga_beli_terakhir', 10000)
            ->assertJsonPath('data.items.1.nilai', 50000);
    }

    public function test_harga_beli_terakhir_memakai_penerimaan_terbaru(): void
    {
        $varian = $this->varian('TOTE-M', 2);
        $this->beli($varian, 10000, '2026-12-01');
        $this->beli($varian, 12000, '2026-12-05');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-stok')
            ->assertOk()
            ->assertJsonPath('data.items.0.harga_beli_terakhir', 12000)
            ->assertJsonPath('data.items.0.nilai', 24000)
            ->assertJsonPath('data.total_nilai', 24000);
    }

    public function test_po_belum_selesai_tidak_dipakai(): void
    {
        $varian = $this->varian('TOTE-M', 4);
        $this->beli($varian, 9000, '2026-12-05', 'dikirim');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-stok')
            ->assertOk()
            ->assertJsonPath('data.items.0.harga_beli_terakhir', null)
            ->assertJsonPath('data.items.0.nilai', 0)
            ->assertJsonPath('data.total_nilai', 0);
    }

    public function test_po_dibatalkan_tidak_dipakai(): void
    {
        $varian = $this->varian('TOTE-M', 4);
        $this->beli($varian, 9000, '2026-12-05', 'dibatalkan');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-stok')
            ->assertOk()
            ->assertJsonPath('data.items.0.harga_beli_terakhir', null)
            ->assertJsonPath('data.items.0.nilai', 0);
    }

    public function test_stok_nol_bernilai_nol_walau_harga_tersedia(): void
    {
        $varian = $this->varian('TOTE-M', 0);
        $this->beli($varian, 10000, '2026-12-01');

        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-stok')
            ->assertOk()
            ->assertJsonPath('data.items.0.harga_beli_terakhir', 10000)
            ->assertJsonPath('data.items.0.nilai', 0)
            ->assertJsonPath('data.total_nilai', 0);
    }

    public function test_nilai_persediaan_hanya_admin_scm(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->getJson('/admin/laporan-stok')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/laporan-stok')
            ->assertForbidden();
    }
}
