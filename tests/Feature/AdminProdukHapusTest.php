<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-ADM-E-02 (7/8): hapus produk dengan konfirmasi CMP-09.
 * FR-PROD-01 #5: produk yang masih berstok atau memiliki pesanan aktif
 * ditolak; form HTML kembali ke tabel dengan toast. Kontrak JSON lama tetap.
 */
class AdminProdukHapusTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_STOK = 'Produk masih memiliki stok pada salah satu varian, kosongkan stok terlebih dahulu';

    private const PESAN_PESANAN_AKTIF = 'Produk masih memiliki pesanan aktif dan tidak dapat dihapus';

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function kategori(string $nama = 'Tas'): Category
    {
        return Category::firstOrCreate(['nama' => $nama]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produk(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->kategori()->id,
            'nama' => 'Tas Rotan',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'jadi',
            'harga_dasar' => 150000,
        ], $ganti));
    }

    private function pesananUntuk(Product $produk, string $status): OrderItem
    {
        $varian = Variant::create([
            'product_id' => $produk->id,
            'sku' => 'TAS-'.$produk->id.'-'.$status,
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);

        $order = Order::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor_pesanan' => 'INV-'.$produk->id.'-'.$status,
            'status' => $status,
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
            'nama_produk' => $produk->nama,
            'nama_varian' => 'Hitam',
            'sku' => $varian->sku,
            'quantity' => 1,
            'harga_satuan' => 150000,
        ]);
    }

    public function test_tabel_produk_menampilkan_form_dan_dialog_konfirmasi_hapus(): void
    {
        $produk = $this->produk(['nama' => 'Tas Rotan']);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-form-hapus-produk', false)
            ->assertSee('action="'.route('produk.destroy', $produk->id).'"', false)
            ->assertSee('data-nama-produk="Tas Rotan"', false)
            ->assertSee('aria-label="Hapus Tas Rotan"', false)
            ->assertSee('data-dialog-hapus-produk', false)
            ->assertSee('Hapus produk ini?')
            ->assertSee('Ya, Hapus Produk');
    }

    public function test_admin_menghapus_produk_lewat_form_html_mengarahkan_ke_daftar_dan_menghapus(): void
    {
        Storage::fake('public');

        $produk = $this->produk([
            'gambar' => 'produk/foto.jpg',
        ]);
        Storage::disk('public')->put('produk/foto.jpg', 'isi');

        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);

        Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Tas',
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'is_aktif' => true,
        ]);
        Storage::disk('public')->put('template/tas.png', 'isi');

        $this->actingAs($this->adminEcommerce())
            ->delete('/admin/produk/'.$produk->id)
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('success', 'Produk berhasil dihapus');

        $this->assertDatabaseMissing('products', ['id' => $produk->id]);
        $this->assertDatabaseMissing('variants', ['product_id' => $produk->id]);
        $this->assertDatabaseMissing('templates', ['product_id' => $produk->id]);
        Storage::disk('public')->assertMissing('produk/foto.jpg');
        Storage::disk('public')->assertMissing('template/tas.png');
    }

    public function test_hapus_produk_html_ditolak_jika_masih_berstok(): void
    {
        $produk = $this->produk();
        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
            'stok_fisik' => 5,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->delete('/admin/produk/'.$produk->id)
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('error', self::PESAN_STOK);

        $this->assertDatabaseHas('products', ['id' => $produk->id]);
    }

    public function test_hapus_produk_html_ditolak_jika_punya_pesanan_aktif(): void
    {
        $produk = $this->produk();
        $this->pesananUntuk($produk, 'diproses');

        $this->actingAs($this->adminEcommerce())
            ->delete('/admin/produk/'.$produk->id)
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('error', self::PESAN_PESANAN_AKTIF);

        $this->assertDatabaseHas('products', ['id' => $produk->id]);
    }

    public function test_hapus_produk_json_tetap_mengembalikan_json(): void
    {
        $produk = $this->produk();
        $produk->variants()->create([
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
            'stok_fisik' => 5,
        ]);

        $this->actingAs($this->adminEcommerce())
            ->deleteJson('/admin/produk/'.$produk->id)
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_STOK);

        $this->assertDatabaseHas('products', ['id' => $produk->id]);
    }

    public function test_hapus_produk_html_tidak_ditemukan_404(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->delete('/admin/produk/999')
            ->assertNotFound();
    }

    public function test_hapus_produk_hanya_bisa_dilakukan_admin_ecommerce(): void
    {
        $produk = $this->produk();

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->delete('/admin/produk/'.$produk->id)
                ->assertForbidden();
        }

        $this->assertDatabaseHas('products', ['id' => $produk->id]);
    }

    public function test_modul_skrip_admin_menangani_hapus_produk(): void
    {
        $isi = file_get_contents(resource_path('js/admin.js'));

        $this->assertStringContainsString('data-form-hapus-produk', $isi);
        $this->assertStringContainsString('data-dialog-hapus-produk', $isi);
        $this->assertStringContainsString('data-konfirmasi-hapus-produk', $isi);
    }
}
