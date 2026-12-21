<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kelengkapan aksesibilitas dan polish S-KTLG-01:
 * skip link, ilustrasi CMP-10, label & ukuran field search CMP-02,
 * aria-live jumlah hasil, fokus bottom sheet, dan header mobile CMP-19.
 */
class KatalogAksesibilitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_punya_skip_link_ke_konten_utama(): void
    {
        $this->produk();

        $this->get('/')
            ->assertOk()
            ->assertSee('Lewati ke konten utama')
            ->assertSee('href="#konten-utama"', false)
            ->assertSee('id="konten-utama"', false);
    }

    public function test_empty_state_katalog_kosong_punya_ilustrasi_dan_pesan_pendukung(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-empty-state-illustration', $html);
        $this->assertStringContainsString('Belum ada produk tersedia', $html);
        $this->assertStringContainsString('Produk yang tersedia akan tampil di sini.', $html);
    }

    public function test_empty_state_tanpa_hasil_punya_ilustrasi_dan_aksi_reset(): void
    {
        $this->produk();

        $html = $this->get('/?q=tidak-ada')->assertOk()->getContent();

        $this->assertStringContainsString('data-empty-state-illustration', $html);
        $this->assertStringContainsString('Produk tidak ditemukan', $html);
        $this->assertStringContainsString('Coba kata kunci lain atau reset filter.', $html);
        $this->assertStringContainsString('Reset Filter', $html);
    }

    public function test_pencarian_katalog_punya_label_terlihat_field_48px_dan_ikon_20px(): void
    {
        $this->produk();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<label[^>]*for="cari-produk"[^>]*>(?:(?!<\/label>).)*Cari Produk/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<label[^>]*for="cari-produk"[^>]*class="[^"]*sr-only/s',
            $html
        );

        $xpath = $this->xpath($html);
        $form = $xpath->query('//form[@data-filter-form]')->item(0);

        $this->assertNotNull($form);

        $input = $xpath->query('.//input[@data-cari-produk]', $form)->item(0);
        $ikon = $xpath->query('.//i[@data-lucide="search"]', $form)->item(0);

        $this->assertNotNull($input);
        $this->assertNotNull($ikon);
        $this->assertStringContainsString('h-12', $input->getAttribute('class'));
        $this->assertStringContainsString('text-base', $input->getAttribute('class'));
        $this->assertStringContainsString('h-5', $ikon->getAttribute('class'));
        $this->assertStringContainsString('w-5', $ikon->getAttribute('class'));
    }

    public function test_jumlah_hasil_punya_aria_live_dan_bottom_sheet_mengembalikan_fokus(): void
    {
        $this->produk();

        $xpath = $this->xpath($this->get('/')->assertOk()->getContent());
        $jumlah = $xpath->query('//*[@data-jumlah-produk]')->item(0);

        $this->assertNotNull($jumlah);
        $this->assertSame('polite', $jumlah->getAttribute('aria-live'));

        $js = file_get_contents(resource_path('js/katalog.js'));

        $this->assertStringContainsString('tombolTutupFilter?.focus()', $js);
        $this->assertStringContainsString('tombolFilter.focus()', $js);
    }

    public function test_header_mobile_menyembunyikan_tombol_akun_di_bawah_tablet(): void
    {
        $this->produk();

        $tamu = $this->xpath($this->get('/')->assertOk()->getContent());
        $masuk = $tamu->query('//header//a[@href="'.route('login').'"]')->item(0);

        $this->assertNotNull($masuk);
        $this->assertStringContainsString('hidden', $masuk->getAttribute('class'));
        $this->assertStringContainsString('md:inline-flex', $masuk->getAttribute('class'));

        $user = User::factory()->create(['role' => 'user']);

        $auth = $this->xpath($this->actingAs($user)->get('/')->assertOk()->getContent());
        $akun = $auth->query('//header//a[@href="'.route('profil.tampil').'"]')->item(0);

        $this->assertNotNull($akun);
        $this->assertStringContainsString('hidden', $akun->getAttribute('class'));
        $this->assertStringContainsString('md:inline-flex', $akun->getAttribute('class'));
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

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument;
        $sebelum = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return new \DOMXPath($dom);
    }
}
