<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-01 #5 (UC-44): kartu stok per varian - tanggal, tipe pergerakan,
 * Stok Fisik/Reservasi/Tersedia setelah pergerakan, dan jumlah masuk/keluar.
 * Urutan terbaru di atas supaya Admin melihat kejadian terakhir lebih dulu.
 */
class KartuStokTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function varian(int $fisik = 0, int $direservasi = 0): Variant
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
        ]);
    }

    /** @param  array<string, mixed>  $nilai */
    private function gerakan(Variant $varian, array $nilai = []): StockMovement
    {
        return StockMovement::create(array_merge([
            'variant_id' => $varian->id,
            'tipe' => 'penyesuaian',
            'jumlah_masuk' => 0,
            'jumlah_keluar' => 0,
            'stok_fisik_setelah' => $varian->stok_fisik,
            'stok_direservasi_setelah' => $varian->stok_direservasi,
            'alasan' => 'Uji',
            'referensi' => 'uji',
        ], $nilai));
    }

    public function test_admin_scm_melihat_kartu_stok_terbaru_di_atas(): void
    {
        $varian = $this->varian(8);
        $this->gerakan($varian, [
            'tipe' => 'stok_awal',
            'jumlah_masuk' => 10,
            'stok_fisik_setelah' => 10,
            'alasan' => 'Stok awal gudang',
        ]);
        $this->gerakan($varian, [
            'tipe' => 'penjualan',
            'jumlah_keluar' => 2,
            'stok_fisik_setelah' => 8,
            'referensi' => 'pesanan:INV-UJI-1',
        ]);

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $terbaru = $res->json('data.0');
        $this->assertSame('penjualan', $terbaru['tipe']);
        $this->assertSame(0, $terbaru['jumlah_masuk']);
        $this->assertSame(2, $terbaru['jumlah_keluar']);
        $this->assertSame(8, $terbaru['stok_fisik']);
        $this->assertSame(0, $terbaru['stok_direservasi']);
        $this->assertSame(8, $terbaru['stok_tersedia']);
        $this->assertSame('pesanan:INV-UJI-1', $terbaru['referensi']);
        $this->assertNotNull($terbaru['tanggal']);

        $terlama = $res->json('data.1');
        $this->assertSame('stok_awal', $terlama['tipe']);
        $this->assertSame(10, $terlama['jumlah_masuk']);
        $this->assertSame(10, $terlama['stok_tersedia']);
        $this->assertSame('Stok awal gudang', $terlama['alasan']);
    }

    public function test_kartu_stok_varian_baru_masih_kosong(): void
    {
        $varian = $this->varian();

        $this->actingAs($this->adminScm())
            ->getJson('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_opname_langsung_muncul_di_kartu_stok(): void
    {
        $varian = $this->varian(5);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 8,
                'alasan' => 'Barang ditemukan',
            ])
            ->assertOk();

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame('penyesuaian', $res->json('data.0.tipe'));
        $this->assertSame(3, $res->json('data.0.jumlah_masuk'));
        $this->assertSame(8, $res->json('data.0.stok_fisik'));
        $this->assertSame(8, $res->json('data.0.stok_tersedia'));
        $this->assertSame('Barang ditemukan', $res->json('data.0.alasan'));
    }

    public function test_kartu_stok_varian_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/stok/varian/999999/kartu')
            ->assertNotFound()
            ->assertJsonPath('message', 'Varian tidak ditemukan');
    }

    public function test_kartu_stok_hanya_admin_scm(): void
    {
        $varian = $this->varian();

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->getJson('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertForbidden();
    }
}
