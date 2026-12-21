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
 * S-CDSN-01 step 3, FR-CDSN-02 #2-#8, FR-CDSN-03, CMP-22, INTERACTION-GUIDELINES #7:
 * - kanvas Konva.js: wadah stage, template, garis area cetak berlabel, elemen,
 *   Transformer (handle resize / rotate);
 * - panel properti kanan: posisi, ukuran, warna, font tertutup TBD-06, rotasi,
 *   Bawa ke Depan / Kirim ke Belakang, Hapus Elemen;
 * - drag / resize / rotate di luar area cetak kembali ke posisi valid terakhir
 *   dengan toast CMP-08 `Elemen tidak boleh keluar dari area cetak`;
 * - Tambah Teks menambah elemen teks baru di kanvas;
 * - data template, area cetak, dan elemen draft dibawa ke skrip editor.
 */
class EditorDesainKanvasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_kanvas_menyediakan_wadah_konva_dan_area_cetak_berlabel(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $stage = $xpath->query('//*[@data-konva-stage]')->item(0);
        $this->assertNotNull($stage);
        $this->assertSame('application', $stage->getAttribute('role'));
        $this->assertSame('0', $stage->getAttribute('tabindex'));
        $this->assertSame('keterangan-area-cetak', $stage->getAttribute('aria-describedby'));
        $this->assertStringContainsString('Kanvas desain interaktif', $stage->getAttribute('aria-label'));
        $this->assertStringContainsString('absolute inset-0', $stage->getAttribute('class'));
        $this->assertStringContainsString('touch-none', $stage->getAttribute('class'));

        $keterangan = $xpath->query('//*[@id="keterangan-area-cetak"]')->item(0);
        $this->assertNotNull($keterangan);
        $this->assertStringContainsString('Area Cetak Aman', $keterangan->textContent);
        $this->assertStringContainsString('300', $keterangan->textContent);
        $this->assertStringContainsString('200', $keterangan->textContent);
        $this->assertStringContainsString('px', $keterangan->textContent);

        // Fallback HTML tetap ada untuk tes step 1 dan saat JS belum siap.
        $this->assertNotNull($xpath->query('//*[@data-template-gambar]')->item(0));

        $area = $xpath->query('//*[@data-area-cetak]')->item(0);
        $this->assertNotNull($area);
        $this->assertStringContainsString('Area Cetak Desain', $area->textContent);
    }

    public function test_panel_properti_elemen_memiliki_kontrol_cmp22_dan_terkunci_tanpa_pilihan(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $properti = $xpath->query('//*[@data-editor-properties]')->item(0);
        $this->assertNotNull($properti);

        $input = [
            'data-properti-x' => ['properti-x', 'X'],
            'data-properti-y' => ['properti-y', 'Y'],
            'data-properti-lebar' => ['properti-lebar', 'Lebar'],
            'data-properti-tinggi' => ['properti-tinggi', 'Tinggi'],
            'data-properti-rotasi' => ['properti-rotasi', 'Rotasi'],
            'data-properti-warna' => ['properti-warna', 'Warna'],
            'data-properti-isi' => ['properti-isi', 'Teks'],
            'data-properti-ukuran' => ['properti-ukuran', 'Ukuran Huruf'],
        ];

        foreach ($input as $atribut => [$id, $label]) {
            $elemen = $xpath->query('.//input[@'.$atribut.']', $properti)->item(0);
            $this->assertNotNull($elemen, "Input {$label} tidak ditemukan.");
            $this->assertSame($id, $elemen->getAttribute('id'));
            $this->assertTrue($elemen->hasAttribute('disabled'), "Input {$label} harus terkunci tanpa pilihan.");
            $this->assertStringContainsString('min-h-[44px]', $elemen->getAttribute('class'));

            $teksLabel = $xpath->query('.//label[@for="'.$id.'"]', $properti)->item(0);
            $this->assertNotNull($teksLabel, "Label {$label} tidak ditemukan.");
            $this->assertSame($label, trim($teksLabel->textContent));
        }

        $font = $xpath->query('.//select[@data-properti-font]', $properti)->item(0);
        $this->assertNotNull($font);
        $this->assertTrue($font->hasAttribute('disabled'));
        $opsi = $xpath->query('.//option', $font);
        $this->assertSame(1, $opsi->length);
        $this->assertSame('Fraunces', trim($opsi->item(0)->textContent));
        $this->assertStringContainsString('Daftar font menunggu keputusan TBD-06', $properti->textContent);
        // Bukan font picker bebas: tidak ada input teks untuk font.
        $this->assertSame(0, $xpath->query('.//input[@data-properti-font]', $properti)->length);

        $tombol = [
            'data-properti-naik' => ['Bawa ke Depan', 'arrow-up'],
            'data-properti-turun' => ['Kirim ke Belakang', 'arrow-down'],
            'data-properti-hapus' => ['Hapus Elemen', 'trash-2'],
        ];

        foreach ($tombol as $atribut => [$label, $ikon]) {
            $elemen = $xpath->query('.//button[@'.$atribut.']', $properti)->item(0);
            $this->assertNotNull($elemen, "Tombol {$label} tidak ditemukan.");
            $this->assertTrue($elemen->hasAttribute('disabled'));
            $this->assertStringContainsString($label, $elemen->textContent);
            $this->assertStringContainsString('min-h-[44px]', $elemen->getAttribute('class'));
            $this->assertStringContainsString('min-w-[44px]', $elemen->getAttribute('class'));
            $this->assertNotNull($xpath->query('.//i[@data-lucide="'.$ikon.'"]', $elemen)->item(0));
        }

        $hapus = $xpath->query('.//button[@data-properti-hapus]', $properti)->item(0);
        $this->assertStringContainsString('text-danger', $hapus->getAttribute('class'));

        $this->assertStringContainsString(
            'Pilih elemen di kanvas untuk melihat posisi, ukuran, warna, font, rotasi, dan lapisan.',
            $properti->textContent
        );
    }

    public function test_halaman_editor_menyertakan_toast_cmp08_untuk_peringatan(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $toast = $xpath->query('//*[@data-toast]')->item(0);
        $this->assertNotNull($toast);
        $this->assertTrue($toast->hasAttribute('hidden'));
        $this->assertSame('status', $toast->getAttribute('role'));
        $this->assertNotNull($xpath->query('.//*[@data-toast-message]', $toast)->item(0));
    }

    public function test_data_editor_membawa_template_area_dan_elemen_draft_untuk_konva(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        Design::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => [
                [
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
                ],
                [
                    'tipe' => 'gambar',
                    'berkas' => 'desain/gambar/1/logo.png',
                    'x' => 70,
                    'y' => 100,
                    'lebar' => 80,
                    'tinggi' => 80,
                    'rotasi' => 0,
                    'z' => 2,
                ],
            ]],
            'status' => 'draft',
            'versi' => 1,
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

        $this->assertSame(800, $data['template']['lebar_kanvas']);
        $this->assertSame(600, $data['template']['tinggi_kanvas']);
        $this->assertSame(50, $data['template']['area_x']);
        $this->assertSame(40, $data['template']['area_y']);
        $this->assertSame(300, $data['template']['area_lebar']);
        $this->assertSame(200, $data['template']['area_tinggi']);
        $this->assertSame('/storage/template/tas.png', $data['template']['file_url']);

        $elemen = collect($data['draft']['data_desain']['elemen']);
        $teks = $elemen->firstWhere('tipe', 'teks');
        $gambar = $elemen->firstWhere('tipe', 'gambar');

        $this->assertNotNull($teks);
        $this->assertSame('Nichibag', $teks['isi']);
        $this->assertSame('Fraunces', $teks['font']);
        $this->assertSame(24, $teks['ukuran']);

        $this->assertNotNull($gambar);
        $this->assertSame('desain/gambar/1/logo.png', $gambar['berkas']);
        $this->assertStringContainsString('/storage/desain/gambar/1/logo.png', $gambar['url']);
    }

    public function test_skrip_editor_memakai_konva_dan_menjaga_elemen_di_dalam_area_cetak(): void
    {
        $package = json_decode(file_get_contents(base_path('package.json')), true);
        $dependensi = array_merge(
            $package['dependencies'] ?? [],
            $package['devDependencies'] ?? []
        );
        $this->assertArrayHasKey('konva', $dependensi);

        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            "from 'konva'",
            'new Konva.Stage',
            'new Konva.Layer',
            'new Konva.Transformer',
            'new Konva.Image',
            'new Konva.Rect',
            'new Konva.Text',
            '[data-konva-stage]',
            '[data-editor-data]',
            '[data-tool-tambah-teks]',
            '[data-lapisan-indeks]',
            '[data-properti-x]',
            '[data-properti-y]',
            '[data-properti-lebar]',
            '[data-properti-tinggi]',
            '[data-properti-rotasi]',
            '[data-properti-warna]',
            '[data-properti-font]',
            '[data-properti-isi]',
            '[data-properti-ukuran]',
            '[data-properti-naik]',
            '[data-properti-turun]',
            '[data-properti-hapus]',
            'rotateEnabled: true',
            'dragend',
            'transformend',
            'kotakElemen',
            'diDalamAreaCetak',
            'Elemen tidak boleh keluar dari area cetak',
            'tampilkanToast',
            "variant: 'warning'",
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }

        $this->assertStringContainsString("import { tampilkanToast } from './toast'", $js);
        $this->assertStringNotContainsString('window.location.reload', $js);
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
