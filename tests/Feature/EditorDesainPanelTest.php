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
 * S-CDSN-01 step 2, FR-CDSN-02 #2/#10, FR-CDSN-03, FR-CDSN-05 #4/#5, UC-17/UC-18:
 * - panel tool kiri: Tambah Teks, Unggah Gambar (JPG/PNG maks 5 MB), Template,
 *   dan Lapisan;
 * - panel lapisan: daftar elemen draft dengan ikon per jenis dan tombol mata;
 * - panel template: pilihan template aktif tanpa kehilangan varian/jumlah;
 * - state revisi: catatan Admin + nomor putaran tampil di atas canvas.
 */
class EditorDesainPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_toolbar_kiri_menampilkan_empat_tool_dengan_ikon_dan_target_44px(): void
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

        $harapan = [
            'data-tool-tambah-teks' => ['Tambah Teks', 'type'],
            'data-tool-unggah-gambar' => ['Unggah Gambar', 'upload'],
            'data-tool-template' => ['Template', 'layers'],
            'data-tool-lapisan' => ['Lapisan', 'layers'],
        ];

        foreach ($harapan as $atribut => [$label, $ikon]) {
            $tombol = $xpath->query('.//button[@'.$atribut.']', $toolbar)->item(0);
            $this->assertNotNull($tombol, "Tool {$label} tidak ditemukan.");
            $this->assertStringContainsString($label, $tombol->textContent);
            $this->assertStringContainsString('min-h-[44px]', $tombol->getAttribute('class'));
            $this->assertStringContainsString('min-w-[44px]', $tombol->getAttribute('class'));
            $this->assertNotNull($xpath->query('.//i[@data-lucide="'.$ikon.'"]', $tombol)->item(0));
        }

        $this->assertStringContainsString(
            'JPG/PNG maks 5 MB',
            $toolbar->textContent
        );

        $input = $xpath->query('.//input[@type="file"][@data-input-unggah]', $toolbar)->item(0);
        $this->assertNotNull($input);
        $this->assertSame('image/jpeg,image/png', $input->getAttribute('accept'));
    }

    public function test_panel_lapisan_menampilkan_elemen_draft_dengan_ikon_dan_tombol_mata(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $this->desain($user, $template, $varian, [
            'data_desain' => ['elemen' => [
                [
                    'tipe' => 'teks', 'isi' => 'Nichibag', 'font' => 'Fraunces',
                    'ukuran' => 24, 'warna' => '#7b1c2e',
                    'x' => 60, 'y' => 50, 'lebar' => 120, 'tinggi' => 30, 'z' => 1,
                ],
                [
                    'tipe' => 'gambar', 'berkas' => 'desain/gambar/1/logo.png',
                    'x' => 60, 'y' => 100, 'lebar' => 80, 'tinggi' => 80, 'z' => 2,
                ],
            ]],
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $panel = $xpath->query('//*[@data-editor-layers]')->item(0);
        $this->assertNotNull($panel);
        $this->assertSame('Panel lapisan', $panel->getAttribute('aria-label'));

        $item = $xpath->query('.//*[@data-lapisan-item]', $panel);
        $this->assertSame(2, $item->length);

        $teks = $xpath->query('.//*[@data-lapisan-item][@data-lapisan-tipe="teks"]', $panel)->item(0);
        $this->assertNotNull($teks);
        $this->assertSame('Nichibag', trim($xpath->query('.//*[@data-lapisan-nama]', $teks)->item(0)->textContent));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="type"]', $teks)->item(0));
        $mataTeks = $xpath->query('.//button[@data-lapisan-mata]', $teks)->item(0);
        $this->assertNotNull($mataTeks);
        $this->assertSame('Sembunyikan Nichibag', $mataTeks->getAttribute('aria-label'));
        $this->assertSame('false', $mataTeks->getAttribute('aria-pressed'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="eye"]', $mataTeks)->item(0));
        $this->assertStringContainsString('min-h-[44px]', $mataTeks->getAttribute('class'));
        $this->assertSame('1', $teks->getAttribute('data-lapisan-terlihat'));

        $gambar = $xpath->query('.//*[@data-lapisan-item][@data-lapisan-tipe="gambar"]', $panel)->item(0);
        $this->assertNotNull($gambar);
        $this->assertSame('logo.png', trim($xpath->query('.//*[@data-lapisan-nama]', $gambar)->item(0)->textContent));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="image"]', $gambar)->item(0));

        // Lapisan teratas (z tertinggi) tampil lebih dulu.
        $this->assertSame('gambar', $item->item(0)->getAttribute('data-lapisan-tipe'));
    }

    public function test_panel_lapisan_kosong_menampilkan_pesan_belum_ada_elemen(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $panel = $xpath->query('//*[@data-editor-layers]')->item(0);
        $this->assertNotNull($panel);
        $this->assertStringContainsString('Belum ada elemen', $panel->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-lapisan-item]', $panel)->length);
    }

    public function test_state_revisi_menampilkan_catatan_admin_dan_nomor_putaran_di_atas_canvas(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $this->desain($user, $template, $varian, [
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

        $revisi = $xpath->query('//*[@data-editor-revisi]')->item(0);
        $this->assertNotNull($revisi);
        $this->assertStringContainsString('Revisi ke-2', $revisi->textContent);
        $this->assertStringContainsString('Logo terlalu kecil', $revisi->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="message-circle"]', $revisi)->item(0));

        $kanvas = $xpath->query('//*[@data-editor-canvas]')->item(0);
        $this->assertNotNull($kanvas);
        $this->assertSame($kanvas, $revisi->parentNode);
        $this->assertNotNull($xpath->query('./*[@data-kanvas-frame]', $kanvas)->item(0));

        // Pastikan elemen revisi muncul sebelum frame kanvas.
        $urutan = [];
        foreach ($kanvas->childNodes as $anak) {
            if ($anak instanceof \DOMElement) {
                if ($anak->hasAttribute('data-editor-revisi')) {
                    $urutan[] = 'revisi';
                }
                if ($anak->hasAttribute('data-kanvas-frame')) {
                    $urutan[] = 'frame';
                }
            }
        }
        $this->assertSame(['revisi', 'frame'], array_slice($urutan, 0, 2));
    }

    public function test_draft_biasa_tidak_menampilkan_state_revisi(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $this->desain($user, $template, $varian, [
            'status' => 'draft',
            'catatan_revisi' => null,
            'versi' => 1,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $this->assertNull($xpath->query('//*[@data-editor-revisi]')->item(0));
    }

    public function test_panel_template_menampilkan_template_aktif_dan_pilihan_template_lain(): void
    {
        $produk = $this->produkCustom();
        $pertama = $this->template($produk, ['nama' => 'Template Tas']);
        $kedua = $this->template($produk, ['nama' => 'Template Kedua', 'file' => 'template/kedua.png']);
        $this->template($produk, ['nama' => 'Template Arsip', 'file' => 'template/arsip.png', 'is_aktif' => false]);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id.'&quantity=12')
                ->assertOk()
                ->getContent()
        );

        $panel = $xpath->query('//*[@data-editor-panel-template]')->item(0);
        $this->assertNotNull($panel);
        $this->assertStringContainsString('Template Tas', $panel->textContent);
        $this->assertStringContainsString('Template Kedua', $panel->textContent);
        $this->assertStringNotContainsString('Template Arsip', $panel->textContent);

        $tautan = $xpath->query('.//a[@data-template-pilihan="'.$kedua->id.'"]', $panel)->item(0);
        $this->assertNotNull($tautan);
        $href = $tautan->getAttribute('href');
        $this->assertStringContainsString('template_id='.$kedua->id, $href);
        $this->assertStringContainsString('variant_id='.$varian->id, $href);
        $this->assertStringContainsString('quantity=12', $href);

        $aktif = $xpath->query('.//*[@data-template-pilihan="'.$pertama->id.'"]', $panel)->item(0);
        $this->assertNotNull($aktif);
        $this->assertSame('true', $aktif->getAttribute('aria-current'));

        $skrip = $xpath->query('//script[@data-editor-data]')->item(0);
        $this->assertNotNull($skrip);
        $data = json_decode($skrip->textContent, true);
        $this->assertCount(2, $data['daftar_template']);
        $this->assertSame('Template Tas', $data['daftar_template'][0]['nama']);
        $this->assertSame('Template Kedua', $data['daftar_template'][1]['nama']);
    }

    public function test_skrip_editor_menangani_toggle_panel_dan_visibilitas_lapisan(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            '[data-editor-desain]',
            '[data-tool-panel]',
            '[data-editor-panel-template]',
            '[data-editor-layers]',
            '[data-lapisan-item]',
            '[data-lapisan-mata]',
            'eye-off',
            'aria-expanded',
            'aria-pressed',
            'pasangIkon',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js);
        }

        $this->assertStringNotContainsString('window.location.reload', $js);
        $this->assertStringContainsString("import './editor-desain'", file_get_contents(resource_path('js/app.js')));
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

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function desain(User $user, Template $template, Variant $varian, array $ganti = []): Design
    {
        return Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'status' => 'draft',
            'versi' => 1,
        ], $ganti));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
