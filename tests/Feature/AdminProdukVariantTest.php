<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-02 (3/8): bagian varian di form produk.
 * FR-PROD-01 #3/#8, FR-PROD-03 #1: tabel varian (SKU, ukuran, warna,
 * ketebalan, harga, berat, MOQ), stok hanya-baca, tanpa input stok.
 * Submit form HTML kembali ke form produk dengan flash; endpoint JSON lama
 * tetap membalas JSON.
 */
class AdminProdukVariantTest extends TestCase
{
    use RefreshDatabase;

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function produk(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Rotan',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'jadi',
            'harga_dasar' => 150000,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(Product $produk, array $ganti = []): Variant
    {
        return $produk->variants()->create(array_merge([
            'sku' => 'TAS-HTM-1',
            'ukuran' => '30x40',
            'warna' => 'Hitam',
            'ketebalan' => '2 mm',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 2,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function dataVarian(array $ganti = []): array
    {
        return array_merge([
            'sku' => 'TAS-HTM-1',
            'ukuran' => '30x40',
            'warna' => 'Hitam',
            'ketebalan' => '2 mm',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 2,
        ], $ganti);
    }

    private function pesananAktif(Variant $varian): OrderItem
    {
        $order = Order::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor_pesanan' => 'INV-VAR-'.$varian->id,
            'status' => 'diproses',
            'subtotal_barang' => 150000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'total' => 150000,
            'nama_penerima' => 'Pembeli',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Contoh 1',
        ]);

        return OrderItem::create([
            'order_id' => $order->id,
            'variant_id' => $varian->id,
            'nama_produk' => 'Tas Rotan',
            'nama_varian' => 'Hitam',
            'sku' => $varian->sku,
            'quantity' => 1,
            'harga_satuan' => 150000,
        ]);
    }

    public function test_form_ubah_produk_menampilkan_tabel_varian_tanpa_input_stok(): void
    {
        $produk = $this->produk();
        $varianB = $this->varian($produk, [
            'sku' => 'TAS-B',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 2,
            'stok_fisik' => 10,
            'stok_direservasi' => 2,
        ]);
        $varianA = $this->varian($produk, [
            'sku' => 'TAS-A',
            'harga' => 120000,
            'berat' => 400,
            'moq' => 1,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id.'/edit')
            ->assertOk()
            ->assertSee('data-bagian-varian', false)
            ->assertSee('data-tabel-varian', false)
            ->assertSee('data-form-varian', false)
            ->assertSee('action="'.route('varian.store', $produk->id).'"', false)
            ->assertSee('action="'.route('varian.update', [$produk->id, $varianA->id]).'"', false)
            ->assertSee('action="'.route('varian.destroy', [$produk->id, $varianA->id]).'"', false)
            ->assertSee('name="sku"', false)
            ->assertSee('name="ukuran"', false)
            ->assertSee('name="warna"', false)
            ->assertSee('name="ketebalan"', false)
            ->assertSee('name="harga"', false)
            ->assertSee('name="berat"', false)
            ->assertSee('name="moq"', false)
            ->assertSeeInOrder(['TAS-A', 'TAS-B'])
            ->assertSee('30x40')
            ->assertSee('Hitam')
            ->assertSee('2 mm')
            ->assertSee('Rp 150.000')
            ->assertSee('500 g')
            ->assertSee('2 pcs')
            ->assertSee('8 pcs')
            ->assertSee('Stok Tersedia')
            ->assertSee('aria-label="Ubah TAS-A"', false)
            ->assertSee('aria-label="Hapus TAS-A"', false)
            ->assertSee('data-dialog-hapus-varian', false)
            ->assertDontSee('name="stok_fisik"', false)
            ->assertDontSee('name="stok_direservasi"', false)
            ->assertDontSee('name="stok_minimum"', false);
    }

    public function test_form_tambah_produk_menjelaskan_varian_ditambah_setelah_produk_disimpan(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/create')
            ->assertOk()
            ->assertSee('data-bagian-varian', false)
            ->assertSee('Simpan produk terlebih dahulu untuk menambahkan varian.')
            ->assertDontSee('data-form-varian', false);
    }

    public function test_form_ubah_produk_menampilkan_empty_state_varian_bila_belum_ada(): void
    {
        $produk = $this->produk();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk/'.$produk->id.'/edit')
            ->assertOk()
            ->assertSee('Belum ada varian')
            ->assertSee('data-form-varian', false);
    }

    public function test_admin_menambah_varian_lewat_form_html_mengarahkan_kembali_ke_form_produk(): void
    {
        $produk = $this->produk();

        $response = $this->actingAs($this->adminEcommerce())
            ->post('/admin/produk/'.$produk->id.'/varian', $this->dataVarian());

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHas('success', 'Varian berhasil ditambahkan');

        $this->assertDatabaseHas('variants', [
            'product_id' => $produk->id,
            'sku' => 'TAS-HTM-1',
            'stok_fisik' => 0,
            'stok_direservasi' => 0,
        ]);
    }

    public function test_form_varian_menolak_input_tidak_valid_dengan_redirect_dan_error_field(): void
    {
        $produk = $this->produk();

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.edit', $produk->id))
            ->post('/admin/produk/'.$produk->id.'/varian', []);

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHasErrors(['sku', 'harga', 'berat']);

        $this->assertSame(0, $produk->variants()->count());
    }

    public function test_form_varian_menolak_sku_duplikat_dengan_pesan_dokumen(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TAS-HTM-1']);

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.edit', $produk->id))
            ->post('/admin/produk/'.$produk->id.'/varian', $this->dataVarian(['sku' => 'tas-htm-1']));

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHasErrors(['sku' => 'Kode SKU sudah digunakan']);

        $this->assertSame(1, $produk->variants()->count());
    }

    public function test_admin_mengubah_varian_lewat_form_html_mengarahkan_kembali_ke_form_produk(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk, [
            'harga' => 150000,
            'moq' => 2,
            'stok_fisik' => 10,
            'stok_direservasi' => 2,
        ]);

        $response = $this->actingAs($this->adminEcommerce())
            ->put('/admin/produk/'.$produk->id.'/varian/'.$varian->id, $this->dataVarian([
                'ukuran' => '40x50',
                'harga' => 175000,
                'moq' => 3,
                'stok_fisik' => 99,
            ]));

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHas('success', 'Varian berhasil diubah');

        $this->assertDatabaseHas('variants', [
            'id' => $varian->id,
            'ukuran' => '40x50',
            'harga' => 175000,
            'moq' => 3,
            'stok_fisik' => 10,
            'stok_direservasi' => 2,
        ]);
    }

    public function test_form_ubah_varian_yang_gagal_validasi_kembali_dengan_form_terbuka(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk, ['harga' => 150000]);
        $admin = $this->adminEcommerce();

        $response = $this->actingAs($admin)
            ->from(route('produk.edit', $produk->id))
            ->put('/admin/produk/'.$produk->id.'/varian/'.$varian->id, $this->dataVarian([
                '_varian_id' => $varian->id,
                'harga' => 'abc',
            ]));

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHasErrors(['harga']);

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/produk/'.$produk->id.'/edit')
            ->assertOk()
            ->assertSee('data-form-ubah-varian="'.$varian->id.'"', false)
            ->assertSee('data-terbuka="true"', false)
            ->assertSee('Harga harus berupa bilangan bulat');
    }

    public function test_admin_menghapus_varian_lewat_form_html_mengarahkan_kembali_ke_form_produk(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk);

        $response = $this->actingAs($this->adminEcommerce())
            ->delete('/admin/produk/'.$produk->id.'/varian/'.$varian->id);

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHas('success', 'Varian berhasil dihapus');

        $this->assertDatabaseMissing('variants', ['id' => $varian->id]);
    }

    public function test_hapus_varian_berstok_lewat_form_html_kembali_dengan_pesan_error(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk, ['stok_fisik' => 5]);

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.edit', $produk->id))
            ->delete('/admin/produk/'.$produk->id.'/varian/'.$varian->id);

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHas('error', 'Varian masih memiliki stok, kosongkan stok terlebih dahulu');

        $this->assertDatabaseHas('variants', ['id' => $varian->id]);
    }

    public function test_hapus_varian_dengan_pesanan_aktif_lewat_form_html_kembali_dengan_pesan_error(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk);
        $this->pesananAktif($varian);

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.edit', $produk->id))
            ->delete('/admin/produk/'.$produk->id.'/varian/'.$varian->id);

        $response
            ->assertRedirect(route('produk.edit', $produk->id))
            ->assertSessionHas('error', 'Varian masih memiliki pesanan aktif dan tidak dapat dihapus');

        $this->assertDatabaseHas('variants', ['id' => $varian->id]);
    }

    public function test_modul_skrip_admin_menangani_varian_produk(): void
    {
        $isi = file_get_contents(resource_path('js/admin.js'));

        $this->assertStringContainsString('data-form-varian', $isi);
        $this->assertStringContainsString('data-varian-ubah', $isi);
        $this->assertStringContainsString('data-dialog-hapus-varian', $isi);
    }
}
