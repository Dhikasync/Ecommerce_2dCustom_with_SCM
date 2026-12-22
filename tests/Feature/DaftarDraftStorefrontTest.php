<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-CDSN-03 langkah 1/5: kerangka Daftar Draft Desain di Profil User
 * (FR-CDSN-02 #9/#10, UC-17).
 * - Tamu diarahkan ke login.
 * - Browser mendapat halaman Blade; permintaan JSON tetap kontrak lama.
 * - Tab Draft Desain aktif di navigasi profil dan menu akun drawer.
 * - Halaman membawa kerangka konten + skeleton CMP-11 tersembunyi.
 */
class DaftarDraftStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login_saat_membuka_daftar_draft(): void
    {
        $this->get('/desain')->assertRedirect(route('login'));
    }

    public function test_browser_menampilkan_halaman_daftar_draft_dengan_kerangka_profil(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $response = $this->actingAs($user)
            ->get('/desain')
            ->assertOk()
            ->assertViewIs('storefront.profil.daftar-draft')
            ->assertHeader('Cache-Control', 'no-store, private');

        $xpath = $this->xpath($response->getContent());

        $this->assertNotNull($xpath->query('//*[@data-storefront-header]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-storefront-footer]')->item(0));
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));

        $akar = $xpath->query('//*[@data-halaman-draft]')->item(0);
        $this->assertNotNull($akar);

        // CMP-11: skeleton tersembunyi untuk state memuat.
        $skeleton = $xpath->query('.//*[@data-draft-skeleton]', $akar)->item(0);
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-draft]', $skeleton)->item(0));

        $this->assertNotNull($xpath->query('.//*[@data-draft-konten]', $akar)->item(0));

        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertStringContainsString('Daftar Draft Desain', $xpath->query('//h1')->item(0)->textContent);

        // CMP-13: tab Draft Desain aktif di navigasi profil.
        $nav = $xpath->query('//*[@data-nav-profil]')->item(0);
        $this->assertNotNull($nav);
        $this->assertSame(5, $xpath->query('.//a[@data-tab-profil]', $nav)->length);

        $tabAktif = $xpath->query('.//a[@data-tab-profil="draft"]', $nav)->item(0);
        $this->assertNotNull($tabAktif);
        $this->assertSame('page', $tabAktif->getAttribute('aria-current'));
        $this->assertSame(route('desain.index'), $tabAktif->getAttribute('href'));
        $this->assertStringContainsString('Draft Desain', $tabAktif->textContent);

        foreach (['profil', 'alamat', 'pesanan', 'pembayaran'] as $kunci) {
            $tab = $xpath->query('.//a[@data-tab-profil="'.$kunci.'"]', $nav)->item(0);
            $this->assertNotNull($tab);
            $this->assertFalse($tab->hasAttribute('aria-current'));
        }
    }

    public function test_header_menampilkan_tautan_draft_desain_di_menu_akun(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)
            ->get('/')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $drawer = $xpath->query('//*[@id="drawer-storefront"]')->item(0);
        $this->assertNotNull($drawer);

        $tautan = $xpath->query('.//a[@href="'.route('desain.index').'"]', $drawer)->item(0);
        $this->assertNotNull($tautan);
        $this->assertStringContainsString('Draft Desain', $tautan->textContent);
    }

    public function test_permintaan_json_daftar_draft_tetap_mendapat_kontrak_json(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($user, $template, $varian);

        $this->actingAs($user)
            ->getJson('/desain')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $desain->id)
            ->assertJsonPath('data.0.status', 'draft')
            ->assertJsonPath('data.0.template.nama', 'Template Tas');
    }

    public function test_daftar_draft_menampilkan_kartu_terbaru_dulu_dengan_status_thumbnail_dan_placeholder(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);

        $produkTas = $this->produkCustom(['nama' => 'Tas Rotan Custom']);
        $templateTas = $this->template($produkTas);
        $varianTas = $this->varian($produkTas);

        $produkTopi = $this->produkCustom(['nama' => 'Topi Anyam Custom']);
        $templateTopi = $this->template($produkTopi, ['nama' => 'Template Topi']);
        $varianTopi = $this->varian($produkTopi, [
            'sku' => 'TOP-L-NAT',
            'ukuran' => 'L',
            'warna' => 'Natural',
            'ketebalan' => '10 oz',
        ]);

        $this->travelTo(Carbon::parse('2026-12-20 09:00:00'));
        $lama = $this->desain($user, $templateTas, $varianTas, [
            'preview_gambar' => 'desain/preview/1/lama.png',
            'status' => 'draft',
        ]);

        $this->travelTo(Carbon::parse('2026-12-21 14:30:00'));
        $baru = $this->desain($user, $templateTopi, $varianTopi, [
            'preview_gambar' => null,
            'status' => 'perlu_revisi',
        ]);

        // Draft yang sudah masuk keranjang tetap tampil tanpa penanda tambahan.
        $keranjang = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $keranjang->id,
            'variant_id' => $varianTas->id,
            'design_id' => $lama->id,
            'quantity' => 10,
            'harga_satuan' => 175000,
        ]);

        // Desain milik user lain dan status non-draft tidak tampil.
        $lain = User::factory()->create(['role' => 'user']);
        $this->desain($lain, $templateTas, $varianTas, [
            'preview_gambar' => 'desain/preview/99/lain.png',
            'status' => 'draft',
        ]);
        $this->desain($user, $templateTas, $varianTas, [
            'preview_gambar' => 'desain/preview/1/disetujui.png',
            'status' => 'disetujui',
        ]);

        $this->travelBack();

        $response = $this->actingAs($user)
            ->get('/desain')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $items = $xpath->query('//*[@data-draft-item]');
        $this->assertSame(2, $items->length);

        $pertama = $items->item(0);
        $this->assertSame((string) $baru->id, $pertama->getAttribute('data-id'));
        $this->assertSame('perlu_revisi', $pertama->getAttribute('data-status'));
        $this->assertStringContainsString('Topi Anyam Custom', $pertama->textContent);
        $this->assertStringContainsString('L / Natural / 10 oz', $pertama->textContent);
        $this->assertStringContainsString('21 Desember 2026, 14:30 WIB', $pertama->textContent);

        $chipBaru = $xpath->query(
            './/*[@data-status-chip][@data-domain="desain"][@data-status="perlu_revisi"]',
            $pertama
        )->item(0);
        $this->assertNotNull($chipBaru);
        $this->assertStringContainsString('Perlu Revisi', $chipBaru->textContent);

        $placeholder = $xpath->query('.//*[@data-draft-placeholder]', $pertama)->item(0);
        $this->assertNotNull($placeholder);
        $this->assertSame('img', $placeholder->getAttribute('role'));
        $this->assertStringContainsString('Gambar draft tidak tersedia', $placeholder->getAttribute('aria-label'));
        $this->assertStringContainsString('bg-border', $placeholder->getAttribute('class'));
        $this->assertSame(0, $xpath->query('.//img[@data-draft-thumbnail]', $pertama)->length);

        $kedua = $items->item(1);
        $this->assertSame((string) $lama->id, $kedua->getAttribute('data-id'));
        $this->assertSame('draft', $kedua->getAttribute('data-status'));
        $this->assertStringContainsString('Tas Rotan Custom', $kedua->textContent);
        $this->assertStringContainsString('M / Hitam / 12 oz', $kedua->textContent);
        $this->assertStringContainsString('20 Desember 2026, 09:00 WIB', $kedua->textContent);

        $chipLama = $xpath->query(
            './/*[@data-status-chip][@data-domain="desain"][@data-status="draft"]',
            $kedua
        )->item(0);
        $this->assertNotNull($chipLama);
        $this->assertStringContainsString('Draft', $chipLama->textContent);

        $thumbnail = $xpath->query('.//img[@data-draft-thumbnail]', $kedua)->item(0);
        $this->assertNotNull($thumbnail);
        $this->assertStringContainsString('desain/preview/1/lama.png', $thumbnail->getAttribute('src'));
        $this->assertStringContainsString('Tas Rotan Custom', $thumbnail->getAttribute('alt'));

        $html = $response->getContent();
        $this->assertStringNotContainsString('Di Keranjang', $html);
        $this->assertStringNotContainsString('disetujui.png', $html);
        $this->assertStringNotContainsString('lain.png', $html);
    }

    public function test_daftar_draft_kosong_menampilkan_empty_state_dan_aksi_buat_desain_kustom(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $this->desain(User::factory()->create(['role' => 'user']), $template, $varian);

        $response = $this->actingAs($user)
            ->get('/desain')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame(0, $xpath->query('//*[@data-draft-item]')->length);

        $kosong = $xpath->query('//*[@data-draft-kosong]')->item(0);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada draft desain', $kosong->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-empty-state-illustration]', $kosong)->item(0));

        $aksi = $xpath->query('.//a[@data-buat-desain-kustom]', $kosong)->item(0);
        $this->assertNotNull($aksi);
        $this->assertSame(route('home', ['jenis' => 'custom']), $aksi->getAttribute('href'));
        $this->assertStringContainsString('Buat Desain Kustom', $aksi->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="pencil"]', $aksi)->item(0));
    }

    public function test_kartu_draft_menampilkan_aksi_lanjutkan_desain_ke_editor_draft_terpilih(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($user, $template, $varian);

        $response = $this->actingAs($user)
            ->get('/desain')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $kartu = $xpath->query('//*[@data-draft-item]')->item(0);
        $this->assertNotNull($kartu);

        $aksi = $xpath->query('.//a[@data-lanjutkan-desain]', $kartu)->item(0);
        $this->assertNotNull($aksi);
        $this->assertStringContainsString('Lanjutkan Desain', $aksi->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="pencil"]', $aksi)->item(0));
        $this->assertStringContainsString('bg-maroon', $aksi->getAttribute('class'));
        $this->assertStringContainsString('min-h-[44px]', $aksi->getAttribute('class'));

        $href = $aksi->getAttribute('href');
        $this->assertStringStartsWith(route('desain.editor', ['product' => $produk->id]), $href);
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
        $this->assertSame((string) $template->id, (string) ($query['template_id'] ?? ''));
        $this->assertSame((string) $varian->id, (string) ($query['variant_id'] ?? ''));
        $this->assertSame((string) $desain->id, (string) ($query['draft_id'] ?? ''));
    }

    public function test_editor_dengan_draft_id_memuat_draft_terpilih_bukan_draft_terbaru(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $this->template($produk, ['nama' => 'Template Pertama', 'file' => 'template/pertama.png']);
        $templateKedua = $this->template($produk, ['nama' => 'Template Kedua', 'file' => 'template/kedua.png']);
        $varian = $this->varian($produk);

        $this->travelTo(Carbon::parse('2026-12-20 09:00:00'));
        $dipilih = $this->desain($user, $templateKedua, $varian, [
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Draft Dipilih',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
            ]]],
        ]);

        $this->travelTo(Carbon::parse('2026-12-21 09:00:00'));
        $this->desain($user, $templateKedua, $varian, [
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Draft Terbaru',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
            ]]],
        ]);

        $this->travelBack();

        $response = $this->actingAs($user)
            ->get('/desain/editor/'.$produk->id.'?draft_id='.$dipilih->id)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $skrip = $xpath->query('//script[@data-editor-data]')->item(0);
        $this->assertNotNull($skrip);
        $data = json_decode($skrip->textContent, true);
        $this->assertIsArray($data);
        $this->assertSame($templateKedua->id, $data['template']['id']);
        $this->assertSame($dipilih->id, $data['draft']['id']);
        $this->assertSame('Draft Dipilih', $data['draft']['data_desain']['elemen'][0]['isi']);
        $this->assertSame(
            (string) $dipilih->id,
            $xpath->query('//*[@data-editor-desain]')->item(0)->getAttribute('data-draft-id')
        );
    }

    public function test_editor_tidak_memuat_draft_id_milik_user_lain(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $lain = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $milikSendiri = $this->desain($user, $template, $varian, [
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Milik Sendiri',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
            ]]],
        ]);
        $milikLain = $this->desain($lain, $template, $varian, [
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Rahasia Lain',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
            ]]],
        ]);

        $response = $this->actingAs($user)
            ->get('/desain/editor/'.$produk->id.'?draft_id='.$milikLain->id)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $data = json_decode($xpath->query('//script[@data-editor-data]')->item(0)->textContent, true);
        $this->assertIsArray($data);
        $this->assertSame($milikSendiri->id, $data['draft']['id']);
        $this->assertSame('Milik Sendiri', $data['draft']['data_desain']['elemen'][0]['isi']);
        $this->assertStringNotContainsString('Rahasia Lain', $response->getContent());
    }

    public function test_kartu_draft_menampilkan_aksi_hapus_draft_dan_modal_konfirmasi_cmp09(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom(['nama' => 'Tas Rotan Custom']);
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($user, $template, $varian);

        $response = $this->actingAs($user)
            ->get('/desain')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $akar = $xpath->query('//*[@data-halaman-draft]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));

        $kartu = $xpath->query('//*[@data-draft-item]')->item(0);
        $this->assertNotNull($kartu);

        $hapus = $xpath->query('.//button[@data-hapus-draft]', $kartu)->item(0);
        $this->assertNotNull($hapus);
        $this->assertSame(route('desain.destroy', $desain->id), $hapus->getAttribute('data-url'));
        $this->assertSame('Tas Rotan Custom', $hapus->getAttribute('data-nama'));
        $this->assertSame('ghost', $hapus->getAttribute('data-varian'));
        $this->assertStringContainsString('Hapus Draft', $hapus->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="trash-2"]', $hapus)->item(0));

        $kelas = $hapus->getAttribute('class');
        foreach (['bg-transparent', 'text-maroon', 'hover:bg-blush-light', 'min-h-[44px]'] as $potongan) {
            $this->assertStringContainsString($potongan, $kelas);
        }
        $this->assertStringNotContainsString('border', $kelas);

        $dialog = $xpath->query('//dialog[@data-dialog-hapus-draft]')->item(0);
        $this->assertNotNull($dialog);
        $this->assertFalse($dialog->hasAttribute('open'));
        $this->assertSame('judul-hapus-draft', $dialog->getAttribute('aria-labelledby'));
        $this->assertStringContainsString('tidak dapat dikembalikan', $dialog->textContent);

        $judul = $xpath->query('.//*[@id="judul-hapus-draft"]', $dialog)->item(0);
        $this->assertNotNull($judul);
        $this->assertStringContainsString('Hapus Draft?', $judul->textContent);

        $form = $xpath->query('.//form[@data-form-hapus-draft]', $dialog)->item(0);
        $this->assertNotNull($form);
        $this->assertTrue($form->hasAttribute('novalidate'));

        $this->assertNotNull($xpath->query('.//*[@data-tutup-hapus-draft]', $form)->item(0));
        $this->assertNotNull($xpath->query('.//*[@data-nama-hapus-draft]', $form)->item(0));

        $galat = $xpath->query('.//*[@data-error-hapus-draft]', $form)->item(0);
        $this->assertNotNull($galat);
        $this->assertSame('alert', $galat->getAttribute('role'));
        $this->assertTrue($galat->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-teks-error-hapus-draft]', $galat)->item(0));

        $batal = $xpath->query('.//button[@type="button"][@data-batal-hapus-draft]', $form)->item(0);
        $this->assertNotNull($batal);
        $this->assertStringContainsString('Batal', $batal->textContent);

        $konfirmasi = $xpath->query('.//button[@type="submit"][@data-konfirmasi-hapus-draft]', $form)->item(0);
        $this->assertNotNull($konfirmasi);
        $this->assertSame('destructive', $konfirmasi->getAttribute('data-varian'));
        $this->assertStringContainsString('min-h-[44px]', $konfirmasi->getAttribute('class'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="trash-2"]', $konfirmasi)->item(0));
        $this->assertNotNull($xpath->query('.//*[@data-label-hapus-draft]', $konfirmasi)->item(0));
        $this->assertStringContainsString('Ya, Hapus', $konfirmasi->textContent);

        $this->assertNotNull($xpath->query('//*[@data-toast]')->item(0));
    }

    public function test_skrip_daftar_draft_terdaftar_dan_memuat_kontrak_hapus_draft(): void
    {
        $this->assertFileExists(resource_path('js/daftar-draft.js'));

        $js = file_get_contents(resource_path('js/daftar-draft.js'));

        foreach ([
            'data-halaman-draft',
            'data-url-login',
            'data-hapus-draft',
            'data-dialog-hapus-draft',
            'data-form-hapus-draft',
            'data-tutup-hapus-draft',
            'data-batal-hapus-draft',
            'data-konfirmasi-hapus-draft',
            'data-nama-hapus-draft',
            'data-error-hapus-draft',
            'data-teks-error-hapus-draft',
            'data-label-hapus-draft',
            'showModal',
            'window.axios.delete',
            'Draft desain berhasil dihapus',
            'Menghapus...',
            'Ya, Hapus',
            'window.location.reload',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
            'pasangIkon',
            'kurangiGerakan',
            'animate(',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di daftar-draft.js.");
        }

        $this->assertStringContainsString(
            "import './daftar-draft'",
            file_get_contents(resource_path('js/app.js'))
        );
    }

    public function test_halaman_draft_membawa_url_daftar_untuk_segarkan_konten(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $this->desain($user, $template, $varian);

        $response = $this->actingAs($user)
            ->get('/desain')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $akar = $xpath->query('//*[@data-halaman-draft]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame(route('desain.index'), $akar->getAttribute('data-url-daftar'));
    }

    public function test_skrip_daftar_draft_menyegarkan_konten_dengan_skeleton_dan_placeholder_gambar_hilang(): void
    {
        $js = file_get_contents(resource_path('js/daftar-draft.js'));

        foreach ([
            'data-url-daftar',
            'data-draft-skeleton',
            'data-draft-konten',
            'data-draft-thumbnail',
            'data-draft-placeholder',
            'Gambar draft tidak tersedia',
            'DOMParser',
            'Accept: \'text/html\'',
            'fetch(',
            'aria-busy',
            'removeAttribute(\'hidden\')',
            'setAttribute(\'hidden\'',
            'replaceChildren(',
            'pasangIkon(',
            'animate(',
            'kurangiGerakan',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di daftar-draft.js.");
        }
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
