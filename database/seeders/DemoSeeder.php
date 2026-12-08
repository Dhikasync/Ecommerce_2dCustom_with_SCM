<?php

namespace Database\Seeders;

use App\Models\Auth\User;
use App\Models\Courier;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

/**
 * Data demo untuk verifikasi runtime: alamat toko, katalog, dan dua akun
 * Admin. Bukan fitur aplikasi - akun Admin memang disiapkan di luar
 * aplikasi sesuai aturan proyek, dan seeder ini adalah bentuk "setup" yang
 * bisa diulang.
 *
 * Aman dijalankan berkali-kali: baris yang sudah ada tidak ditimpa, jadi
 * stok yang sudah berubah karena penjualan tidak dikembalikan ke angka demo.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /** Kode lokasi RajaOngkir yang benar-benar ada (GROGOL, Jakarta Barat). */
    private const KODE_LOKASI_TOKO = '17473';

    private const LABEL_LOKASI_TOKO = 'GROGOL, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11450';

    /**
     * Layanan yang dijual pada data demo. Barisnya berasal dari
     * `rajaongkir:sinkron-layanan`; seeder hanya mengaktifkan yang sudah ada,
     * karena sinkronisasi butuh kuota RajaOngkir dan tidak boleh jalan diam-diam.
     *
     * @var list<array{kode: string, layanan: string}>
     */
    private const KURIR_DEMO = [
        ['kode' => 'jne', 'layanan' => 'REG'],
        ['kode' => 'jne', 'layanan' => 'YES'],
        ['kode' => 'pos', 'layanan' => 'Pos Reguler'],
    ];

    public function run(): void
    {
        $this->buatAdmin();
        $this->buatAlamatToko();

        $tas = Category::firstOrCreate(
            ['nama' => 'Tas'],
            ['deskripsi' => 'Tas kanvas dan anyaman'],
        );

        $dompet = Category::firstOrCreate(
            ['nama' => 'Dompet'],
            ['deskripsi' => 'Dompet dan pouch kain'],
        );

        $tote = Product::firstOrCreate(
            ['nama' => 'Tote Bag Kanvas'],
            [
                'category_id' => $tas->id,
                'deskripsi' => 'Tote bag kanvas 12 oz dengan sablon sederhana.',
                'tipe' => 'jadi',
                'harga_dasar' => 150000,
                'is_aktif' => true,
            ],
        );

        $pouch = Product::firstOrCreate(
            ['nama' => 'Pouch Kanvas'],
            [
                'category_id' => $dompet->id,
                'deskripsi' => 'Pouch kanvas kecil untuk perlengkapan harian.',
                'tipe' => 'jadi',
                'harga_dasar' => 45000,
                'is_aktif' => true,
            ],
        );

        $this->buatVarian($tote, [
            'sku' => 'TOT-BG-CKL',
            'ukuran' => '40x30 cm',
            'warna' => 'Cokelat',
            'ketebalan' => '12 oz',
            'harga' => 150000,
            'berat' => 300,
            'moq' => 1,
            'stok_fisik' => 25,
            'stok_minimum' => 5,
        ]);

        $this->buatVarian($tote, [
            'sku' => 'TOT-BG-HTM',
            'ukuran' => '40x30 cm',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 155000,
            'berat' => 300,
            'moq' => 1,
            'stok_fisik' => 10,
            'stok_minimum' => 3,
        ]);

        $this->buatVarian($pouch, [
            'sku' => 'PCH-KVS-ABU',
            'ukuran' => '20x15 cm',
            'warna' => 'Abu',
            'ketebalan' => '10 oz',
            'harga' => 45000,
            'berat' => 120,
            'moq' => 2,
            'stok_fisik' => 40,
            'stok_minimum' => 8,
        ]);

        $this->aktifkanKurir();

        $this->command?->info('Data demo siap. Login Admin: admin@nichibag.test / scm@nichibag.test (kata sandi "password").');
        $this->command?->warn('Ubah kata sandi itu sebelum aplikasi diakses orang lain; alamat toko dapat diganti lewat pengaturan pengiriman.');
    }

    /** Hanya baris yang sudah tersinkron yang bisa diaktifkan; tanpa itu tidak ada yang berubah. */
    private function aktifkanKurir(): void
    {
        foreach (self::KURIR_DEMO as $pilihan) {
            Courier::query()
                ->where('kode', $pilihan['kode'])
                ->where('layanan', $pilihan['layanan'])
                ->update(['is_aktif' => true]);
        }
    }

    /** NFR tidak mengatur kata sandi; dipakai "password" supaya demo bisa langsung dibuka. */
    private function buatAdmin(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@nichibag.test'],
            [
                'name' => 'Admin Ecommerce Demo',
                'password' => 'password',
                'role' => 'admin_ecommerce',
                'email_verified_at' => now(),
                'is_aktif' => true,
            ],
        );

        User::firstOrCreate(
            ['email' => 'scm@nichibag.test'],
            [
                'name' => 'Admin SCM Demo',
                'password' => 'password',
                'role' => 'admin_scm',
                'email_verified_at' => now(),
                'is_aktif' => true,
            ],
        );
    }

    /**
     * `id` tidak ada di `$fillable`, jadi `firstOrNew(['id' => 1])` membuang
     * id saat insert. Nilainya ditulis eksplisit setelah baris dibuat.
     */
    private function buatAlamatToko(): void
    {
        $toko = ShopSetting::query()->firstOrNew([]);
        $toko->id = 1;
        $toko->fill([
            'alamat_jalan' => 'Jl. Contoh No. 1, Jakarta Barat (data demo)',
            'kode_lokasi' => self::KODE_LOKASI_TOKO,
            'label_lokasi' => self::LABEL_LOKASI_TOKO,
        ]);
        $toko->save();
    }

    /**
     * Stok demo dibuat bersama baris kartu stoknya, karena angka stok tanpa
     * jejak tidak bisa diaudit. Varian yang sudah ada tidak disentuh.
     *
     * @param  array<string, mixed>  $data
     */
    private function buatVarian(Product $produk, array $data): void
    {
        $varian = Variant::firstOrCreate(
            ['sku' => $data['sku']],
            [...$data, 'product_id' => $produk->id, 'stok_direservasi' => 0],
        );

        if (! $varian->wasRecentlyCreated) {
            return;
        }

        StockMovement::create([
            'variant_id' => $varian->id,
            'tipe' => 'stok_awal',
            'jumlah_masuk' => $varian->stok_fisik,
            'jumlah_keluar' => 0,
            'stok_fisik_setelah' => $varian->stok_fisik,
            'stok_direservasi_setelah' => 0,
            'alasan' => 'Stok awal data demo',
            'referensi' => 'DemoSeeder',
        ]);
    }
}
