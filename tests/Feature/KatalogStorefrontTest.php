<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-KTLG-01 Katalog Produk, FR-KTLG-01, UC-12.
 *
 * Step 1: `/` (route `home`) sebelumnya membalas JSON. Sekarang harus merender
 * halaman Blade storefront berisi kartu produk aktif dan state kosong.
 * Filter, pencarian, urutan, paginasi, header, dan footer menyusul di step
 * berikutnya.
 */
class KatalogStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_merender_halaman_katalog_bukan_json(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('storefront.katalog.index')
            ->assertSee('Katalog Produk')
            ->assertDontSee('Halaman utama Nichibag');
    }

    public function test_kartu_menampilkan_produk_aktif_dengan_nama_harga_moq_dan_cta(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Kanvas']);
        $this->varian($produk, ['sku' => 'TOTE-M', 'harga' => 20000, 'moq' => 5]);
        $this->varian($produk, ['sku' => 'TOTE-S', 'harga' => 15000, 'moq' => 3, 'stok_fisik' => 5]);
        $this->produk(['nama' => 'Produk Nonaktif', 'is_aktif' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Tote Bag Kanvas')
            ->assertDontSee('Produk Nonaktif')
            ->assertSee('Rp 15.000')
            ->assertSee('MOQ 3 pcs')
            ->assertSee('Tambah ke Keranjang');
    }

    public function test_produk_custom_menampilkan_badge_harga_mulai_dan_cta_kustomisasi(): void
    {
        $produk = $this->produk([
            'nama' => 'Paper Bag Custom',
            'tipe' => 'custom',
            'sla_hari' => 3,
            'harga_dasar' => 17500,
        ]);
        $this->varian($produk, ['sku' => 'PBC-1', 'harga' => 17500, 'moq' => 10, 'stok_fisik' => 5]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Paper Bag Custom')
            ->assertSee('Custom')
            ->assertSee('Mulai Rp 17.500')
            ->assertSee('Kustomisasi Desain');
    }

    public function test_produk_stok_habis_menampilkan_cta_nonaktif(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'A', 'stok_fisik' => 0]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Stok Habis');
    }

    public function test_kartu_menautkan_nama_produk_ke_detail_produk(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Kanvas']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(
            route('katalog.show', $produk->id),
            $this->hrefTautan($html, 'Tote Bag Kanvas')
        );
    }

    public function test_cta_produk_jadi_menautkan_ke_detail_produk(): void
    {
        $produk = $this->produk(['nama' => 'Tote Bag Kanvas']);
        $this->varian($produk, ['sku' => 'TOTE-1', 'stok_fisik' => 5]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(
            route('katalog.show', $produk->id),
            $this->hrefTautan($html, 'Tambah ke Keranjang')
        );
    }

    public function test_cta_produk_custom_menautkan_ke_detail_produk(): void
    {
        $produk = $this->produk([
            'nama' => 'Paper Bag Custom',
            'tipe' => 'custom',
            'sla_hari' => 3,
        ]);
        $this->varian($produk, ['sku' => 'PBC-1', 'stok_fisik' => 5]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(
            route('katalog.show', $produk->id),
            $this->hrefTautan($html, 'Kustomisasi Desain')
        );
    }

    public function test_cta_stok_habis_tetap_tombol_nonaktif_tanpa_tautan(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'A', 'stok_fisik' => 0]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertNull($this->hrefTautan($html, 'Stok Habis'));
        $this->assertMatchesRegularExpression(
            '/<button[^>]*disabled[^>]*>(?:(?!<\/button>).)*Stok Habis/s',
            $html
        );
    }

    public function test_kartu_memakai_nama_dua_baris_dan_tekan_skala_touch(): void
    {
        $this->produk(['nama' => 'Tote Bag Kanvas']);

        $this->get('/')
            ->assertOk()
            ->assertSee('line-clamp-2', false)
            ->assertSee('active:scale-[0.98]', false);
    }

    public function test_produk_tanpa_foto_memakai_placeholder_bukan_img(): void
    {
        $this->produk(['nama' => 'Tanpa Foto', 'gambar' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Tanpa Foto')
            ->assertSee('Gambar produk tidak tersedia')
            ->assertDontSee('<img', false);
    }

    public function test_katalog_kosong_menampilkan_pesan_belum_ada_produk(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada produk tersedia');
    }

    public function test_sidebar_menampilkan_kategori_dan_opsi_filter(): void
    {
        Category::firstOrCreate(['nama' => 'Tas']);
        Category::firstOrCreate(['nama' => 'Paper Bag']);
        $this->produk();

        $this->get('/')
            ->assertOk()
            ->assertSee('Filter')
            ->assertSee('Kategori')
            ->assertSeeInOrder(['Paper Bag', 'Tas'])
            ->assertSee('Jenis Produk')
            ->assertSee('Semua')
            ->assertSee('Produk Jadi')
            ->assertSee('Produk Custom')
            ->assertSee('Reset Filter')
            ->assertSee('name="q"', false)
            ->assertSee('name="urut"', false);
    }

    public function test_filter_kategori_menyaring_produk(): void
    {
        $tas = Category::firstOrCreate(['nama' => 'Tas']);
        $paperBag = Category::firstOrCreate(['nama' => 'Paper Bag']);
        $this->produk(['nama' => 'Tote Tas', 'category_id' => $tas->id]);
        $this->produk(['nama' => 'Paper Bag Kraft', 'category_id' => $paperBag->id]);

        $this->get('/?kategori_id='.$tas->id)
            ->assertOk()
            ->assertSee('Tote Tas')
            ->assertDontSee('Paper Bag Kraft')
            ->assertSee('value="'.$tas->id.'"', false);
    }

    public function test_filter_jenis_menyaring_produk_jadi_dan_custom(): void
    {
        $this->produk(['nama' => 'Tote Jadi']);
        $this->produk(['nama' => 'Tote Custom', 'tipe' => 'custom', 'sla_hari' => 3]);

        $this->get('/?jenis=custom')
            ->assertOk()
            ->assertSee('Tote Custom')
            ->assertDontSee('Tote Jadi');

        $this->get('/?jenis=jadi')
            ->assertOk()
            ->assertSee('Tote Jadi')
            ->assertDontSee('Tote Custom');
    }

    public function test_pencarian_menyaring_produk_dan_pesan_tidak_ditemukan(): void
    {
        $this->produk(['nama' => 'Paper Bag Kanvas']);
        $this->produk(['nama' => 'Tote Bag']);

        $this->get('/?q=PAPER')
            ->assertOk()
            ->assertSee('Paper Bag Kanvas')
            ->assertDontSee('Tote Bag');

        $this->get('/?q=tidak-ada')
            ->assertOk()
            ->assertSee('Produk tidak ditemukan')
            ->assertSee('Reset Filter');
    }

    public function test_filter_tanpa_hasil_menampilkan_pesan_dokumen_dan_reset_filter(): void
    {
        $this->produk(['nama' => 'Tote Jadi']);

        $this->get('/?jenis=custom')
            ->assertOk()
            ->assertSee('Tidak ada produk yang sesuai dengan filter ini')
            ->assertSee('Reset Filter');
    }

    public function test_urut_harga_asc_mengurutkan_produk_termurah_dulu(): void
    {
        $mahal = $this->produk(['nama' => 'Produk Mahal']);
        $this->varian($mahal, ['sku' => 'M-1', 'harga' => 30000]);
        $murah = $this->produk(['nama' => 'Produk Murah']);
        $this->varian($murah, ['sku' => 'U-1', 'harga' => 10000]);
        $tengah = $this->produk(['nama' => 'Produk Tengah']);
        $this->varian($tengah, ['sku' => 'T-1', 'harga' => 20000]);

        $this->get('/?urut=harga_asc')
            ->assertOk()
            ->assertSeeInOrder(['Produk Murah', 'Produk Tengah', 'Produk Mahal']);
    }

    public function test_toolbar_menampilkan_jumlah_produk_dan_pilihan_urut(): void
    {
        $this->produk(['nama' => 'Produk A']);
        $this->produk(['nama' => 'Produk B']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Menampilkan 2 produk')
            ->assertSee('name="urut"', false)
            ->assertSee('Termurah')
            ->assertSee('Sebelumnya')
            ->assertSee('Selanjutnya');
    }

    public function test_paginasi_menampilkan_12_produk_per_halaman_dan_halaman_berikutnya(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->produk(['nama' => sprintf('Produk %02d', $i)]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Menampilkan 1–12 dari 13 produk')
            ->assertSee('Produk 01')
            ->assertSee('Produk 12')
            ->assertDontSee('Produk 13')
            ->assertSee('Selanjutnya');

        $this->get('/?page=2')
            ->assertOk()
            ->assertSee('Menampilkan 13–13 dari 13 produk')
            ->assertSee('Produk 13')
            ->assertDontSee('Produk 01')
            ->assertSee('Sebelumnya');
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produk(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(Product $produk, array $ganti = []): void
    {
        $produk->variants()->create(array_merge([
            'sku' => 'TOTE-1',
            'harga' => 50000,
            'berat' => 250,
            'moq' => 1,
        ], $ganti));
    }

    private function hrefTautan(string $html, string $teks): ?string
    {
        $dom = new \DOMDocument;
        $sebelum = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        $xpath = new \DOMXPath($dom);

        foreach ($xpath->query('//a') as $tautan) {
            $isi = trim((string) preg_replace('/\s+/', ' ', $tautan->textContent));

            if (str_contains($isi, $teks)) {
                return $tautan->getAttribute('href');
            }
        }

        return null;
    }
}
