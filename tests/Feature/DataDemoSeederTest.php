<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Courier;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Data demo untuk verifikasi runtime (ongkir, pembayaran, callback) tidak
 * boleh disuntik manual ke basis data: data manual hilang saat
 * `migrate:fresh` dan tidak bisa diulang di mesin lain. Seeder ini adalah
 * bagian *setup*, bukan fitur aplikasi - akun Admin memang disiapkan di
 * luar aplikasi sesuai aturan proyek.
 */
class DataDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menyiapkan_akun_admin_alamat_toko_dan_katalog(): void
    {
        $this->seed(DemoSeeder::class);

        $admin = User::where('email', 'admin@nichibag.test')->sole();
        $this->assertSame('admin_ecommerce', $admin->role);
        $this->assertTrue($admin->is_aktif);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('password', $admin->password));

        $scm = User::where('email', 'scm@nichibag.test')->sole();
        $this->assertSame('admin_scm', $scm->role);
        $this->assertNotNull($scm->email_verified_at);

        $toko = ShopSetting::find(1);
        $this->assertNotNull($toko);
        $this->assertNotEmpty($toko->kode_lokasi);
        $this->assertNotEmpty($toko->alamat_jalan);

        $this->assertSame(2, Category::count());
        $this->assertSame(2, Product::count());
        $this->assertSame(0, Product::where('is_aktif', false)->count(), 'produk demo harus aktif agar muncul di katalog');
        $this->assertSame(3, Variant::count());
    }

    /** Stok tidak boleh muncul dari udara: setiap angka punya baris kartu stok. */
    public function test_setiap_varian_demo_punya_baris_kartu_stok_awal(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (Variant::all() as $varian) {
            $this->assertGreaterThan(0, $varian->stok_fisik, "varian {$varian->sku} harus berstok");

            $gerak = StockMovement::where('variant_id', $varian->id)->sole();
            $this->assertSame('stok_awal', $gerak->tipe);
            $this->assertSame($varian->stok_fisik, $gerak->jumlah_masuk);
            $this->assertSame(0, $gerak->jumlah_keluar);
            $this->assertSame($varian->stok_fisik, $gerak->stok_fisik_setelah);
            $this->assertSame(0, $gerak->stok_direservasi_setelah);
        }
    }

    public function test_seeder_boleh_dijalankan_dua_kali_tanpa_menggandakan_data(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame(2, Category::count());
        $this->assertSame(2, Product::count());
        $this->assertSame(3, Variant::count());
        $this->assertSame(3, StockMovement::count());
        $this->assertSame(1, ShopSetting::count());
    }

    /**
     * FR-CKOT-04 #2/#4: baris kurir lahir Nonaktif dari sinkronisasi, dan
     * Admin yang memilih mana yang dijual. Untuk demo, pilihan itu ikut
     * seeder supaya checkout bisa diuji tanpa klik manual.
     */
    public function test_seeder_mengaktifkan_layanan_kurir_yang_dipilih(): void
    {
        Courier::create(['kode' => 'jne', 'nama' => 'JNE', 'layanan' => 'REG', 'is_aktif' => false]);
        Courier::create(['kode' => 'jne', 'nama' => 'JNE', 'layanan' => 'YES', 'is_aktif' => false]);
        Courier::create(['kode' => 'pos', 'nama' => 'POS', 'layanan' => 'Pos Reguler', 'is_aktif' => false]);
        Courier::create(['kode' => 'tiki', 'nama' => 'TIKI', 'layanan' => 'REG', 'is_aktif' => false]);

        $this->seed(DemoSeeder::class);

        $this->assertTrue(Courier::where('kode', 'jne')->where('layanan', 'REG')->sole()->is_aktif);
        $this->assertTrue(Courier::where('kode', 'jne')->where('layanan', 'YES')->sole()->is_aktif);
        $this->assertTrue(Courier::where('kode', 'pos')->where('layanan', 'Pos Reguler')->sole()->is_aktif);
        $this->assertFalse(
            Courier::where('kode', 'tiki')->sole()->is_aktif,
            'seeder hanya mengaktifkan layanan yang dipilih, bukan semua yang tersinkron',
        );
    }

    /** Sinkronisasi belum jalan bukan alasan seeder gagal. */
    public function test_seeder_tetap_jalan_saat_belum_ada_layanan_kurir(): void
    {
        $this->assertSame(0, Courier::count());

        $this->seed(DemoSeeder::class);

        $this->assertSame(0, Courier::count());
        $this->assertSame(2, Product::count());
    }

    public function test_akun_admin_demo_bisa_login(): void
    {
        $this->seed(DemoSeeder::class);

        $this->postJson('/login', [
            'email' => 'admin@nichibag.test',
            'password' => 'password',
        ])->assertOk();

        $this->assertAuthenticated();
    }
}
