<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Permintaan pengguna: tombol `Terapkan` di toolbar katalog dihapus.
 * Filter tetap diterapkan otomatis lewat change/input/debounce dan Enter.
 */
class KatalogToolbarTanpaTerapkanTest extends TestCase
{
    use RefreshDatabase;

    public function test_toolbar_katalog_tidak_menampilkan_tombol_terapkan(): void
    {
        $this->produk();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('Terapkan', $html);
        $this->assertStringNotContainsString('type="submit"', $html);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-cari-produk', false)
            ->assertSee('data-urut-produk', false)
            ->assertSee('data-filter-form', false);
    }

    public function test_filter_katalog_tetap_otomatis_dan_enter_menerapkan_pencarian(): void
    {
        $js = file_get_contents(resource_path('js/katalog.js'));

        foreach ([
            "form.addEventListener('change'",
            "form.addEventListener('input'",
            "form.addEventListener('submit'",
            "event.key === 'Enter'",
            'muat(parameterForm())',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di katalog.js.");
        }
    }

    private function produk(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ]);
    }
}
