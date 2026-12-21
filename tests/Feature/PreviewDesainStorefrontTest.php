<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-CDSN-02, FR-CDSN-04 #1-#4, UC-19: tombol Preview Desain di editor
 * membuka halaman preview Blade yang merender template + elemen, menyimpan
 * gambar preview PNG, menyediakan Edit Lagi dan Tambahkan ke Keranjang, serta
 * menampilkan pesan error yang jelas saat render gagal.
 */
class PreviewDesainStorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_halaman_preview_blade_menampilkan_render_detail_dan_tombol(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom(['nama' => 'Tas Rotan Custom', 'sla_hari' => 7]);
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($user, $template, $varian, [
            $this->teks(['isi' => 'Nichibag', 'perataan' => 'tengah']),
            $this->gambar('desain/gambar/1/logo.png'),
        ]);

        Storage::disk('public')->put(
            'desain/gambar/1/logo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='),
        );

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/'.$desain->id.'/preview?variant_id='.$varian->id.'&quantity=12')
                ->assertOk()
                ->assertViewIs('storefront.desain.preview')
                ->getContent()
        );

        $this->assertNotNull($xpath->query('//*[@data-storefront-header]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-storefront-footer]')->item(0));
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertStringContainsString('Preview Desain', $xpath->query('//h1')->item(0)->textContent);

        $akar = $xpath->query('//*[@data-preview-desain]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame((string) $desain->id, $akar->getAttribute('data-design-id'));
        $this->assertSame((string) $varian->id, $akar->getAttribute('data-variant-id'));
        $this->assertSame('12', $akar->getAttribute('data-jumlah'));
        $this->assertSame(route('desain.preview.store', $desain->id), $akar->getAttribute('data-url-simpan-preview'));
        $this->assertSame(route('keranjang.item.store'), $akar->getAttribute('data-url-keranjang'));
        $this->assertSame(route('keranjang.index'), $akar->getAttribute('data-url-keranjang-index'));

        $this->assertNotNull($xpath->query('//*[@data-preview-skeleton]//*[@data-skeleton-preview]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-preview-kanvas]')->item(0));
        $this->assertNotNull($xpath->query('//script[@data-preview-data]')->item(0));

        $data = json_decode($xpath->query('//script[@data-preview-data]')->item(0)->textContent, true);
        $this->assertSame(800, $data['kanvas']['lebar']);
        $this->assertSame(600, $data['kanvas']['tinggi']);
        $this->assertSame('/storage/template/tas.png', $data['template']['file_url']);
        $this->assertCount(2, $data['elemen']);
        $this->assertSame('Nichibag', $data['elemen'][0]['isi']);
        $this->assertSame('tengah', $data['elemen'][0]['perataan']);
        $this->assertSame('/storage/desain/gambar/1/logo.png', $data['elemen'][1]['url']);

        $teksHalaman = $akar->textContent;
        $this->assertStringContainsString('Tas Rotan Custom', $teksHalaman);
        $this->assertStringContainsString('M / Hitam / 12 oz', $teksHalaman);
        $this->assertStringContainsString('12 pcs', $teksHalaman);
        $this->assertStringContainsString('Rp 175.000', $teksHalaman);
        $this->assertStringContainsString(
            'Estimasi Waktu Produksi: 7 hari kerja setelah status desain Disetujui DAN status pembayaran Lunas',
            $teksHalaman
        );

        $editLagi = $xpath->query('//a[@data-edit-lagi]', $akar)->item(0);
        $this->assertNotNull($editLagi);
        $this->assertStringContainsString('Edit Lagi', $editLagi->textContent);
        $this->assertStringContainsString('/desain/editor/'.$produk->id, $editLagi->getAttribute('href'));
        $this->assertStringContainsString('variant_id='.$varian->id, $editLagi->getAttribute('href'));
        $this->assertStringContainsString('quantity=12', $editLagi->getAttribute('href'));
        $this->assertStringContainsString('template_id='.$template->id, $editLagi->getAttribute('href'));

        $tambah = $xpath->query('//button[@data-tambah-keranjang]', $akar)->item(0);
        $this->assertNotNull($tambah);
        $this->assertStringContainsString('Tambahkan ke Keranjang', $tambah->textContent);
        $this->assertFalse($tambah->hasAttribute('disabled'));
        $this->assertStringContainsString('min-h-[44px]', $tambah->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="shopping-cart"]', $tambah)->item(0));
    }

    public function test_jumlah_preview_dijepit_ke_moq_dan_stok_varian(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk, ['moq' => 10, 'stok_fisik' => 30, 'stok_direservasi' => 5]);
        $desain = $this->desain($user, $template, $varian, [$this->teks()]);

        $xpathBawah = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/'.$desain->id.'/preview?variant_id='.$varian->id.'&quantity=1')
                ->assertOk()
                ->getContent()
        );
        $this->assertSame('10', $xpathBawah->query('//*[@data-preview-desain]')->item(0)->getAttribute('data-jumlah'));

        $xpathAtas = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/'.$desain->id.'/preview?variant_id='.$varian->id.'&quantity=999')
                ->assertOk()
                ->getContent()
        );
        $this->assertSame('25', $xpathAtas->query('//*[@data-preview-desain]')->item(0)->getAttribute('data-jumlah'));
    }

    public function test_preview_blade_gagal_render_menampilkan_pesan_error(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($user, $template, $varian, [
            $this->teks(),
            $this->gambar('desain/gambar/1/hilang.png'),
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/'.$desain->id.'/preview?variant_id='.$varian->id)
                ->assertStatus(422)
                ->assertViewIs('storefront.desain.preview')
                ->getContent()
        );

        $gagal = $xpath->query('//*[@data-preview-gagal]')->item(0);
        $this->assertNotNull($gagal);
        $this->assertSame('alert', $gagal->getAttribute('role'));
        $this->assertStringContainsString(
            'Preview gagal dimuat, periksa kembali elemen desain',
            $gagal->textContent
        );
        $this->assertNotNull($xpath->query('.//a[@href]', $gagal)->item(0));
        $this->assertSame(0, $xpath->query('//*[@data-preview-kanvas]')->length);
    }

    public function test_preview_blade_menolak_desain_user_lain(): void
    {
        $pemilik = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($pemilik, $template, $varian, [$this->teks()]);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/desain/'.$desain->id.'/preview')
            ->assertNotFound()
            ->assertSee('Desain tidak ditemukan');
    }

    public function test_skrip_editor_membuka_preview_setelah_menyimpan_draft(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            '[data-preview-desain]',
            'data-url-preview',
            'simpanDraft',
            'window.location.assign',
            'Preview Desain',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
    }

    public function test_skrip_preview_merender_konva_menyimpan_png_dan_tambah_keranjang(): void
    {
        $this->assertFileExists(resource_path('js/preview-desain.js'));

        $js = file_get_contents(resource_path('js/preview-desain.js'));

        foreach ([
            "from 'konva'",
            'new Konva.Stage',
            'new Konva.Text',
            'new Konva.Image',
            'align:',
            'petaPerataan',
            'toDataURL',
            'FormData',
            'preview.png',
            'data-url-simpan-preview',
            'data-url-keranjang',
            'data-url-keranjang-index',
            'data-preview-data',
            'data-preview-skeleton',
            'data-preview-konten',
            'data-preview-gagal',
            'data-tambah-keranjang',
            'Ditambahkan ke Keranjang',
            'Lihat Keranjang',
            'Preview gagal dimuat, periksa kembali elemen desain',
            'tampilkanToast',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di preview-desain.js.");
        }

        $app = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import './preview-desain'", $app);
    }

    /**
     * @param  array<int, array<string, mixed>>  $elemen
     * @param  array<string, mixed>  $ganti
     */
    private function desain(User $user, Template $template, Variant $varian, array $elemen, array $ganti = []): Design
    {
        return Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => $elemen],
            'status' => 'draft',
            'versi' => 1,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function teks(array $ganti = []): array
    {
        return array_merge([
            'tipe' => 'teks',
            'isi' => 'Nichibag',
            'font' => 'Fraunces',
            'ukuran' => 24,
            'warna' => '#7b1c2e',
            'x' => 60,
            'y' => 50,
            'lebar' => 120,
            'tinggi' => 30,
            'rotasi' => 0,
            'z' => 1,
        ], $ganti);
    }

    /**
     * @return array<string, mixed>
     */
    private function gambar(string $berkas): array
    {
        return [
            'tipe' => 'gambar',
            'berkas' => $berkas,
            'x' => 60,
            'y' => 100,
            'lebar' => 80,
            'tinggi' => 80,
            'rotasi' => 0,
            'z' => 2,
        ];
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produkCustom(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function template(Product $produk, array $ganti = []): Template
    {
        return Template::create(array_merge([
            'product_id' => $produk->id,
            'nama' => 'Template Tas',
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'area_x' => 50,
            'area_y' => 40,
            'area_lebar' => 300,
            'area_tinggi' => 200,
            'is_aktif' => true,
        ], $ganti));
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(Product $produk, array $ganti = []): Variant
    {
        return $produk->variants()->create(array_merge([
            'sku' => 'TAS-M-HTM',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 175000,
            'berat' => 500,
            'moq' => 10,
            'stok_fisik' => 30,
        ], $ganti));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
