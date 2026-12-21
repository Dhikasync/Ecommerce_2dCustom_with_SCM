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
 * Permintaan pengguna: nama lapisan di panel Lapisan bisa diubah (rename)
 * lewat tombol pensil, disimpan sebagai `data_desain.elemen.*.nama`, dan
 * dipakai lagi saat draft dibuka.
 */
class EditorDesainNamaLapisanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_panel_lapisan_menampilkan_nama_kustom_dan_tombol_ubah_nama(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $draft = Design::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => [
                [
                    'tipe' => 'teks',
                    'isi' => 'Teks asli',
                    'nama' => 'Judul Utama',
                    'x' => 60,
                    'y' => 60,
                    'lebar' => 120,
                    'tinggi' => 40,
                    'z' => 2,
                ],
                [
                    'tipe' => 'gambar',
                    'berkas' => 'desain/gambar/1/logo.png',
                    'x' => 80,
                    'y' => 80,
                    'lebar' => 80,
                    'tinggi' => 80,
                    'z' => 1,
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

        $teks = $xpath->query('//li[@data-lapisan-item][@data-lapisan-tipe="teks"]')->item(0);
        $this->assertNotNull($teks);
        $this->assertSame('Judul Utama', trim($xpath->query('.//*[@data-lapisan-nama]', $teks)->item(0)->textContent));

        $ubahTeks = $xpath->query('.//button[@data-lapisan-ubah-nama]', $teks)->item(0);
        $this->assertNotNull($ubahTeks);
        $this->assertSame('Ubah nama Judul Utama', $ubahTeks->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $ubahTeks->getAttribute('class'));
        $this->assertStringContainsString('min-w-[44px]', $ubahTeks->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="pencil"]', $ubahTeks)->item(0));

        $gambar = $xpath->query('//li[@data-lapisan-item][@data-lapisan-tipe="gambar"]')->item(0);
        $this->assertNotNull($gambar);
        $this->assertSame('logo.png', trim($xpath->query('.//*[@data-lapisan-nama]', $gambar)->item(0)->textContent));
        $ubahGambar = $xpath->query('.//button[@data-lapisan-ubah-nama]', $gambar)->item(0);
        $this->assertNotNull($ubahGambar);
        $this->assertSame('Ubah nama logo.png', $ubahGambar->getAttribute('aria-label'));
    }

    public function test_skrip_editor_mendukung_ubah_nama_lapisan(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            'data-lapisan-ubah-nama',
            'data-lapisan-input-nama',
            'mulaiUbahNamaLapisan',
            'namaLapisan',
            'entri.data.nama',
            'Nama lapisan diperbarui',
            'Escape',
            "'blur'",
            '.focus()',
            '.select()',
            'nama: item.nama',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }
    }

    public function test_simpan_draft_menyimpan_nama_lapisan_dan_menolak_nama_terlalu_panjang(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $elemen = [
            'tipe' => 'teks',
            'isi' => 'Nichibag',
            'nama' => 'Judul Utama',
            'font' => 'Fraunces',
            'ukuran' => 24,
            'warna' => '#7B1C2E',
            'x' => 80,
            'y' => 80,
            'lebar' => 160,
            'tinggi' => 40,
            'rotasi' => 0,
            'z' => 1,
        ];

        $respons = $this->actingAs($user)
            ->withHeaders(['Accept' => 'application/json'])
            ->postJson(route('desain.store'), [
                'template_id' => $template->id,
                'variant_id' => $varian->id,
                'data_desain' => ['elemen' => [$elemen]],
            ])
            ->assertCreated();

        $tersimpan = Design::findOrFail($respons->json('data.id'));
        $this->assertSame('Judul Utama', $tersimpan->data_desain['elemen'][0]['nama'] ?? null);

        $this->actingAs($user)
            ->withHeaders(['Accept' => 'application/json'])
            ->postJson(route('desain.store'), [
                'template_id' => $template->id,
                'variant_id' => $varian->id,
                'data_desain' => ['elemen' => [array_merge($elemen, ['nama' => str_repeat('a', 101)])]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_desain.elemen.0.nama']);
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
