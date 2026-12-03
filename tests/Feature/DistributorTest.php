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
 * FR-SCM-04 #2 (UC-52): buku kontak distributor - Admin SCM menambah dan
 * mengubah nama toko, nomor WhatsApp, serta daftar varian yang biasa
 * disuplai; daftar distributor menampilkan riwayat PO per distributor.
 */
class DistributorTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function varian(string $ukuran): Variant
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
            'stok_fisik' => 0,
            'stok_direservasi' => 0,
        ]);
    }

    public function test_admin_scm_menambah_distributor_dengan_varian(): void
    {
        $m = $this->varian('M');
        $l = $this->varian('L');

        $res = $this->actingAs($this->adminScm())
            ->postJson('/admin/distributor', [
                'nama_toko' => 'CV Kain Nusantara',
                'no_hp' => '081234567890',
                'variant_ids' => [$m->id, $l->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.nama_toko', 'CV Kain Nusantara')
            ->assertJsonPath('data.no_hp', '081234567890')
            ->assertJsonCount(2, 'data.variants');

        $distributor = Distributor::with('variants')->sole();
        $this->assertSame($res->json('data.id'), $distributor->id);
        $this->assertSame('CV Kain Nusantara', $distributor->nama_toko);
        $this->assertSame([$m->id, $l->id], $distributor->variants->pluck('id')->sort()->values()->all());
        $this->assertSame('M / Hitam', $res->json('data.variants.0.nama_varian'));
    }

    public function test_daftar_distributor_menampilkan_riwayat_po(): void
    {
        $varian = $this->varian('M');

        $this->actingAs($this->adminScm())->postJson('/admin/distributor', [
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
            'variant_ids' => [$varian->id],
        ])->assertCreated();

        $distributor = Distributor::sole();
        PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => 'PO-20261203-ABCDEFGH',
            'status' => 'dibuat',
            'total_biaya' => 150000,
        ]);

        $res = $this->actingAs($this->adminScm())
            ->getJson('/admin/distributor')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame('CV Kain Nusantara', $res->json('data.0.nama_toko'));
        $this->assertSame(1, $res->json('data.0.jumlah_po'));

        $detail = $this->actingAs($this->adminScm())
            ->getJson('/admin/distributor/'.$distributor->id)
            ->assertOk()
            ->assertJsonCount(1, 'data.riwayat_po')
            ->assertJsonCount(1, 'data.variants');

        $this->assertSame('PO-20261203-ABCDEFGH', $detail->json('data.riwayat_po.0.nomor_po'));
        $this->assertSame('dibuat', $detail->json('data.riwayat_po.0.status'));
        $this->assertSame(150000, $detail->json('data.riwayat_po.0.total_biaya'));
        $this->assertNotNull($detail->json('data.riwayat_po.0.dibuat_pada'));
    }

    public function test_admin_scm_mengubah_distributor_dan_daftar_variannya(): void
    {
        $m = $this->varian('M');
        $l = $this->varian('L');
        $distributor = Distributor::create(['nama_toko' => 'Lama', 'no_hp' => '0811']);
        $distributor->variants()->sync([$m->id]);

        $this->actingAs($this->adminScm())
            ->putJson('/admin/distributor/'.$distributor->id, [
                'nama_toko' => 'CV Kain Baru',
                'no_hp' => '082233445566',
                'variant_ids' => [$l->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_toko', 'CV Kain Baru')
            ->assertJsonPath('data.no_hp', '082233445566')
            ->assertJsonCount(1, 'data.variants');

        $distributor->refresh();
        $this->assertSame('CV Kain Baru', $distributor->nama_toko);
        $this->assertSame([$l->id], $distributor->variants()->pluck('variants.id')->all());
    }

    public function test_distributor_wajib_punya_nama_dan_nomor(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/distributor', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_toko', 'no_hp']);

        $this->assertSame(0, Distributor::count());
    }

    public function test_varian_distributor_harus_ada_dan_distributor_harus_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/distributor', [
                'nama_toko' => 'CV Kain',
                'no_hp' => '0811',
                'variant_ids' => [999999],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('variant_ids.0');

        $distributor = Distributor::create(['nama_toko' => 'CV Kain', 'no_hp' => '0811']);

        $this->actingAs($this->adminScm())
            ->getJson('/admin/distributor/999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Distributor tidak ditemukan');

        $this->actingAs($this->adminScm())
            ->putJson('/admin/distributor/999999', ['nama_toko' => 'X', 'no_hp' => '0811'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Distributor tidak ditemukan');

        $this->assertSame(1, Distributor::count());
    }

    public function test_kelola_distributor_hanya_admin_scm(): void
    {
        $distributor = Distributor::create(['nama_toko' => 'CV Kain', 'no_hp' => '0811']);
        $payload = ['nama_toko' => 'CV Kain', 'no_hp' => '0811'];

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/distributor', $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/distributor/'.$distributor->id)
            ->assertForbidden();

        $this->assertSame(1, Distributor::count());
    }
}
