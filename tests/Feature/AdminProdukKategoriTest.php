<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-02 (4/8): kelola kategori lewat modal CMP-09 di halaman produk.
 * FR-PROD-02, UC-10: nama unik, kategori yang masih dipakai produk tidak bisa
 * dihapus. Endpoint JSON lama tetap membalas JSON lewat content negotiation.
 */
class AdminProdukKategoriTest extends TestCase
{
    use RefreshDatabase;

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function produk(Category $kategori): Product
    {
        return Product::create([
            'category_id' => $kategori->id,
            'nama' => 'Tas Rotan',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'jadi',
            'harga_dasar' => 150000,
        ]);
    }

    public function test_halaman_produk_menampilkan_pemicu_modal_kelola_kategori_dan_daftarnya(): void
    {
        $aksesoris = Category::create([
            'nama' => 'Aksesoris',
            'deskripsi' => 'Pelengkap tas',
        ]);
        $tas = Category::create([
            'nama' => 'Tas',
            'deskripsi' => 'Tas anyaman',
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-kategori-buka', false)
            ->assertSee('Kelola Kategori')
            ->assertSee('data-dialog-kategori', false)
            ->assertSee('data-daftar-kategori', false)
            ->assertSeeInOrder(['Aksesoris', 'Tas'])
            ->assertSee('Pelengkap tas')
            ->assertSee('Tas anyaman')
            ->assertSee('data-baris-kategori="'.$aksesoris->id.'"', false)
            ->assertSee('data-baris-kategori="'.$tas->id.'"', false)
            ->assertSee('data-form-kategori="tambah"', false)
            ->assertSee('action="'.route('kategori.store').'"', false)
            ->assertSee('name="nama"', false)
            ->assertSee('name="deskripsi"', false)
            ->assertSee('Simpan Kategori')
            ->assertSee('aria-label="Ubah Aksesoris"', false)
            ->assertSee('aria-label="Hapus Aksesoris"', false)
            ->assertSee('action="'.route('kategori.update', $aksesoris->id).'"', false)
            ->assertSee('action="'.route('kategori.destroy', $aksesoris->id).'"', false)
            ->assertSee('data-form-ubah-kategori="'.$aksesoris->id.'"', false)
            ->assertSee('data-form-hapus-kategori', false)
            ->assertSee('data-dialog-hapus-kategori', false)
            ->assertSee('Hapus kategori ini?')
            ->assertSee('Ya, Hapus Kategori');
    }

    public function test_modal_kategori_menampilkan_empty_state_bila_belum_ada_kategori(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-kategori-kosong', false)
            ->assertSee('Belum ada kategori')
            ->assertSee('Tambahkan kategori pertama untuk mulai mengelompokkan produk.');
    }

    public function test_admin_menambah_kategori_lewat_form_html_mengarahkan_ke_daftar_produk_dan_menyimpan(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->post('/admin/kategori', [
                'nama' => 'Tas',
                'deskripsi' => 'Tas anyaman',
            ]);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('success', 'Kategori berhasil ditambahkan');

        $this->assertDatabaseHas('categories', [
            'nama' => 'Tas',
            'deskripsi' => 'Tas anyaman',
        ]);
    }

    public function test_form_tambah_kategori_menolak_nama_duplikat_dengan_pesan_dokumen_lewat_html(): void
    {
        Category::create(['nama' => 'Tas']);

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.index'))
            ->post('/admin/kategori', ['nama' => 'tas']);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHasErrors(['nama' => 'Kategori sudah ada']);

        $this->assertSame(1, Category::count());
    }

    public function test_form_tambah_kategori_yang_gagal_validasi_membuka_kembali_modal_dengan_error_field(): void
    {
        $admin = $this->adminEcommerce();

        $response = $this->actingAs($admin)
            ->from(route('produk.index'))
            ->post('/admin/kategori', []);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHasErrors(['nama']);

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-dialog-kategori', false)
            ->assertSee('data-buka-awal="true"', false)
            ->assertSee('data-field-error="nama"', false)
            ->assertSee('Nama wajib diisi');
    }

    public function test_admin_mengubah_kategori_lewat_form_html_mengarahkan_ke_daftar_produk_dan_menyimpan(): void
    {
        $kategori = Category::create(['nama' => 'Tas']);

        $response = $this->actingAs($this->adminEcommerce())
            ->put('/admin/kategori/'.$kategori->id, [
                'nama' => 'Tas Anyaman',
                'deskripsi' => 'Diperbarui',
            ]);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('success', 'Kategori berhasil diubah');

        $this->assertDatabaseHas('categories', [
            'id' => $kategori->id,
            'nama' => 'Tas Anyaman',
            'deskripsi' => 'Diperbarui',
        ]);
    }

    public function test_form_ubah_kategori_yang_gagal_validasi_kembali_dengan_form_terbuka(): void
    {
        Category::create(['nama' => 'Tas']);
        $kategori = Category::create(['nama' => 'Aksesoris']);
        $admin = $this->adminEcommerce();

        $response = $this->actingAs($admin)
            ->from(route('produk.index'))
            ->put('/admin/kategori/'.$kategori->id, [
                '_kategori_id' => $kategori->id,
                'nama' => 'tas',
                'deskripsi' => 'Pelengkap tas',
            ]);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHasErrors(['nama' => 'Kategori sudah ada']);

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('data-buka-awal="true"', false)
            ->assertSee('data-form-ubah-kategori="'.$kategori->id.'"', false)
            ->assertSee('data-terbuka="true"', false)
            ->assertSee('Kategori sudah ada');
    }

    public function test_admin_menghapus_kategori_lewat_form_html_mengarahkan_ke_daftar_produk_dan_menghapus(): void
    {
        $kategori = Category::create(['nama' => 'Tas']);

        $response = $this->actingAs($this->adminEcommerce())
            ->delete('/admin/kategori/'.$kategori->id);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas('success', 'Kategori berhasil dihapus');

        $this->assertDatabaseMissing('categories', ['id' => $kategori->id]);
    }

    public function test_hapus_kategori_yang_dipakai_lewat_form_html_ditolak_dengan_pesan_dokumen(): void
    {
        $kategori = Category::create(['nama' => 'Tas']);
        $this->produk($kategori);

        $response = $this->actingAs($this->adminEcommerce())
            ->from(route('produk.index'))
            ->delete('/admin/kategori/'.$kategori->id);

        $response
            ->assertRedirect(route('produk.index'))
            ->assertSessionHas(
                'error',
                'Kategori masih digunakan oleh produk, pindahkan produk terlebih dahulu'
            );

        $this->assertDatabaseHas('categories', ['id' => $kategori->id]);
    }

    public function test_modul_skrip_admin_menangani_modal_kategori_produk(): void
    {
        $isi = file_get_contents(resource_path('js/admin.js'));

        $this->assertStringContainsString('data-kategori-buka', $isi);
        $this->assertStringContainsString('data-dialog-kategori', $isi);
        $this->assertStringContainsString('data-form-hapus-kategori', $isi);
    }
}
