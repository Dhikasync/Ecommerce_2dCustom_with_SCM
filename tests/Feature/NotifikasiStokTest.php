<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\CartItem;
use App\Models\Courier;
use App\Models\Distributor;
use App\Models\Notification;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Profil\Address;
use App\Models\PurchaseOrder;
use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SCM-02 #2/#3 (UC-48): saat stok menyentuh Stok Minimum, Admin SCM menerima
 * notifikasi "menipis"; saat stok mencapai 0, Admin SCM menerima notifikasi
 * prioritas tinggi "habis". PO aktif menahan notifikasi menipis saja.
 */
class NotifikasiStokTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rajaongkir.key' => 'kunci-uji',
            'services.rajaongkir.base_url' => 'https://rajaongkir.komerce.id/api/v1',
        ]);

        $this->user = User::factory()->create();
    }

    private function adminScm(bool $aktif = true): User
    {
        return User::factory()->create(['role' => 'admin_scm', 'is_aktif' => $aktif]);
    }

    private function varian(int $fisik, int $minimum, int $direservasi = 0): Variant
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
            'warna' => 'Merah',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => $direservasi,
            'stok_minimum' => $minimum,
        ]);
    }

    private function poAktif(Variant $varian, string $status = 'dibuat'): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'distributor_id' => Distributor::create([
                'nama_toko' => 'CV Kain Nusantara',
                'no_hp' => '081234567890',
            ])->id,
            'nomor_po' => 'PO-'.strtoupper((string) Str::ulid()),
            'status' => $status,
            'total_biaya' => 20000,
        ]);

        $po->purchaseOrderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'Merah',
            'sku' => $varian->sku,
            'quantity' => 5,
            'harga_beli' => 10000,
        ]);

        return $po;
    }

    /** Menurunkan Stok Fisik lewat opname, sehingga Stok Tersedia ikut turun. */
    private function opname(User $admin, Variant $varian, int $fisik): void
    {
        $this->actingAs($admin)
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => $fisik,
                'alasan' => 'Hitung ulang gudang',
            ])
            ->assertOk();
    }

    public function test_stok_menyentuh_batas_minimum_mengirim_notifikasi(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 5);

        $this->opname($admin, $varian, 5);

        $kabar = Notification::where('user_id', $admin->id)->sole();
        $this->assertSame('stok_menipis', $kabar->tipe);
        $this->assertSame('Stok menipis', $kabar->judul);
        $this->assertSame('Stok Tote Bag (Merah) menipis (sisa 5)', $kabar->pesan);
        $this->assertFalse($kabar->is_dibaca);
    }

    public function test_notifikasi_menipis_ditahan_selama_ada_po_aktif(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 5);
        $this->poAktif($varian);

        $this->opname($admin, $varian, 5);

        $this->assertSame(0, Notification::count());

        // Tanda "Menipis" di daftar stok tetap muncul walau notifikasi ditahan.
        $baris = collect($this->actingAs($admin)->getJson('/admin/stok')->json('data'))
            ->firstWhere('sku', $varian->sku);
        $this->assertSame('menipis', $baris['status']);
    }

    public function test_po_selesai_tidak_lagi_menahan_notifikasi(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 5);
        $this->poAktif($varian, 'selesai');

        $this->opname($admin, $varian, 5);

        $this->assertSame(1, Notification::count());
    }

    public function test_stok_habis_mengirim_notifikasi_prioritas_tinggi(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 2);

        $this->opname($admin, $varian, 0);

        $kabar = Notification::where('user_id', $admin->id)->sole();
        $this->assertSame('stok_habis', $kabar->tipe);
        $this->assertSame('Stok habis', $kabar->judul);
        $this->assertSame('Stok Tote Bag (Merah) habis (sisa 0)', $kabar->pesan);
    }

    public function test_stok_habis_tetap_dikabarkan_walau_ada_po_aktif(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 5);
        $this->poAktif($varian);

        $this->opname($admin, $varian, 0);

        $this->assertSame(1, Notification::count());
        $this->assertSame('stok_habis', Notification::sole()->tipe);
    }

    public function test_notifikasi_tidak_diulang_selama_status_tetap_menipis(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 5);

        $this->opname($admin, $varian, 5);
        $this->opname($admin, $varian, 4);

        $this->assertSame(1, Notification::count());
    }

    public function test_stok_masih_aman_tidak_mengirim_notifikasi(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(10, 5);

        $this->opname($admin, $varian, 8);

        $this->assertSame(0, Notification::count());
    }

    public function test_menaikkan_batas_minimum_di_atas_stok_mengirim_notifikasi(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian(5, 0);

        $this->actingAs($admin)
            ->putJson('/admin/stok/varian/'.$varian->id.'/minimum', ['stok_minimum' => 5])
            ->assertOk();

        $this->assertSame('Stok Tote Bag (Merah) menipis (sisa 5)', Notification::sole()->pesan);
    }

    public function test_notifikasi_hanya_untuk_admin_scm_yang_aktif(): void
    {
        $aktif = $this->adminScm();
        $nonaktif = $this->adminScm(false);
        $ecommerce = User::factory()->create(['role' => 'admin_ecommerce']);
        $varian = $this->varian(10, 5);

        $this->opname($aktif, $varian, 5);

        $this->assertDatabaseHas('notifications', ['user_id' => $aktif->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $nonaktif->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $ecommerce->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $this->user->id]);
        $this->assertSame(1, Notification::count());
    }

    public function test_reservasi_checkout_yang_menghabiskan_stok_mengirim_notifikasi(): void
    {
        $admin = $this->adminScm();
        $this->alamatAsal();
        $kurir = Courier::create(['kode' => 'jne', 'nama' => 'JNE', 'layanan' => 'REG', 'is_aktif' => true]);
        Http::fake(['*' => Http::response([
            'meta' => ['message' => 'Success', 'code' => 200, 'status' => 'success'],
            'data' => [[
                'name' => 'JNE',
                'code' => 'jne',
                'service' => 'REG',
                'description' => 'Layanan REG',
                'cost' => 8000,
                'etd' => '2-3 day',
            ]],
        ])]);

        $varian = $this->varian(2, 2);
        $this->actingAs($this->user)
            ->postJson('/keranjang/item', ['variant_id' => $varian->id, 'quantity' => 2])
            ->assertCreated();
        $item = CartItem::where('variant_id', $varian->id)->sole();

        $this->actingAs($this->user)
            ->postJson('/checkout', [
                'item_ids' => [$item->id],
                'address_id' => $this->alamat()->id,
                'courier_id' => $kurir->id,
            ])
            ->assertCreated();

        $kabar = Notification::where('user_id', $admin->id)->sole();
        $this->assertSame('stok_habis', $kabar->tipe);
        $this->assertSame('Stok Tote Bag (Merah) habis (sisa 0)', $kabar->pesan);
    }

    private function alamatAsal(): ShopSetting
    {
        return ShopSetting::forceCreate([
            'id' => 1,
            'alamat_jalan' => 'Jl. Cibeunying No. 12',
            'kode_lokasi' => '4816',
            'label_lokasi' => 'CIBEUNYING, BANDUNG, JAWA BARAT, 40191',
        ]);
    }

    private function alamat(): Address
    {
        return Address::create([
            'user_id' => $this->user->id,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_lengkap' => 'Jl. Sumur Bandung No. 1',
            'kode_lokasi' => '4817',
            'label_lokasi' => 'SUMUR BANDUNG, BANDUNG, JAWA BARAT, 40111',
            'is_utama' => true,
        ]);
    }
}
