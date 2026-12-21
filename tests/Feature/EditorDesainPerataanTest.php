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
 * Permintaan pengguna: elemen teks punya pilihan perataan (rata kiri, tengah,
 * kanan, justify) di panel properti editor, tersimpan di data_desain, dan
 * digambar oleh Konva.Text.
 */
class EditorDesainPerataanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_panel_properti_menampilkan_pilihan_perataan_teks(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $grup = $xpath->query('//*[@data-properti-perataan-grup]')->item(0);
        $this->assertNotNull($grup);
        $this->assertSame('group', $grup->getAttribute('role'));
        $this->assertSame('Perataan teks', $grup->getAttribute('aria-label'));
        $this->assertStringContainsString('Perataan Teks', $grup->textContent);

        $harapan = [
            'kiri' => ['Rata kiri', 'align-left'],
            'tengah' => ['Rata tengah', 'align-center'],
            'kanan' => ['Rata kanan', 'align-right'],
            'justify' => ['Justify', 'align-justify'],
        ];

        foreach ($harapan as $nilai => [$label, $ikon]) {
            $tombol = $xpath->query('.//button[@data-properti-perataan="'.$nilai.'"]', $grup)->item(0);
            $this->assertNotNull($tombol, "Tombol perataan {$nilai} tidak ditemukan.");
            $this->assertSame($label, $tombol->getAttribute('aria-label'));
            $this->assertSame('false', $tombol->getAttribute('aria-pressed'));
            $this->assertTrue($tombol->hasAttribute('disabled'));
            $this->assertStringContainsString('min-h-[44px]', $tombol->getAttribute('class'));
            $this->assertStringContainsString('min-w-[44px]', $tombol->getAttribute('class'));
            $this->assertNotNull($xpath->query('.//i[@data-lucide="'.$ikon.'"]', $tombol)->item(0));
        }
    }

    public function test_skrip_editor_menerapkan_perataan_ke_node_teks(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            '[data-properti-perataan]',
            'data-properti-perataan',
            'perataan',
            'petaPerataan',
            'kiri',
            'tengah',
            'kanan',
            'justify',
            'align:',
            'node.align(',
            'aria-pressed',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }

        $ikon = file_get_contents(resource_path('js/icons.js'));
        foreach (['AlignLeft', 'AlignCenter', 'AlignRight', 'AlignJustify'] as $nama) {
            $this->assertStringContainsString($nama, $ikon, "Ikon {$nama} belum terdaftar di icons.js.");
        }
    }

    public function test_simpan_draft_menyimpan_perataan_teks_dan_menolak_nilai_asing(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $elemen = [
            'tipe' => 'teks',
            'isi' => 'Nichibag',
            'font' => 'Fraunces',
            'ukuran' => 24,
            'warna' => '#7B1C2E',
            'x' => 80,
            'y' => 80,
            'lebar' => 160,
            'tinggi' => 40,
            'rotasi' => 0,
            'z' => 1,
            'perataan' => 'tengah',
        ];

        $respons = $this->actingAs($user)
            ->withHeaders(['Accept' => 'application/json'])
            ->postJson(route('desain.store'), [
                'template_id' => $template->id,
                'variant_id' => $varian->id,
                'data_desain' => ['elemen' => [$elemen]],
            ])
            ->assertCreated();

        $id = $respons->json('data.id');
        $tersimpan = Design::findOrFail($id);
        $this->assertSame('tengah', $tersimpan->data_desain['elemen'][0]['perataan'] ?? null);

        $this->actingAs($user)
            ->withHeaders(['Accept' => 'application/json'])
            ->postJson(route('desain.store'), [
                'template_id' => $template->id,
                'variant_id' => $varian->id,
                'data_desain' => ['elemen' => [array_merge($elemen, ['perataan' => 'acak'])]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_desain.elemen.0.perataan']);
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
