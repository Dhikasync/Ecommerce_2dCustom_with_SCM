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
 * FR-CDSN-03 + FR-CDSN-04 #3: berkas yang menempel pada satu baris desain
 * (preview hasil render dan gambar elemen di folder desain) tidak boleh
 * tertinggal di disk saat baris desainnya dihapus — misalnya lewat cascade
 * penghapusan User. Baris hilang tetapi berkas tetap = sampah tanpa pemilik.
 */
class BerkasDesainTerhapusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeaders(['Accept' => 'application/json']);
        Storage::fake('public');
    }

    private function desain(): Design
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
        ]);

        $template = Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Tas',
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'is_aktif' => true,
        ]);

        $varian = Variant::create([
            'product_id' => $produk->id,
            'sku' => 'TAS-1',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ]);

        return Design::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'status' => 'draft',
            'versi' => 1,
        ]);
    }

    public function test_menghapus_desain_menghapus_preview_dan_gambar_elemen(): void
    {
        $desain = $this->desain();

        $preview = 'desain/preview/'.$desain->id.'/hasil.png';
        $elemen = 'desain/gambar/'.$desain->id.'/foto.png';
        Storage::disk('public')->put($preview, 'isi');
        Storage::disk('public')->put($elemen, 'isi');
        $desain->update(['preview_gambar' => $preview]);

        $desain->delete();

        $this->assertDatabaseMissing('designs', ['id' => $desain->id]);
        Storage::disk('public')->assertMissing($preview);
        Storage::disk('public')->assertMissing($elemen);
    }

    public function test_desain_tanpa_berkas_tetap_bisa_dihapus(): void
    {
        // Desain boleh belum pernah punya preview (draft baru) atau dibuat
        // sebelum folder desain ada; penghapusan tidak boleh gagal karenanya.
        $desain = $this->desain();

        $desain->delete();

        $this->assertDatabaseMissing('designs', ['id' => $desain->id]);
    }
}
