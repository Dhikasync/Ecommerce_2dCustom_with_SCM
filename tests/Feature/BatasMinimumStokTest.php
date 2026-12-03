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
 * FR-SCM-02 #1 (UC-47): Admin SCM menyetel Stok Minimum (reorder point) per
 * varian dari halaman detail. Nilai ini yang dipakai daftar stok untuk
 * menandai `menipis`, jadi responsnya mengembalikan status terbaru.
 */
class BatasMinimumStokTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function varian(int $fisik = 10, int $direservasi = 0, int $minimum = 0): Variant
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
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => $direservasi,
            'stok_minimum' => $minimum,
        ]);
    }

    public function test_admin_scm_menyimpan_batas_minimum(): void
    {
        $varian = $this->varian(10);

        $this->actingAs($this->adminScm())
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', [
                'stok_minimum' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_minimum', 5)
            ->assertJsonPath('data.status', 'aman');

        $this->assertSame(5, $varian->refresh()->stok_minimum);
    }

    public function test_batas_minimum_langsung_mengubah_status_daftar_stok(): void
    {
        $varian = $this->varian(5);

        $this->actingAs($this->adminScm())
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', [
                'stok_minimum' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_tersedia', 5)
            ->assertJsonPath('data.status', 'menipis');

        $res = $this->actingAs($this->adminScm())->getJson('/admin/stok')->assertOk();
        $baris = collect($res->json('data'))->firstWhere('sku', $varian->sku);
        $this->assertSame(5, $baris['stok_minimum']);
        $this->assertSame('menipis', $baris['status']);
    }

    public function test_batas_minimum_boleh_nol(): void
    {
        $varian = $this->varian(10, 0, 5);

        $this->actingAs($this->adminScm())
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', [
                'stok_minimum' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_minimum', 0)
            ->assertJsonPath('data.status', 'aman');

        $this->assertSame(0, $varian->refresh()->stok_minimum);
    }

    public function test_batas_minimum_wajib_angka_tidak_negatif(): void
    {
        $varian = $this->varian();

        $this->actingAs($this->adminScm())
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stok_minimum');

        $this->actingAs($this->adminScm())
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', [
                'stok_minimum' => -1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stok_minimum');

        $this->assertSame(0, $varian->refresh()->stok_minimum);
    }

    public function test_batas_minimum_varian_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->putJson('/admin/stok/varian/999999/minimum', [
                'stok_minimum' => 5,
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Varian tidak ditemukan');
    }

    public function test_batas_minimum_hanya_admin_scm(): void
    {
        $varian = $this->varian();

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', ['stok_minimum' => 5])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', ['stok_minimum' => 5])
            ->assertForbidden();

        $this->assertSame(0, $varian->refresh()->stok_minimum);
    }
}
