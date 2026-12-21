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
 * S-CDSN-01 step 4, FR-CDSN-02 #9/#10, FR-CDSN-03 #1-#4, INTERACTION-GUIDELINES
 * #5/#6, RESPONSIVE-GUIDELINES editor mobile:
 * - tombol Simpan sebagai Draft mengirim elemen ke POST/PUT /desain dan
 *   menampilkan toast sukses `Desainmu sudah disimpan sebagai draft.`;
 * - Guest diarahkan ke Login dengan return URL editor;
 * - input unggah punya progress bar, validasi JPG/PNG maks 5 MB, dan
 *   peringatan resolusi rendah dari server tetap diterima;
 * - mobile: toolbar dan panel properti menjadi bottom sheet yang dibuka dari
 *   bottom bar, bisa ditutup lewat tombol tutup, backdrop, atau Escape, dan
 *   tombol Simpan/Preview tetap tampil di atas canvas.
 */
class EditorDesainAksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_tombol_simpan_draft_membawa_url_dan_skrip_penyimpanan(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $draft = Design::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'status' => 'draft',
            'versi' => 1,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-editor-desain]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('desain.store'), $akar->getAttribute('data-url-simpan'));
        $this->assertSame(route('desain.update', $draft->id), $akar->getAttribute('data-url-ubah'));
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));
        $this->assertSame(route('unggahan.store'), $akar->getAttribute('data-url-unggah'));
        $this->assertSame('1', $akar->getAttribute('data-sudah-login'));
        $this->assertSame((string) $draft->id, $akar->getAttribute('data-draft-id'));

        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            '[data-simpan-draft]',
            'Desainmu sudah disimpan sebagai draft.',
            'data_desain',
            'template_id',
            'variant_id',
            'axios.post',
            'axios.put',
            'tampilkanToast',
            'data-url-login',
            'data-url-ubah',
            'data-draft-id',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
    }

    public function test_tanpa_draft_tombol_simpan_memakai_post_dan_guest_diarahkan_ke_login(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $akar = $xpath->query('//*[@data-editor-desain]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('', $akar->getAttribute('data-url-ubah'));
        $this->assertSame('', $akar->getAttribute('data-draft-id'));
        $this->assertSame('0', $akar->getAttribute('data-sudah-login'));
    }

    public function test_unggah_gambar_memiliki_progres_dan_validasi_lima_mb(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $input = $xpath->query('//input[@data-input-unggah]')->item(0);
        $this->assertNotNull($input);
        $this->assertSame('image/jpeg,image/png', $input->getAttribute('accept'));

        $progres = $xpath->query('//*[@data-progres-unggah]')->item(0);
        $this->assertNotNull($progres);
        $this->assertTrue($progres->hasAttribute('hidden'));
        $this->assertSame('progressbar', $progres->getAttribute('role'));
        $this->assertSame('0', $progres->getAttribute('aria-valuemin'));
        $this->assertSame('100', $progres->getAttribute('aria-valuemax'));
        $this->assertSame('0', $progres->getAttribute('aria-valuenow'));
        $this->assertNotNull($xpath->query('.//*[@data-progres-unggah-bar]', $progres)->item(0));

        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            '[data-input-unggah]',
            '[data-progres-unggah]',
            '[data-progres-unggah-bar]',
            'FormData',
            'onUploadProgress',
            '5 * 1024 * 1024',
            'Format file tidak didukung, gunakan JPG/PNG',
            'Ukuran file melebihi batas maksimum',
            'Resolusi gambar rendah, hasil cetak mungkin kurang tajam',
            'Gambar berhasil diunggah',
            'data-url-unggah',
            'peringatan',
            "variant: 'warning'",
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
    }

    public function test_bottom_sheet_mobile_menyediakan_tombol_alat_dan_properti(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $toolbar = $xpath->query('//*[@data-editor-toolbar]')->item(0);
        $this->assertNotNull($toolbar);
        $this->assertSame('panel-alat', $toolbar->getAttribute('id'));
        $this->assertStringContainsString('hidden', $toolbar->getAttribute('class'));
        $this->assertStringContainsString('lg:flex', $toolbar->getAttribute('class'));

        $properti = $xpath->query('//*[@data-editor-properties]')->item(0);
        $this->assertNotNull($properti);
        $this->assertSame('panel-properti', $properti->getAttribute('id'));
        $this->assertStringContainsString('hidden', $properti->getAttribute('class'));
        $this->assertStringContainsString('lg:block', $properti->getAttribute('class'));

        $bar = $xpath->query('//*[@data-editor-bottom-bar]')->item(0);
        $this->assertNotNull($bar);
        $this->assertStringContainsString('lg:hidden', $bar->getAttribute('class'));
        $this->assertStringContainsString('fixed', $bar->getAttribute('class'));
        $this->assertStringContainsString('bottom-0', $bar->getAttribute('class'));

        $tombolAlat = $xpath->query('.//button[@data-buka-sheet="alat"]', $bar)->item(0);
        $this->assertNotNull($tombolAlat);
        $this->assertSame('panel-alat', $tombolAlat->getAttribute('aria-controls'));
        $this->assertSame('false', $tombolAlat->getAttribute('aria-expanded'));
        $this->assertStringContainsString('Alat', $tombolAlat->textContent);
        $this->assertStringContainsString('min-h-[44px]', $tombolAlat->getAttribute('class'));
        $this->assertStringContainsString('min-w-[44px]', $tombolAlat->getAttribute('class'));

        $tombolProperti = $xpath->query('.//button[@data-buka-sheet="properti"]', $bar)->item(0);
        $this->assertNotNull($tombolProperti);
        $this->assertSame('panel-properti', $tombolProperti->getAttribute('aria-controls'));
        $this->assertStringContainsString('Properti', $tombolProperti->textContent);

        $backdrop = $xpath->query('//*[@data-sheet-backdrop]')->item(0);
        $this->assertNotNull($backdrop);
        $this->assertTrue($backdrop->hasAttribute('hidden'));
        $this->assertStringContainsString('lg:hidden', $backdrop->getAttribute('class'));

        $tutup = $xpath->query('//button[@data-tutup-sheet]');
        $this->assertSame(2, $tutup->length);

        foreach ([$toolbar, $properti] as $panel) {
            $tombolTutup = $xpath->query('.//button[@data-tutup-sheet]', $panel)->item(0);
            $this->assertNotNull($tombolTutup);
            $this->assertSame('Tutup panel', $tombolTutup->getAttribute('aria-label'));
            $this->assertNotNull($xpath->query('.//i[@data-lucide="x"]', $tombolTutup)->item(0));
            $this->assertStringContainsString('lg:hidden', $tombolTutup->getAttribute('class'));
            $this->assertStringContainsString('min-h-[44px]', $tombolTutup->getAttribute('class'));
        }

        $aksi = $xpath->query('//*[@data-editor-aksi]')->item(0);
        $this->assertNotNull($aksi);
        $pembungkusAksi = $aksi->parentNode;
        $this->assertStringContainsString('order-first', $pembungkusAksi->getAttribute('class'));
        $this->assertStringContainsString('lg:order-3', $pembungkusAksi->getAttribute('class'));

        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            '[data-buka-sheet]',
            '[data-tutup-sheet]',
            '[data-sheet-backdrop]',
            'Escape',
            'aria-expanded',
            'kurangiGerakan',
            'animate(',
            '.focus()',
            'max-h-[80vh]',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
    }

    public function test_bottom_sheet_bisa_ditutup_dengan_geser_ke_bawah(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            'touchstart',
            'touchend',
            'sentuhAwal',
            'geserSheet',
            'tutupSheet()',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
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
