<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-CDSN-01 step 1, FR-CDSN-02 #1/#10, FR-CDSN-06, UC-17/UC-20:
 * `/desain/editor/{product}` (route `desain.editor`) merender halaman Blade
 * untuk browser dan tetap membalas JSON untuk permintaan JSON.
 *
 * Isi step 1: header hanya-baca (produk, varian, jumlah, MOQ, SLA), layout
 * tiga kolom 280/canvas/280, template + area cetak, tombol draft/preview, dan
 * skeleton canvas CMP-11. Interaksi kanvas menyusul di step berikutnya.
 */
class EditorDesainStorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_editor_merender_halaman_blade_dengan_chrome_storefront(): void
    {
        $produk = $this->produkCustom(['nama' => 'Tas Rotan Custom']);
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id.'&quantity=12')
            ->assertOk()
            ->assertViewIs('storefront.desain.editor')
            ->assertSee('data-storefront-header', false)
            ->assertSee('data-storefront-footer', false)
            ->assertSee('Lewati ke konten utama')
            ->assertSee('Tas Rotan Custom')
            ->assertSee('data-editor-desain', false)
            ->assertSee('data-template-id="'.$template->id.'"', false)
            ->assertSee('data-lebar-kanvas="800"', false)
            ->assertSee('data-tinggi-kanvas="600"', false)
            ->assertSee('/storage/template/tas.png', false);
    }

    public function test_header_editor_hanya_baca_menampilkan_produk_varian_jumlah_moq_dan_sla(): void
    {
        $produk = $this->produkCustom([
            'nama' => 'Tas Rotan Custom',
            'sla_hari' => 7,
        ]);
        $this->template($produk);
        $varian = $this->varian($produk, [
            'sku' => 'TAS-M-HTM',
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'moq' => 10,
            'stok_fisik' => 30,
        ]);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id.'&quantity=12')
                ->assertOk()
                ->getContent()
        );

        $header = $xpath->query('//*[@data-editor-header]')->item(0);
        $this->assertNotNull($header);
        $this->assertStringContainsString('Tas Rotan Custom', $header->textContent);
        $this->assertStringContainsString('M / Hitam / 12 oz', $header->textContent);
        $this->assertStringContainsString('12 pcs', $header->textContent);
        $this->assertStringContainsString('MOQ 10 pcs', $header->textContent);
        $this->assertStringContainsString(
            'Estimasi Waktu Produksi: 7 hari kerja setelah status desain Disetujui DAN status pembayaran Lunas',
            $header->textContent
        );

        // Varian dan jumlah tidak boleh bisa diubah di editor.
        $this->assertSame(0, $xpath->query('.//input|.//select|.//textarea', $header)->length);

        $akar = $xpath->query('//*[@data-editor-desain]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame((string) $produk->id, $akar->getAttribute('data-produk-id'));
        $this->assertSame((string) $varian->id, $akar->getAttribute('data-varian-id'));
        $this->assertSame('12', $akar->getAttribute('data-jumlah'));
        $this->assertSame('10', $akar->getAttribute('data-moq'));
        $this->assertSame('7', $akar->getAttribute('data-sla-hari'));
    }

    public function test_jumlah_editor_dijepit_ke_moq_dan_stok_varian(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk, [
            'sku' => 'TAS-1',
            'moq' => 10,
            'stok_fisik' => 30,
            'stok_direservasi' => 5,
        ]);

        $xpathBawah = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id.'&quantity=1')
                ->assertOk()
                ->getContent()
        );
        $headerBawah = $xpathBawah->query('//*[@data-editor-header]')->item(0);
        $this->assertStringContainsString('10 pcs', $headerBawah->textContent);
        $this->assertSame('10', $xpathBawah->query('//*[@data-editor-desain]')->item(0)->getAttribute('data-jumlah'));

        $xpathAtas = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id.'&quantity=999')
                ->assertOk()
                ->getContent()
        );
        $headerAtas = $xpathAtas->query('//*[@data-editor-header]')->item(0);
        $this->assertStringContainsString('25 pcs', $headerAtas->textContent);
        $this->assertSame('25', $xpathAtas->query('//*[@data-editor-desain]')->item(0)->getAttribute('data-jumlah'));
    }

    public function test_varian_tidak_dikenal_menampilkan_state_belum_memilih_varian(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id=999999&quantity=5')
                ->assertOk()
                ->getContent()
        );

        $header = $xpath->query('//*[@data-editor-header]')->item(0);
        $this->assertNotNull($header);
        $this->assertStringContainsString('Varian belum dipilih', $header->textContent);
        $this->assertStringContainsString('Tas Rotan Custom', $header->textContent);

        $akar = $xpath->query('//*[@data-editor-desain]')->item(0);
        $this->assertSame('', $akar->getAttribute('data-varian-id'));
        $this->assertSame('', $akar->getAttribute('data-jumlah'));
        $this->assertNotNull($xpath->query('//a[@href="'.route('katalog.show', $produk->id).'"]')->item(0));
    }

    public function test_layout_tiga_kolom_280_canvas_280_dan_aksi_editor(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $layout = $xpath->query('//*[@data-editor-layout]')->item(0);
        $this->assertNotNull($layout);
        $kelasLayout = $layout->getAttribute('class');
        $this->assertStringContainsString('xl:grid-cols-[280px_minmax(0,1fr)_280px]', $kelasLayout);
        $this->assertStringContainsString('lg:grid-cols-[240px_minmax(0,1fr)_300px]', $kelasLayout);

        $toolbar = $xpath->query('//*[@data-editor-toolbar]')->item(0);
        $this->assertNotNull($toolbar);
        $this->assertSame('Panel alat desain', $toolbar->getAttribute('aria-label'));
        $this->assertStringContainsString('lg:order-1', $toolbar->getAttribute('class'));

        $kanvas = $xpath->query('//*[@data-editor-canvas]')->item(0);
        $this->assertNotNull($kanvas);
        $this->assertStringContainsString('bg-blush-light', $kanvas->getAttribute('class'));
        $this->assertStringContainsString('order-1', $kanvas->getAttribute('class'));

        $properti = $xpath->query('//*[@data-editor-properties]')->item(0);
        $this->assertNotNull($properti);
        $this->assertSame('Panel properti elemen', $properti->getAttribute('aria-label'));

        $aksi = $xpath->query('//*[@data-editor-aksi]')->item(0);
        $this->assertNotNull($aksi);
        $simpan = $xpath->query('.//button[@data-simpan-draft]', $aksi)->item(0);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan sebagai Draft', $simpan->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="save"]', $simpan)->item(0));
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));

        $preview = $xpath->query('.//button[@data-preview-desain]', $aksi)->item(0);
        $this->assertNotNull($preview);
        $this->assertStringContainsString('Preview Desain', $preview->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="eye"]', $preview)->item(0));
        $this->assertStringContainsString('bg-maroon', $preview->getAttribute('class'));

        // S-CDSN-01: tidak ada tombol Tambah ke Keranjang di editor.
        $this->assertSame(0, $xpath->query('//*[contains(normalize-space(.), "Tambah ke Keranjang")]')->length);
    }

    public function test_template_dan_area_cetak_dirender_dengan_koordinat_template(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $gambar = $xpath->query('//*[@data-template-gambar]')->item(0);
        $this->assertNotNull($gambar);
        $this->assertSame('/storage/template/tas.png', $gambar->getAttribute('src'));

        $area = $xpath->query('//*[@data-area-cetak]')->item(0);
        $this->assertNotNull($area);
        $this->assertSame('50', $area->getAttribute('data-area-x'));
        $this->assertSame('40', $area->getAttribute('data-area-y'));
        $this->assertSame('300', $area->getAttribute('data-area-lebar'));
        $this->assertSame('200', $area->getAttribute('data-area-tinggi'));
        $this->assertStringContainsString('border-dashed', $area->getAttribute('class'));
        $this->assertStringContainsString('left: 6.25%', $area->getAttribute('style'));
        $this->assertStringContainsString('top: 6.6667%', $area->getAttribute('style'));
        $this->assertStringContainsString('width: 37.5%', $area->getAttribute('style'));
        $this->assertStringContainsString('height: 33.3333%', $area->getAttribute('style'));
    }

    public function test_editor_menyertakan_skeleton_canvas_cmp11(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $pembungkus = $xpath->query('//*[@data-editor-skeleton]')->item(0);
        $this->assertNotNull($pembungkus);
        $this->assertTrue($pembungkus->hasAttribute('hidden'));

        $skeleton = $this->xpath(Blade::render('<x-skeleton type="editor" />'));
        $wadah = $skeleton->query('//*[@data-skeleton-editor]')->item(0);
        $this->assertNotNull($wadah);
        $this->assertSame('status', $wadah->getAttribute('role'));
        $this->assertSame('true', $wadah->getAttribute('aria-busy'));
        $this->assertSame('Memuat editor desain', $wadah->getAttribute('aria-label'));
        $this->assertNotNull($skeleton->query('.//*[@data-skeleton-editor-toolbar]', $wadah)->item(0));
        $this->assertNotNull($skeleton->query('.//*[@data-skeleton-editor-canvas]', $wadah)->item(0));
        $this->assertNotNull($skeleton->query('.//*[@data-skeleton-editor-properties]', $wadah)->item(0));
        $this->assertStringContainsString('skeleton-shimmer', $skeleton->query('.//*[@data-skeleton-editor-canvas]', $wadah)->item(0)->getAttribute('class'));
    }

    public function test_permintaan_json_tetap_mendapat_json_bukan_blade(): void
    {
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk, ['moq' => 5, 'stok_fisik' => 20]);

        $this->getJson('/desain/editor/'.$produk->id.'?variant_id='.$varian->id.'&quantity=8')
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('data.produk.id', $produk->id)
            ->assertJsonPath('data.produk.sla_hari', 7)
            ->assertJsonPath('data.varian.id', $varian->id)
            ->assertJsonPath('data.varian.moq', 5)
            ->assertJsonPath('data.jumlah', 8)
            ->assertJsonPath('data.template.id', $template->id);
    }

    public function test_browser_mendapat_halaman_error_untuk_produk_tidak_valid(): void
    {
        $bukanCustom = $this->produkCustom(['tipe' => 'jadi', 'sla_hari' => null]);
        $this->template($bukanCustom);

        $this->get('/desain/editor/'.$bukanCustom->id)
            ->assertStatus(422)
            ->assertViewIs('storefront.desain.editor-gagal')
            ->assertSee('Editor hanya tersedia untuk produk custom')
            ->assertSee('href="'.route('katalog.show', $bukanCustom->id).'"', false);

        $tanpaTemplate = $this->produkCustom(['nama' => 'Topi Custom']);
        $this->template($tanpaTemplate, ['is_aktif' => false]);

        $this->get('/desain/editor/'.$tanpaTemplate->id)
            ->assertStatus(422)
            ->assertViewIs('storefront.desain.editor-gagal')
            ->assertSee('Produk custom belum punya template desain aktif');

        $this->get('/desain/editor/999999')
            ->assertNotFound()
            ->assertViewIs('storefront.desain.editor-gagal')
            ->assertSee('Produk tidak ditemukan')
            ->assertSee('href="'.route('home').'"', false);

        $produk = $this->produkCustom();
        $nonaktif = $this->template($produk, ['is_aktif' => false]);

        $this->get('/desain/editor/'.$produk->id.'?template_id='.$nonaktif->id)
            ->assertStatus(422)
            ->assertViewIs('storefront.desain.editor-gagal')
            ->assertSee('Template desain tidak tersedia');
    }

    public function test_halaman_editor_membawa_data_template_dan_draft_untuk_skrip(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $draft = Design::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Nichibag',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
            ]]],
            'status' => 'perlu_revisi',
            'catatan_revisi' => 'Logo terlalu kecil',
            'versi' => 2,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $skrip = $xpath->query('//script[@data-editor-data]')->item(0);
        $this->assertNotNull($skrip);
        $data = json_decode($skrip->textContent, true);
        $this->assertIsArray($data);
        $this->assertSame($template->id, $data['template']['id']);
        $this->assertSame($draft->id, $data['draft']['id']);
        $this->assertSame('perlu_revisi', $data['draft']['status']);
        $this->assertSame('Logo terlalu kecil', $data['draft']['catatan_revisi']);
        $this->assertSame('Nichibag', $data['draft']['data_desain']['elemen'][0]['isi']);

        $akar = $xpath->query('//*[@data-editor-desain]')->item(0);
        $this->assertSame('1', $akar->getAttribute('data-sudah-login'));
        $this->assertSame((string) $draft->id, $akar->getAttribute('data-draft-id'));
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
