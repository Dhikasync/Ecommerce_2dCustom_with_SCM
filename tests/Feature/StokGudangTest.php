<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-01 #1 (UC-44): daftar stok gudang dengan Stok Fisik, Stok Reservasi,
 * Stok Tersedia, dan status aman/menipis/habis. Status dihitung dari Stok
 * Tersedia, sesuai keputusan produk: barang yang masih direservasi belum bisa
 * dijual, jadi tidak boleh dianggap aman.
 */
class StokGudangTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function produk(string $tipe = 'jadi'): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $tipe === 'custom' ? 'Tas Custom' : 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => $tipe,
            'harga_dasar' => 20000,
            'is_aktif' => true,
            'sla_hari' => $tipe === 'custom' ? 7 : null,
        ]);
    }

    private function varian(
        Product $produk,
        string $sku,
        int $fisik,
        int $direservasi = 0,
        int $minimum = 0,
    ): Variant {
        return $produk->variants()->create([
            'sku' => $sku.'-'.strtoupper((string) Str::ulid()),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => $direservasi,
            'stok_minimum' => $minimum,
        ]);
    }

    public function test_admin_scm_melihat_daftar_stok_dengan_status(): void
    {
        $produk = $this->produk();
        $aman = $this->varian($produk, 'AMAN', 10, 0, 5);
        $menipis = $this->varian($produk, 'MENIPIS', 5, 0, 5);
        $habis = $this->varian($produk, 'HABIS', 3, 3, 0);

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/stok')
            ->assertOk();

        $data = collect($res->json('data'))->keyBy('sku');
        $this->assertCount(3, $data);

        $this->assertSame(10, $data[$aman->sku]['stok_fisik']);
        $this->assertSame(0, $data[$aman->sku]['stok_direservasi']);
        $this->assertSame(10, $data[$aman->sku]['stok_tersedia']);
        $this->assertSame('aman', $data[$aman->sku]['status']);

        $this->assertSame(5, $data[$menipis->sku]['stok_tersedia']);
        $this->assertSame('menipis', $data[$menipis->sku]['status']);

        $this->assertSame(3, $data[$habis->sku]['stok_fisik']);
        $this->assertSame(3, $data[$habis->sku]['stok_direservasi']);
        $this->assertSame(0, $data[$habis->sku]['stok_tersedia']);
        $this->assertSame('habis', $data[$habis->sku]['status']);
    }

    public function test_status_menipis_dihitung_dari_stok_tersedia(): void
    {
        $varian = $this->varian($this->produk(), 'TERSEDIA', 10, 6, 5);

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/stok')
            ->assertOk();

        $data = collect($res->json('data'))->keyBy('sku');
        $this->assertSame(4, $data[$varian->sku]['stok_tersedia']);
        $this->assertSame('menipis', $data[$varian->sku]['status']);
    }

    public function test_varian_produk_custom_tampil_di_daftar_stok(): void
    {
        $varian = $this->varian($this->produk('custom'), 'CUSTOM', 2, 1, 0);

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/stok')
            ->assertOk();

        $data = collect($res->json('data'))->keyBy('sku');
        $this->assertArrayHasKey($varian->sku, $data->all());
        $this->assertSame('Tas Custom', $data[$varian->sku]['nama_produk']);
        $this->assertSame(1, $data[$varian->sku]['stok_tersedia']);
        $this->assertSame('aman', $data[$varian->sku]['status']);
    }

    public function test_daftar_stok_hanya_admin_scm(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->getJson('/admin/stok')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/stok')
            ->assertForbidden();
    }
}
