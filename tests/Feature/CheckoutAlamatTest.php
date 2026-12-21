<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Courier;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-CKOT-01 langkah 5, FR-PROF-01 #4/#7/#11/#12, FR-CDSN-06:
 * form "Tambah Alamat Baru" dengan autocomplete lokasi (CMP-02) memanggil
 * GET /lokasi/cari lalu POST /alamat; alamat baru langsung terpilih dan
 * ongkir dihitung ulang.
 */
class CheckoutAlamatTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_checkout_menyediakan_form_alamat_baru_dan_autocomplete_lokasi(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $varian = $this->varian();
        $item = $this->tambahItem($user, $varian, 2);
        $this->kurir();

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/checkout?'.http_build_query(['item_ids' => [$item->id]]))
                ->assertOk()
                ->assertViewIs('storefront.checkout.index')
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-checkout]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('alamat.store'), $akar->getAttribute('data-url-alamat'));
        $this->assertSame(route('lokasi.cari'), $akar->getAttribute('data-url-lokasi'));
        $this->assertSame(
            route('alamat.utama', '__ID__'),
            $akar->getAttribute('data-url-alamat-utama')
        );

        $alamat = $xpath->query('.//*[@data-bagian-alamat]', $akar)->item(0);
        $this->assertNotNull($alamat);
        $this->assertNotNull($xpath->query('.//ul[@data-daftar-alamat]', $alamat)->item(0));
        $this->assertNotNull($xpath->query('.//*[@data-alamat-kosong]', $alamat)->item(0));

        $tambah = $xpath->query('.//button[@data-tambah-alamat]', $alamat)->item(0);
        $this->assertNotNull($tambah);
        $this->assertStringContainsString('Tambah Alamat Baru', $tambah->textContent);

        $form = $xpath->query('.//*[@data-form-alamat]', $alamat)->item(0);
        $this->assertNotNull($form);
        $this->assertTrue($form->hasAttribute('hidden'));
        $this->assertSame('dialog', $form->getAttribute('role'));
        $this->assertSame('true', $form->getAttribute('aria-modal'));
        $this->assertSame('judul-form-alamat', $form->getAttribute('aria-labelledby'));

        $judul = $xpath->query('.//*[@id="judul-form-alamat"]', $form)->item(0);
        $this->assertNotNull($judul);
        $this->assertStringContainsString('Tambah Alamat Baru', $judul->textContent);

        $this->assertNotNull($xpath->query('.//input[@name="nama_penerima"][@aria-describedby="galat-nama-penerima"]', $form)->item(0));
        $this->assertNotNull($xpath->query('.//input[@name="no_hp"][@aria-describedby="galat-no-hp"]', $form)->item(0));
        $this->assertNotNull($xpath->query('.//textarea[@name="alamat_lengkap"][@aria-describedby="galat-alamat-lengkap"]', $form)->item(0));

        $cari = $xpath->query('.//input[@data-cari-lokasi][@aria-describedby="galat-kode-lokasi"]', $form)->item(0);
        $this->assertNotNull($cari);
        $labelCari = $xpath->query('.//label[@for="alamat-cari-lokasi"]', $form)->item(0);
        $this->assertNotNull($labelCari);
        $this->assertStringContainsString('Cari lokasi (kecamatan/kelurahan)', $labelCari->textContent);

        $kode = $xpath->query('.//input[@type="hidden"][@name="kode_lokasi"][@data-kode-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($kode);

        $hasil = $xpath->query('.//*[@data-hasil-lokasi]', $form)->item(0);
        $this->assertNotNull($hasil);
        $this->assertTrue($hasil->hasAttribute('hidden'));
        $this->assertSame('listbox', $hasil->getAttribute('role'));

        $pesanLokasi = $xpath->query('.//*[@data-pesan-lokasi]', $form)->item(0);
        $this->assertNotNull($pesanLokasi);
        $this->assertTrue($pesanLokasi->hasAttribute('hidden'));

        $terpilih = $xpath->query('.//*[@data-lokasi-terpilih]', $form)->item(0);
        $this->assertNotNull($terpilih);
        $this->assertTrue($terpilih->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-label-lokasi-terpilih]', $terpilih)->item(0));

        $utama = $xpath->query('.//input[@type="checkbox"][@name="jadikan_utama"][@data-jadikan-utama]', $form)->item(0);
        $this->assertNotNull($utama);

        foreach (['nama_penerima' => 'galat-nama-penerima', 'no_hp' => 'galat-no-hp', 'alamat_lengkap' => 'galat-alamat-lengkap', 'kode_lokasi' => 'galat-kode-lokasi'] as $field => $id) {
            $galat = $xpath->query('.//*[@data-galat-alamat="'.$field.'"][@id="'.$id.'"][@role="alert"][@hidden]', $form)->item(0);
            $this->assertNotNull($galat, "Kotak galat untuk {$field} tidak ada.");
            $this->assertNotNull($xpath->query('.//i[@data-lucide="circle-alert"]', $galat)->item(0));
        }

        $pesanForm = $xpath->query('.//*[@data-pesan-form-alamat][@role="alert"][@hidden]', $form)->item(0);
        $this->assertNotNull($pesanForm);

        $simpan = $xpath->query('.//button[@type="submit"][@data-simpan-alamat]', $form)->item(0);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Alamat', $simpan->textContent);
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));

        $this->assertGreaterThanOrEqual(1, $xpath->query('.//button[@data-tutup-form-alamat]', $form)->length);
    }

    public function test_skrip_checkout_mengisi_form_alamat_dan_memilih_lokasi(): void
    {
        $js = file_get_contents(resource_path('js/checkout.js'));

        foreach ([
            'data-tambah-alamat',
            'data-form-alamat',
            'data-form-alamat-elemen',
            'data-tutup-form-alamat',
            'data-daftar-alamat',
            'data-alamat-kosong',
            'data-cari-lokasi',
            'data-hasil-lokasi',
            'data-pilih-lokasi',
            'data-kode-lokasi',
            'data-label-lokasi',
            'data-kode-lokasi-terpilih',
            'data-lokasi-terpilih',
            'data-label-lokasi-terpilih',
            'data-pesan-lokasi',
            'data-simpan-alamat',
            'data-label-simpan-alamat',
            'data-galat-alamat',
            'data-teks-galat',
            'data-pesan-form-alamat',
            'data-jadikan-utama',
            'data-url-alamat-utama',
            'data-url-lokasi',
            'nama_penerima',
            'no_hp',
            'alamat_lengkap',
            'kode_lokasi',
            'jadikan_utama',
            'window.axios.get',
            'window.axios.post',
            'window.axios.put',
            'Lokasi tidak ditemukan, coba kata kunci lain',
            'Layanan lokasi sedang bermasalah, silakan coba lagi',
            'Lokasi wajib dipilih',
            'Alamat berhasil ditambahkan',
            'Gagal menyimpan alamat. Silakan coba lagi.',
            'Menyimpan Alamat...',
            'Simpan Alamat',
            'setTimeout',
            'hitungOngkir',
            'pasangIkon',
            'tampilkanToast',
            '=== 401',
            'aria-busy',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di checkout.js.");
        }
    }

    private function tambahItem(User $user, Variant $varian, int $jumlah): CartItem
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        return $cart->cartItems()->create([
            'variant_id' => $varian->id,
            'quantity' => $jumlah,
            'harga_satuan' => $varian->harga,
        ]);
    }

    private function varian(): Variant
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

        return $produk->variants()->create([
            'sku' => 'TOTE-'.uniqid(),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    private function kurir(): Courier
    {
        return Courier::firstOrCreate(
            ['kode' => 'jne', 'layanan' => 'REG'],
            ['nama' => 'JNE', 'is_aktif' => true],
        );
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
