<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-KTLG-02 step 4: aksi CTA utama.
 * - Produk jadi milik User: tombol mengirim POST /keranjang/item lalu toast
 *   CMP-08 `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang`.
 * - Guest: diarahkan ke Login dengan return URL yang membawa produk, varian,
 *   dan jumlah; setelah login kembali ke detail dengan pilihan terjaga.
 * - Produk custom: CTA mengarah ke editor dengan produk, varian, jumlah, dan
 *   template; Guest lewat Login dulu.
 */
class KatalogDetailAksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cta_produk_jadi_punya_hook_keranjang_login_dan_toast(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1']);

        $xpath = $this->xpath($this->get("/katalog/{$produk->id}")->assertOk()->getContent());
        $akar = $xpath->query('//*[@data-detail-produk]')->item(0);

        $this->assertNotNull($akar);
        $this->assertSame(route('keranjang.item.store'), $akar->getAttribute('data-url-keranjang'));
        $this->assertSame(route('keranjang.index'), $akar->getAttribute('data-url-keranjang-index'));
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));
        $this->assertSame(route('katalog.show', $produk->id), $akar->getAttribute('data-url-produk'));
        $this->assertSame('0', $akar->getAttribute('data-sudah-login'));

        $toast = $xpath->query('//*[@data-toast]')->item(0);
        $this->assertNotNull($toast);
        $this->assertTrue($toast->hasAttribute('hidden'));
        $this->assertSame('status', $toast->getAttribute('role'));

        $pesan = $xpath->query('.//*[@data-toast-message]', $toast)->item(0);
        $this->assertNotNull($pesan);

        $tautan = $xpath->query('.//*[@data-toast-action]', $toast)->item(0);
        $this->assertNotNull($tautan);
        $this->assertTrue($tautan->hasAttribute('hidden'));

        $tutup = $xpath->query('.//button[@data-toast-close]', $toast)->item(0);
        $this->assertNotNull($tutup);
        $this->assertSame('Tutup notifikasi', $tutup->getAttribute('aria-label'));
    }

    public function test_pengguna_login_mendapat_tanda_sudah_login(): void
    {
        $user = User::factory()->create();
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1']);

        $xpath = $this->xpath(
            $this->actingAs($user)->get("/katalog/{$produk->id}")->assertOk()->getContent()
        );

        $akar = $xpath->query('//*[@data-detail-produk]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('1', $akar->getAttribute('data-sudah-login'));
    }

    public function test_query_varian_dan_jumlah_memulihkan_pilihan_setelah_login(): void
    {
        $produk = $this->produk();
        $this->varian($produk, [
            'sku' => 'TOTE-A',
            'ukuran' => 'A',
            'harga' => 25000,
            'moq' => 3,
            'stok_fisik' => 10,
        ]);
        $varianB = $produk->variants()->create([
            'sku' => 'TOTE-B',
            'ukuran' => 'B',
            'harga' => 18000,
            'berat' => 250,
            'moq' => 2,
            'stok_fisik' => 6,
        ]);

        $xpath = $this->xpath(
            $this->get("/katalog/{$produk->id}?varian={$varianB->id}&jumlah=4")->assertOk()->getContent()
        );

        $radio = $xpath->query('//input[@data-varian-produk]');
        $this->assertFalse($radio->item(0)->hasAttribute('checked'));
        $this->assertTrue($radio->item(1)->hasAttribute('checked'));

        $input = $xpath->query('//input[@data-jumlah-produk]')->item(0);
        $this->assertSame('4', $input->getAttribute('value'));
        $this->assertSame('2', $input->getAttribute('min'));
        $this->assertSame('6', $input->getAttribute('max'));

        $harga = $xpath->query('//*[@data-harga-produk]')->item(0);
        $this->assertStringContainsString('Rp 18.000', $harga->textContent);
        $this->assertStringNotContainsString('Mulai', $harga->textContent);

        $moq = $xpath->query('//*[@data-moq-produk]')->item(0);
        $this->assertStringContainsString('MOQ 2 pcs', $moq->textContent);

        $stok = $xpath->query('//span[@data-stok-tersedia]')->item(0);
        $this->assertSame('6', $stok->textContent);

        $cta = $xpath->query('//button[@data-cta-produk]')->item(0);
        $this->assertFalse($cta->hasAttribute('disabled'));
        $this->assertStringContainsString('bg-maroon', $cta->getAttribute('class'));
        $this->assertStringContainsString('Tambah ke Keranjang', $cta->textContent);
    }

    public function test_query_jumlah_di_luar_batas_disesuaikan_dengan_moq_dan_stok_varian(): void
    {
        $produk = $this->produk();
        $varian = $produk->variants()->create([
            'sku' => 'TOTE-1',
            'harga' => 18000,
            'berat' => 250,
            'moq' => 3,
            'stok_fisik' => 7,
        ]);

        $xpath = $this->xpath(
            $this->get("/katalog/{$produk->id}?varian={$varian->id}&jumlah=1")->assertOk()->getContent()
        );
        $this->assertSame('3', $xpath->query('//input[@data-jumlah-produk]')->item(0)->getAttribute('value'));

        $xpath = $this->xpath(
            $this->get("/katalog/{$produk->id}?varian={$varian->id}&jumlah=99")->assertOk()->getContent()
        );
        $this->assertSame('7', $xpath->query('//input[@data-jumlah-produk]')->item(0)->getAttribute('value'));
    }

    public function test_query_varian_tidak_valid_diabaikan_dan_cta_tetap_nonaktif(): void
    {
        $produk = $this->produk();
        $this->varian($produk, ['sku' => 'TOTE-1', 'stok_fisik' => 5]);

        $xpath = $this->xpath(
            $this->get("/katalog/{$produk->id}?varian=999999&jumlah=2")->assertOk()->getContent()
        );

        $radio = $xpath->query('//input[@data-varian-produk]')->item(0);
        $this->assertFalse($radio->hasAttribute('checked'));

        $cta = $xpath->query('//button[@data-cta-produk]')->item(0);
        $this->assertTrue($cta->hasAttribute('disabled'));
    }

    public function test_produk_custom_memuat_url_editor_dan_template(): void
    {
        $produk = $this->produk(['tipe' => 'custom', 'sla_hari' => 5]);
        $this->varian($produk, ['sku' => 'CUSTOM-1', 'moq' => 2, 'stok_fisik' => 8]);
        $template = Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template Tote',
            'file' => 'template/tote.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'is_aktif' => true,
        ]);

        $html = $this->get("/katalog/{$produk->id}")->assertOk()->getContent();
        $xpath = $this->xpath($html);
        $akar = $xpath->query('//*[@data-detail-produk]')->item(0);

        $this->assertNotNull($akar);
        $this->assertSame(route('desain.editor', $produk->id), $akar->getAttribute('data-url-editor'));
        $this->assertSame((string) $template->id, $akar->getAttribute('data-template-id'));

        $cta = $xpath->query('//button[@data-cta-produk]')->item(0);
        $this->assertSame('Kustomisasi Desain', $cta->getAttribute('data-label-aktif'));
    }

    public function test_login_menyimpan_parameter_redirect_untuk_kembali_ke_detail(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
        ]);
        $produk = $this->produk();
        $varian = $produk->variants()->create([
            'sku' => 'TOTE-1',
            'harga' => 50000,
            'berat' => 250,
            'moq' => 2,
            'stok_fisik' => 5,
        ]);
        $tujuan = url("/katalog/{$produk->id}?varian={$varian->id}&jumlah=3");

        $this->get('/login?redirect='.urlencode($tujuan))->assertOk();

        $this->postJson('/login', [
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJson(['redirect' => $tujuan]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_mengabaikan_parameter_redirect_ke_host_asing(): void
    {
        User::factory()->create([
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
        ]);

        $this->get('/login?redirect='.urlencode('https://situs-palsu.example/masuk'))->assertOk();

        $this->postJson('/login', [
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);
    }

    public function test_skrip_detail_menangani_tambah_keranjang_dan_redirect_login(): void
    {
        $js = file_get_contents(resource_path('js/detail-produk.js'));

        $this->assertStringContainsString("from './toast'", $js);
        $this->assertStringContainsString('urlKeranjang', $js);
        $this->assertStringContainsString('urlKeranjangIndex', $js);
        $this->assertStringContainsString('urlLogin', $js);
        $this->assertStringContainsString('urlEditor', $js);
        $this->assertStringContainsString('urlProduk', $js);
        $this->assertStringContainsString('templateId', $js);
        $this->assertStringContainsString('sudahLogin', $js);
        $this->assertStringContainsString('window.axios.post', $js);
        $this->assertStringContainsString('variant_id', $js);
        $this->assertStringContainsString('quantity', $js);
        $this->assertStringContainsString('Ditambahkan ke Keranjang', $js);
        $this->assertStringContainsString('Lihat Keranjang', $js);
        $this->assertStringContainsString('redirect=', $js);
        $this->assertStringContainsString('varian', $js);
        $this->assertStringContainsString('jumlah', $js);
        $this->assertStringContainsString('template_id', $js);
        $this->assertStringContainsString('window.location.assign', $js);
        $this->assertStringContainsString('tampilkanToast', $js);
        $this->assertStringNotContainsString('window.location.reload', $js);
    }

    public function test_modul_toast_cmp08_tersedia_dan_otomatis_hilang(): void
    {
        $berkas = resource_path('js/toast.js');
        $this->assertFileExists($berkas);

        $js = file_get_contents($berkas);

        $this->assertStringContainsString('[data-toast]', $js);
        $this->assertStringContainsString('[data-toast-close]', $js);
        $this->assertStringContainsString('[data-toast-action]', $js);
        $this->assertStringContainsString('[data-toast-message]', $js);
        $this->assertStringContainsString('4000', $js);
        $this->assertStringContainsString('duration: 0.2', $js);
        $this->assertStringContainsString('kurangiGerakan', $js);
        $this->assertStringContainsString('export function tampilkanToast', $js);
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

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function varian(Product $produk, array $ganti = []): void
    {
        $produk->variants()->create(array_merge([
            'sku' => 'TOTE-1',
            'harga' => 50000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 5,
        ], $ganti));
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
