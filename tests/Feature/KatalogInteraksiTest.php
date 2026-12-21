<?php

namespace Tests\Feature;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Interaksi S-KTLG-01: filter/pencarian tanpa reload penuh, skeleton CMP-11,
 * dan bottom sheet filter mobile. Server menyediakan partial HTML supaya
 * kartu produk tetap satu sumber markup dengan render awal.
 */
class KatalogInteraksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_punya_hook_filter_tanpa_reload_dan_skeleton(): void
    {
        $this->produk(['nama' => 'Tote Bag Kanvas']);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-filter-form', false)
            ->assertSee('data-katalog-hasil', false)
            ->assertSee('data-katalog-skeleton', false)
            ->assertSee('data-jumlah-produk', false)
            ->assertSee('skeleton-shimmer', false);
    }

    public function test_partial_hasil_dikembalikan_untuk_fetch_tanpa_layout_penuh(): void
    {
        $this->produk(['nama' => 'Tote Bag Kanvas']);

        $this->get('/', ['X-Katalog-Partial' => '1'])
            ->assertOk()
            ->assertViewIs('storefront.katalog._hasil')
            ->assertSee('Tote Bag Kanvas')
            ->assertSee('data-katalog-meta', false)
            ->assertDontSee('<!DOCTYPE', false)
            ->assertDontSee('data-storefront-footer', false);
    }

    public function test_partial_hasil_kosong_membawa_pesan_dan_reset_filter(): void
    {
        $this->produk(['nama' => 'Tote Bag Kanvas']);

        $this->get('/?q=tidak-ada', ['X-Katalog-Partial' => '1'])
            ->assertOk()
            ->assertViewIs('storefront.katalog._hasil')
            ->assertSee('Produk tidak ditemukan')
            ->assertSee('data-reset-filter', false);
    }

    public function test_partial_hasil_membawa_paginasi_dan_meta(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->produk(['nama' => sprintf('Produk %02d', $i)]);
        }

        $this->get('/', ['X-Katalog-Partial' => '1'])
            ->assertOk()
            ->assertSee('data-katalog-meta', false)
            ->assertSee('data-total="13"', false)
            ->assertSee('data-dari="1"', false)
            ->assertSee('data-sampai="12"', false)
            ->assertSee('data-pagination', false)
            ->assertSee('Selanjutnya');
    }

    public function test_skeleton_card_menempati_grid_yang_sama(): void
    {
        $this->produk(['nama' => 'Tote Bag Kanvas']);

        $respons = $this->get('/')->assertOk();
        $html = $respons->getContent();

        $this->assertSame(6, substr_count($html, 'data-skeleton-card'));
    }

    public function test_mobile_punya_tombol_filter_dan_bottom_sheet(): void
    {
        $this->produk(['nama' => 'Tote Bag Kanvas']);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-filter-sheet-toggle', false)
            ->assertSee('aria-controls="filter-produk"', false)
            ->assertSee('id="filter-produk"', false)
            ->assertSee('data-filter-sheet-close', false)
            ->assertSee('data-filter-sheet-overlay', false)
            ->assertSee('data-reset-filter', false);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function produk(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 50000,
            'is_aktif' => true,
        ], $ganti));
    }
}
