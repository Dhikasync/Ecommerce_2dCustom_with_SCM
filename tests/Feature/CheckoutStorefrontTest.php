<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Courier;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Profil\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-CKOT-01 langkah 1: halaman checkout Blade.
 * - negosiasi konten JSON/HTML tetap utuh;
 * - chrome storefront, stepper 2 langkah dengan Data & Pengiriman aktif;
 * - daftar alamat (radio, Lengkapi lokasi), daftar kurir aktif, voucher;
 * - ringkasan pesanan kanan dengan item, subtotal, ongkir, total, SLA custom;
 * - pilihan tidak valid dari browser diarahkan ke keranjang dengan pesan.
 */
class CheckoutStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_checkout_blade_menampilkan_alamat_kurir_ringkasan_dan_stepper(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $varian = $this->varian([
            'sku' => 'TOTE-1',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 20000,
        ]);
        $item = $this->tambahItem($user, $varian, 2);
        $utama = $this->alamat($user, ['is_utama' => true]);
        $this->alamat($user, [
            'nama_penerima' => 'Budi',
            'kode_lokasi' => null,
            'label_lokasi' => null,
            'is_utama' => false,
        ]);
        $this->kurir(['kode' => 'jne', 'nama' => 'JNE', 'layanan' => 'REG']);
        $this->kurir(['kode' => 'pos', 'nama' => 'POS', 'layanan' => 'Kilat']);
        $this->kurir(['kode' => 'tiki', 'nama' => 'TIKI', 'layanan' => 'Ekonomi', 'is_aktif' => false]);

        $url = '/checkout?'.http_build_query(['item_ids' => [$item->id]]);

        $html = $this->actingAs($user)
            ->get($url)
            ->assertOk()
            ->assertViewIs('storefront.checkout.index')
            ->getContent();

        $xpath = $this->xpath($html);

        $this->assertNotNull($xpath->query('//*[@data-storefront-header]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-storefront-footer]')->item(0));
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertStringContainsString('Checkout', $xpath->query('//h1')->item(0)->textContent);

        $stepper = $xpath->query('//*[@data-stepper-checkout]')->item(0);
        $this->assertNotNull($stepper);
        $this->assertStringContainsString('Keranjang', $stepper->textContent);
        $this->assertStringContainsString('Data & Pengiriman', $stepper->textContent);
        $this->assertNotNull($xpath->query('.//a[@href="'.route('keranjang.index').'"]', $stepper)->item(0));
        $langkahAktif = $xpath->query('.//*[@aria-current="step"]', $stepper)->item(0);
        $this->assertNotNull($langkahAktif);
        $this->assertStringContainsString('Data & Pengiriman', $langkahAktif->textContent);

        $akar = $xpath->query('//*[@data-checkout]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('checkout.ongkir'), $akar->getAttribute('data-url-ongkir'));
        $this->assertSame(route('checkout.voucher'), $akar->getAttribute('data-url-voucher'));
        $this->assertSame(route('checkout.buat'), $akar->getAttribute('data-url-buat'));
        $this->assertSame(route('lokasi.cari'), $akar->getAttribute('data-url-lokasi'));
        $this->assertSame(route('alamat.store'), $akar->getAttribute('data-url-alamat'));
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));
        $this->assertSame('jadi', $akar->getAttribute('data-bagian'));
        $this->assertStringContainsString((string) $item->id, $akar->getAttribute('data-item-ids'));

        $skeleton = $xpath->query('.//*[@data-checkout-skeleton]', $akar)->item(0);
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-checkout]', $skeleton)->item(0));

        $alamat = $xpath->query('.//*[@data-bagian-alamat]', $akar)->item(0);
        $this->assertNotNull($alamat);
        $this->assertSame(2, $xpath->query('.//input[@type="radio"][@name="address_id"]', $alamat)->length);
        $terpilih = $xpath->query('.//input[@type="radio"][@name="address_id"][@checked]', $alamat)->item(0);
        $this->assertNotNull($terpilih);
        $this->assertSame((string) $utama->id, $terpilih->getAttribute('value'));
        $this->assertSame(1, $xpath->query('.//input[@type="radio"][@name="address_id"][@disabled]', $alamat)->length);
        $this->assertStringContainsString('Lengkapi lokasi', $alamat->textContent);
        $this->assertStringContainsString('Andhi', $alamat->textContent);
        $this->assertStringContainsString('Budi', $alamat->textContent);

        $tambahAlamat = $xpath->query('.//button[@data-tambah-alamat]', $alamat)->item(0);
        $this->assertNotNull($tambahAlamat);
        $this->assertStringContainsString('Tambah Alamat Baru', $tambahAlamat->textContent);

        $kurir = $xpath->query('.//*[@data-bagian-kurir]', $akar)->item(0);
        $this->assertNotNull($kurir);
        $this->assertSame(2, $xpath->query('.//input[@type="radio"][@name="courier_id"]', $kurir)->length);
        $this->assertStringContainsString('JNE', $kurir->textContent);
        $this->assertStringContainsString('REG', $kurir->textContent);
        $this->assertStringContainsString('POS', $kurir->textContent);
        $this->assertStringNotContainsString('TIKI', $kurir->textContent);

        $voucher = $xpath->query('.//*[@data-bagian-voucher]', $akar)->item(0);
        $this->assertNotNull($voucher);
        $this->assertNotNull($xpath->query('.//input[@name="kode_voucher"]', $voucher)->item(0));
        $pakaiVoucher = $xpath->query('.//button[@data-pakai-voucher]', $voucher)->item(0);
        $this->assertNotNull($pakaiVoucher);
        $this->assertStringContainsString('Pakai', $pakaiVoucher->textContent);

        $ringkasan = $xpath->query('.//*[@data-ringkasan-checkout]', $akar)->item(0);
        $this->assertNotNull($ringkasan);
        $itemCheckout = $xpath->query('.//*[@data-item-checkout]', $ringkasan)->item(0);
        $this->assertNotNull($itemCheckout);
        $this->assertStringContainsString('Tote Bag', $itemCheckout->textContent);
        $this->assertStringContainsString('M / Hitam / 12 oz', $itemCheckout->textContent);
        $this->assertStringContainsString('Rp 20.000', $itemCheckout->textContent);
        $this->assertStringContainsString('Rp 40.000', $itemCheckout->textContent);
        $this->assertStringContainsString('Subtotal', $ringkasan->textContent);
        $this->assertStringContainsString('Ongkir', $ringkasan->textContent);
        $this->assertStringContainsString('Dihitung setelah alamat dan kurir dipilih', $ringkasan->textContent);
        $this->assertStringContainsString('Total', $ringkasan->textContent);

        $buat = $xpath->query('.//button[@data-buat-pesanan]', $ringkasan)->item(0);
        $this->assertNotNull($buat);
        $this->assertStringContainsString('Buat Pesanan', $buat->textContent);
        $this->assertTrue($buat->hasAttribute('disabled'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="arrow-right"]', $buat)->item(0));

        // JSON tetap tersedia dengan bentuk yang sama.
        $this->actingAs($user)
            ->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.bagian', 'jadi')
            ->assertJsonPath('data.subtotal_barang', 40000)
            ->assertJsonPath('data.alamat.dipilih', $utama->id)
            ->assertJsonPath('data.kurir.0.layanan', 'REG')
            ->assertJsonPath('data.kurir.1.layanan', 'Kilat');
    }

    public function test_checkout_custom_menampilkan_badge_custom_dan_estimasi_sla(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Custom',
            'deskripsi' => 'Tas custom',
            'tipe' => 'custom',
            'harga_dasar' => 30000,
            'gambar' => 'produk/custom.jpg',
            'sla_hari' => 5,
            'is_aktif' => true,
        ]);
        $varian = $produk->variants()->create([
            'sku' => 'TAS-CST-L',
            'ukuran' => 'L',
            'warna' => 'Natural',
            'ketebalan' => '12 oz',
            'harga' => 30000,
            'berat' => 300,
            'moq' => 1,
            'stok_fisik' => 5,
        ]);
        $desain = Design::create([
            'user_id' => $user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'draft',
        ]);
        $item = $this->tambahItem($user, $varian, 1, $desain->id);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/checkout?'.http_build_query(['item_ids' => [$item->id]]))
                ->assertOk()
                ->assertViewIs('storefront.checkout.index')
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-checkout]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('custom', $akar->getAttribute('data-bagian'));

        $ringkasan = $xpath->query('.//*[@data-ringkasan-checkout]', $akar)->item(0);
        $this->assertNotNull($ringkasan);
        $this->assertStringContainsString('Tas Custom', $ringkasan->textContent);
        $this->assertStringContainsString('L / Natural / 12 oz', $ringkasan->textContent);
        $this->assertStringContainsString('Custom', $ringkasan->textContent);
        $this->assertStringContainsString('Rp 30.000', $ringkasan->textContent);
        $this->assertStringContainsString(
            'Estimasi 5 hari kerja setelah status desain Disetujui DAN status pembayaran Lunas',
            $ringkasan->textContent
        );
    }

    public function test_browser_checkout_tanpa_pilihan_valid_diarahkan_ke_keranjang(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $varianJadi = $this->varian(['sku' => 'TOTE-1']);
        $itemJadi = $this->tambahItem($user, $varianJadi, 1);

        $this->actingAs($user)
            ->get('/checkout')
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('error', 'Pilih minimal satu item untuk di-checkout');

        $produkCustom = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Custom',
            'deskripsi' => 'Tas custom',
            'tipe' => 'custom',
            'harga_dasar' => 30000,
            'gambar' => 'produk/custom.jpg',
            'sla_hari' => 5,
            'is_aktif' => true,
        ]);
        $varianCustom = $produkCustom->variants()->create([
            'sku' => 'TAS-CST-1',
            'harga' => 30000,
            'berat' => 300,
            'moq' => 1,
            'stok_fisik' => 5,
        ]);
        $desain = Design::create([
            'user_id' => $user->id,
            'variant_id' => $varianCustom->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'draft',
        ]);
        $itemCustom = $this->tambahItem($user, $varianCustom, 1, $desain->id);

        $this->actingAs($user)
            ->get('/checkout?'.http_build_query(['item_ids' => [$itemJadi->id, $itemCustom->id]]))
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas(
                'error',
                'Produk jadi dan produk custom di-checkout terpisah, selesaikan salah satunya terlebih dahulu'
            );

        $halaman = $this->actingAs($user)
            ->followingRedirects()
            ->get('/checkout');
        $halaman->assertOk()->assertViewIs('storefront.keranjang.index');

        $xpath = $this->xpath($halaman->getContent());
        $flash = $xpath->query('//*[@data-flash-error]')->item(0);
        $this->assertNotNull($flash);
        $this->assertSame('alert', $flash->getAttribute('role'));
        $this->assertStringContainsString('Pilih minimal satu item untuk di-checkout', $flash->textContent);
    }

    public function test_guest_checkout_diarahkan_ke_login(): void
    {
        $this->get('/checkout')->assertRedirect(route('login'));
    }

    private function tambahItem(User $user, Variant $varian, int $jumlah, ?int $designId = null): CartItem
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        return $cart->cartItems()->create([
            'variant_id' => $varian->id,
            'design_id' => $designId,
            'quantity' => $jumlah,
            'harga_satuan' => $varian->harga,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(array $ganti = []): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        return $produk->variants()->create(array_merge([
            'sku' => 'TOTE-'.uniqid(),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function alamat(User $user, array $ganti = []): Address
    {
        return Address::create(array_merge([
            'user_id' => $user->id,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_lengkap' => 'Jl. Sumur Bandung No. 1',
            'kode_lokasi' => '4817',
            'label_lokasi' => 'SUMUR BANDUNG, BANDUNG, JAWA BARAT, 40111',
            'is_utama' => true,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function kurir(array $ganti = []): Courier
    {
        $ganti = array_merge([
            'kode' => 'jne',
            'nama' => 'JNE',
            'layanan' => 'REG',
            'is_aktif' => true,
        ], $ganti);

        return Courier::firstOrCreate(
            ['kode' => $ganti['kode'], 'layanan' => $ganti['layanan']],
            ['nama' => $ganti['nama'], 'is_aktif' => $ganti['is_aktif']],
        );
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
