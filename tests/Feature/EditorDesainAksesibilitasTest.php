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
 * S-CDSN-01 step 5, ACCESSIBILITY.md #2/#3/#8, INTERACTION-GUIDELINES #9:
 * - editor bisa dipakai dengan keyboard: panah geser 1 px (Shift 10 px),
 *   Delete hapus elemen, Ctrl+Z undo, Ctrl+S simpan draft;
 * - area cetak dijelaskan dengan teks, bukan hanya garis;
 * - perubahan status diumumkan lewat area aria-live="polite";
 * - halaman gagal editor aksesibel dan focus ring Maroon 2 px terpasang;
 * - heading satu H1 dan skip link tersedia.
 */
class EditorDesainAksesibilitasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_area_cetak_dan_petunjuk_keyboard_dijelaskan_dengan_teks(): void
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
        $this->assertSame('keterangan-area-cetak', $stage->getAttribute('aria-describedby'));

        $shortcut = $stage->getAttribute('aria-keyshortcuts');
        foreach (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Delete', 'Control+Z', 'Control+S'] as $tombol) {
            $this->assertStringContainsString($tombol, $shortcut);
        }

        $keterangan = $xpath->query('//*[@id="keterangan-area-cetak"]')->item(0);
        $this->assertNotNull($keterangan);
        $teks = preg_replace('/\s+/', ' ', $keterangan->textContent);
        $this->assertStringContainsString('Area Cetak Aman', $teks);
        $this->assertStringContainsString('300', $teks);
        $this->assertStringContainsString('200', $teks);
        $this->assertStringContainsString('px', $teks);
        $this->assertStringContainsString('Elemen di luar area cetak dikembalikan ke posisi valid terakhir', $teks);
        $this->assertStringContainsString('Panah', $teks);
        $this->assertStringContainsString('Shift', $teks);
        $this->assertStringContainsString('Delete', $teks);
        $this->assertStringContainsString('Ctrl+Z', $teks);
        $this->assertStringContainsString('Ctrl+S', $teks);
    }

    public function test_area_status_aria_live_dan_heading_tunggal(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);
        $varian = $this->varian($produk);

        $xpath = $this->xpath(
            $this->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $status = $xpath->query('//*[@data-editor-status]')->item(0);
        $this->assertNotNull($status);
        $this->assertSame('status', $status->getAttribute('role'));
        $this->assertSame('polite', $status->getAttribute('aria-live'));
        $this->assertStringContainsString('sr-only', $status->getAttribute('class'));

        $this->assertSame(1, $xpath->query('//h1')->length);

        $skip = $xpath->query('//a[@href="#konten-utama"]')->item(0);
        $this->assertNotNull($skip);
        $this->assertStringContainsString('Lewati ke konten utama', $skip->textContent);
    }

    public function test_skrip_editor_menangani_keyboard_dan_undo(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            'keydown',
            'ArrowUp',
            'ArrowDown',
            'ArrowLeft',
            'ArrowRight',
            'Delete',
            'Backspace',
            'ctrlKey',
            'metaKey',
            'shiftKey',
            'preventDefault',
            "'z'",
            "'s'",
            'geserElemen',
            'hapusElemenTerpilih',
            'riwayatUndo',
            'simpanRiwayat',
            'pulihkanSnapshot',
            'undo',
            '[data-editor-status]',
            'Elemen dihapus',
            'Perubahan dibatalkan',
            'tombolSimpan?.click()',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
    }

    public function test_baris_lapisan_bisa_dipilih_dengan_keyboard(): void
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
                'y' => 60,
                'lebar' => 120,
                'tinggi' => 40,
                'z' => 1,
            ]]],
            'status' => 'draft',
            'versi' => 1,
        ]);

        $xpath = $this->xpath(
            $this->actingAs($user)
                ->get('/desain/editor/'.$produk->id.'?variant_id='.$varian->id)
                ->assertOk()
                ->getContent()
        );

        $pilih = $xpath->query('//li[@data-lapisan-item]//button[@data-lapisan-pilih]')->item(0);
        $this->assertNotNull($pilih);
        $this->assertStringContainsString('min-h-[44px]', $pilih->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//*[@data-lapisan-nama]', $pilih)->item(0));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="type"]', $pilih)->item(0));

        $js = file_get_contents(resource_path('js/editor-desain.js'));
        $this->assertStringContainsString('data-lapisan-pilih', $js);
    }

    public function test_halaman_gagal_editor_aksesibel_dan_focus_ring_global(): void
    {
        $produk = $this->produkCustom();
        $this->template($produk);

        $xpath = $this->xpath($this->get('/desain/editor/999999')->assertNotFound()->getContent());

        $gagal = $xpath->query('//*[@data-editor-gagal]')->item(0);
        $this->assertNotNull($gagal);
        $this->assertSame('alert', $gagal->getAttribute('role'));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));

        $kembali = $xpath->query('.//a[@href="'.route('home').'"]', $gagal)->item(0);
        $this->assertNotNull($kembali);
        $this->assertStringContainsString('min-h-[44px]', $kembali->getAttribute('class'));

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString('outline: 2px solid var(--color-maroon)', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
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
