<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-01 #4 (UC-46): Admin SCM menginput stok aktual hasil hitung fisik.
 * Stok Fisik menjadi angka fisik, selisih dan alasan dicatat sebagai
 * `penyesuaian` di kartu stok untuk audit.
 */
class OpnameStokTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm']);
    }

    private function varian(int $fisik, int $direservasi = 0): Variant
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

    public function test_opname_menurunkan_stok_dan_mencatat_selisih(): void
    {
        $varian = $this->varian(10, 2);
        $admin = $this->adminScm();

        $this->actingAs($admin)
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 7,
                'alasan' => 'Tiga tas rusak saat pengecekan',
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_fisik', 7)
            ->assertJsonPath('data.stok_direservasi', 2)
            ->assertJsonPath('data.stok_tersedia', 5)
            ->assertJsonPath('data.selisih', -3);

        $varian->refresh();
        $this->assertSame(7, $varian->stok_fisik);
        $this->assertSame(2, $varian->stok_direservasi);

        $gerakan = StockMovement::where('variant_id', $varian->id)->sole();
        $this->assertSame('penyesuaian', $gerakan->tipe);
        $this->assertSame(0, $gerakan->jumlah_masuk);
        $this->assertSame(3, $gerakan->jumlah_keluar);
        $this->assertSame(7, $gerakan->stok_fisik_setelah);
        $this->assertSame(2, $gerakan->stok_direservasi_setelah);
        $this->assertSame('Tiga tas rusak saat pengecekan', $gerakan->alasan);
        $this->assertSame('admin_scm:'.$admin->id, $gerakan->referensi);
    }

    public function test_opname_menaikkan_stok_dan_mencatat_selisih(): void
    {
        $varian = $this->varian(4);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 9,
                'alasan' => 'Barang ditemukan di rak belakang',
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_fisik', 9)
            ->assertJsonPath('data.selisih', 5);

        $gerakan = StockMovement::where('variant_id', $varian->id)->sole();
        $this->assertSame(5, $gerakan->jumlah_masuk);
        $this->assertSame(0, $gerakan->jumlah_keluar);
        $this->assertSame(9, $gerakan->stok_fisik_setelah);
    }

    public function test_opname_boleh_menetapkan_stok_habis(): void
    {
        $varian = $this->varian(3);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 0,
                'alasan' => 'Rak kosong saat opname',
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_fisik', 0)
            ->assertJsonPath('data.stok_tersedia', 0)
            ->assertJsonPath('data.selisih', -3);

        $this->assertSame(0, $varian->refresh()->stok_fisik);
    }

    public function test_opname_tanpa_selisih_tetap_dicatat_untuk_audit(): void
    {
        $varian = $this->varian(5);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 5,
                'alasan' => 'Hitungan fisik sesuai catatan',
            ])
            ->assertOk()
            ->assertJsonPath('data.selisih', 0);

        $gerakan = StockMovement::where('variant_id', $varian->id)->sole();
        $this->assertSame('penyesuaian', $gerakan->tipe);
        $this->assertSame(0, $gerakan->jumlah_masuk);
        $this->assertSame(0, $gerakan->jumlah_keluar);
        $this->assertSame(5, $gerakan->stok_fisik_setelah);
    }

    /** NFR-SEC-07: penyesuaian stok termasuk aksi sensitif yang harus berjejak. */
    public function test_opname_mencatat_jejak_audit_pelaku_dan_perubahan(): void
    {
        $varian = $this->varian(10, 2);
        $admin = $this->adminScm();

        $this->actingAs($admin)
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 7,
                'alasan' => 'Tiga tas rusak saat pengecekan',
            ])
            ->assertOk();

        $jejak = AuditLog::sole();
        $this->assertSame($admin->id, $jejak->user_id);
        $this->assertSame('penyesuaian_stok', $jejak->aksi);
        $this->assertSame('variants', $jejak->entitas);
        $this->assertSame($varian->id, $jejak->entitas_id);
        $this->assertSame(['stok_fisik' => 10, 'stok_direservasi' => 2], $jejak->data_lama);
        $this->assertSame(['stok_fisik' => 7, 'stok_direservasi' => 2], $jejak->data_baru);
        $this->assertNotNull($jejak->created_at);
    }

    /** Opname yang ditolak validasi tidak boleh meninggalkan jejak setengah jadi. */
    public function test_opname_gagal_tidak_meninggalkan_jejak_audit(): void
    {
        $varian = $this->varian(10);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 4,
            ])
            ->assertStatus(422);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_opname_butuh_alasan_dan_angka_tidak_negatif(): void
    {
        $varian = $this->varian(10);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 4,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan');

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => -1,
                'alasan' => 'Salah ketik',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stok_fisik');

        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_opname_varian_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/999999/opname', [
                'stok_fisik' => 4,
                'alasan' => 'Opname',
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Varian tidak ditemukan');
    }

    public function test_opname_hanya_admin_scm(): void
    {
        $varian = $this->varian(10);

        $this->actingAs(User::factory()->create(['role' => 'admin_ecommerce']))
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 4,
                'alasan' => 'Opname',
            ])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 4,
                'alasan' => 'Opname',
            ])
            ->assertForbidden();

        $this->assertSame(0, StockMovement::count());
    }
}
