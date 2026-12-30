<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Auth\User;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use App\Support\LabelStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-ADM-S-02 (1/5): layout + sidebar Admin SCM dan halaman daftar Stok Gudang.
 * FR-SCM-01 #1 (UC-44): Admin SCM melihat seluruh varian (SKU) dengan Stok
 * Fisik, Stok Direservasi, Stok Tersedia (Fisik - Reservasi), Stok Minimum,
 * dan status aman/menipis/habis (chip CMP-07). Kontrak JSON lama tetap utuh
 * lewat content negotiation.
 */
class AdminStokPageTest extends TestCase
{
    use RefreshDatabase;

    private function adminScm(): User
    {
        return User::factory()->create(['role' => 'admin_scm', 'name' => 'Admin SCM']);
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Ecommerce']);
    }

    private function produk(string $nama = 'Tote Bag', string $tipe = 'jadi'): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $nama,
            'deskripsi' => 'Tas kanvas',
            'tipe' => $tipe,
            'harga_dasar' => 20000,
            'is_aktif' => true,
            'sla_hari' => $tipe === 'custom' ? 7 : null,
        ]);
    }

    private function varian(
        Product $produk,
        string $sku,
        int $fisik,
        int $direservasi = 0,
        int $minimum = 0,
    ): Variant {
        return $produk->variants()->create([
            'sku' => $sku,
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => $direservasi,
            'stok_minimum' => $minimum,
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }

    private function satu(\DOMXPath $xpath, string $query, ?\DOMNode $konteks = null): ?\DOMElement
    {
        $hasil = $xpath->query($query, $konteks);

        if ($hasil === false) {
            return null;
        }

        $node = $hasil->item(0);

        return $node instanceof \DOMElement ? $node : null;
    }

    private function teks(\DOMNode $node): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }

    // ------------------------------------------------------------------
    // Layout & sidebar Admin SCM
    // ------------------------------------------------------------------

    public function test_halaman_stok_gudang_merender_layout_dan_sidebar_admin_scm(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk()
            ->assertViewIs('scm.stok.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-halaman-stok', false)
            ->assertSee('Admin SCM')
            ->assertSee('Navigasi Admin SCM', false)
            ->assertDontSee('Navigasi Admin Ecommerce', false)
            ->assertDontSee('Produk &amp; Kategori', false)
            ->assertDontSee('Validasi Desain')
            ->assertDontSee('Kurir &amp; Ongkir', false);

        $xpath = $this->xpath($response->getContent());

        $sidebar = $this->satu($xpath, '//*[@data-admin-sidebar]');
        $this->assertNotNull($sidebar);

        $nav = $this->satu($xpath, './/nav[@aria-label="Navigasi Admin SCM"]', $sidebar);
        $this->assertNotNull($nav);

        $aktif = $this->satu($xpath, './/a[@aria-current="page"]', $sidebar);
        $this->assertNotNull($aktif);
        $this->assertSame('Stok Gudang & Kartu Stok', $aktif->getAttribute('aria-label'));
        $this->assertSame(route('admin.stok.index'), $aktif->getAttribute('href'));
        $this->assertStringContainsString('min-h-[44px]', $aktif->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="boxes"]', $aktif));

        // Lima item navigasi Admin SCM (CMP-21) masing-masing dengan ikon Lucide.
        foreach ([
            'Dashboard SCM' => 'layout-dashboard',
            'Stok Gudang & Kartu Stok' => 'boxes',
            'Purchase Order (PO)' => 'file-text',
            'Data Distributor' => 'users',
            'Laporan Keuangan' => 'chart-line',
        ] as $label => $ikon) {
            $this->assertNotNull(
                $this->satu($xpath, ".//i[@data-lucide=\"{$ikon}\"]", $nav),
                "Ikon {$ikon} untuk menu {$label} tidak ada."
            );
            $this->assertStringContainsString($label, $this->teks($sidebar));
        }

        // Purchase Order, Data Distributor, dan Laporan Keuangan sudah punya layar Blade.
        $po = $this->satu($xpath, './/a[@aria-label="Purchase Order (PO)"]', $sidebar);
        $this->assertNotNull($po);
        $this->assertSame(route('admin.purchase-order.index'), $po->getAttribute('href'));
        $this->assertFalse($po->hasAttribute('aria-current'));

        $distributor = $this->satu($xpath, './/a[@aria-label="Data Distributor"]', $sidebar);
        $this->assertNotNull($distributor);
        $this->assertSame(route('admin.distributor.index'), $distributor->getAttribute('href'));
        $this->assertFalse($distributor->hasAttribute('aria-current'));

        $laporan = $this->satu($xpath, './/a[@aria-label="Laporan Keuangan"]', $sidebar);
        $this->assertNotNull($laporan);
        $this->assertSame(route('admin.laporan-keuangan.index'), $laporan->getAttribute('href'));
        $this->assertFalse($laporan->hasAttribute('aria-current'));

        $dashboard = $this->satu($xpath, './/a[@aria-label="Dashboard SCM"]', $sidebar);
        $this->assertNotNull($dashboard);
        $this->assertSame(route('admin.scm.dashboard'), $dashboard->getAttribute('href'));
        $this->assertFalse($dashboard->hasAttribute('aria-current'));

        $beranda = $this->satu(
            $xpath,
            './/a[contains(@aria-label, "Admin SCM")]',
            $sidebar
        );
        $this->assertNotNull($beranda);
        $this->assertSame(route('admin.stok.index'), $beranda->getAttribute('href'));

        $drawer = $this->satu($xpath, '//*[@data-admin-drawer]');
        $this->assertNotNull($drawer);
        $this->assertNotNull($this->satu($xpath, './/nav[@aria-label="Navigasi Admin SCM Mobile"]', $drawer));
        $this->assertStringContainsString('Admin SCM', $this->teks($drawer));

        $breadcrumb = $this->satu($xpath, '//nav[@aria-label="Breadcrumb"]');
        $this->assertNotNull($breadcrumb);
        $teksBreadcrumb = $this->teks($breadcrumb);
        $this->assertStringContainsString('Admin SCM', $teksBreadcrumb);
        $this->assertStringContainsString('Stok Gudang', $teksBreadcrumb);
        $this->assertStringNotContainsString('Admin Ecommerce', $teksBreadcrumb);
    }

    public function test_halaman_admin_ecommerce_tetap_memakai_sidebar_ecommerce(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/produk')
            ->assertOk()
            ->assertSee('Admin Ecommerce')
            ->assertSee('Navigasi Admin Ecommerce', false)
            ->assertDontSee('Navigasi Admin SCM', false)
            ->assertDontSee('Stok Gudang &amp; Kartu Stok', false)
            ->assertDontSee('Data Distributor');
    }

    // ------------------------------------------------------------------
    // Tabel daftar stok
    // ------------------------------------------------------------------

    public function test_halaman_stok_gudang_menampilkan_tabel_dan_chip_status(): void
    {
        $produk = $this->produk();
        $aman = $this->varian($produk, 'TOTE-AMAN', 10, 0, 5);
        $menipis = $this->varian($produk, 'TOTE-MENIPIS', 5, 0, 5);
        $habis = $this->varian($produk, 'TOTE-HABIS', 3, 3, 0);

        $custom = $this->produk('Tas Custom', 'custom');
        $varianCustom = $this->varian($custom, 'CUSTOM-1', 2, 1, 0);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Stok Gudang', $this->teks($h1));

        $skeleton = $this->satu($xpath, '//*[@data-stok-skeleton]');
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-skeleton-tabel]', $skeleton));

        $wrapper = $this->satu($xpath, '//*[@data-tabel-stok-wrapper]');
        $this->assertNotNull($wrapper);
        $this->assertFalse($wrapper->hasAttribute('hidden'));

        $region = $this->satu($xpath, './/*[@role="region"][@aria-label="Tabel stok gudang"]', $wrapper);
        $this->assertNotNull($region);
        $this->assertStringContainsString('overflow-x-auto', $region->getAttribute('class'));

        $tabel = $this->satu($xpath, './/table[@data-tabel-stok]', $region);
        $this->assertNotNull($tabel);

        $headers = [];
        foreach ($xpath->query('.//thead//th', $tabel) as $th) {
            $headers[] = $this->teks($th);
        }
        $this->assertSame(
            ['Varian / SKU', 'Fisik', 'Reservasi', 'Tersedia', 'Minimum', 'Status', 'Aksi'],
            $headers
        );

        $baris = $xpath->query('.//tbody/tr[@data-baris-stok]', $tabel);
        $this->assertSame(4, $baris->length);

        // Baris aman: Fisik 10, Reservasi 0, Tersedia 10, Minimum 5.
        $barisAman = $this->satu($xpath, './/tbody/tr[@data-baris-stok="'.$aman->id.'"]', $tabel);
        $this->assertNotNull($barisAman);
        $this->assertSame('aman', $barisAman->getAttribute('data-stok-status'));
        $this->assertSame('10', $barisAman->getAttribute('data-stok-fisik'));
        $this->assertSame('0', $barisAman->getAttribute('data-stok-direservasi'));
        $this->assertSame('10', $barisAman->getAttribute('data-stok-tersedia'));
        $this->assertSame('5', $barisAman->getAttribute('data-stok-minimum'));
        $this->assertStringContainsString('Tote Bag', $this->teks($barisAman));
        $this->assertStringContainsString('TOTE-AMAN', $this->teks($barisAman));
        $this->assertSame(7, $xpath->query('./td', $barisAman)->length);

        $chipAman = $this->satu(
            $xpath,
            './/*[@data-status-chip][@data-domain="stok"][@data-status="aman"]',
            $barisAman
        );
        $this->assertNotNull($chipAman);
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-check"]', $chipAman));
        $this->assertStringContainsString('Aman', $this->teks($chipAman));

        // Baris menipis: Tersedia 5 menyentuh Minimum 5.
        $barisMenipis = $this->satu($xpath, './/tbody/tr[@data-baris-stok="'.$menipis->id.'"]', $tabel);
        $this->assertNotNull($barisMenipis);
        $this->assertSame('menipis', $barisMenipis->getAttribute('data-stok-status'));
        $chipMenipis = $this->satu(
            $xpath,
            './/*[@data-status-chip][@data-domain="stok"][@data-status="menipis"]',
            $barisMenipis
        );
        $this->assertNotNull($chipMenipis);
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="triangle-alert"]', $chipMenipis));
        $this->assertStringContainsString('Menipis', $this->teks($chipMenipis));

        // Baris habis: Fisik 3 - Reservasi 3 = Tersedia 0.
        $barisHabis = $this->satu($xpath, './/tbody/tr[@data-baris-stok="'.$habis->id.'"]', $tabel);
        $this->assertNotNull($barisHabis);
        $this->assertSame('habis', $barisHabis->getAttribute('data-stok-status'));
        $this->assertSame('3', $barisHabis->getAttribute('data-stok-fisik'));
        $this->assertSame('3', $barisHabis->getAttribute('data-stok-direservasi'));
        $this->assertSame('0', $barisHabis->getAttribute('data-stok-tersedia'));
        $chipHabis = $this->satu(
            $xpath,
            './/*[@data-status-chip][@data-domain="stok"][@data-status="habis"]',
            $barisHabis
        );
        $this->assertNotNull($chipHabis);
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-x"]', $chipHabis));
        $this->assertStringContainsString('Habis', $this->teks($chipHabis));

        // Varian dasar produk custom tampil dan dikelola sama seperti varian lain.
        $barisCustom = $this->satu($xpath, './/tbody/tr[@data-baris-stok="'.$varianCustom->id.'"]', $tabel);
        $this->assertNotNull($barisCustom);
        $this->assertStringContainsString('Tas Custom', $this->teks($barisCustom));
        $this->assertStringContainsString('CUSTOM-1', $this->teks($barisCustom));
        $this->assertSame('1', $barisCustom->getAttribute('data-stok-tersedia'));
        $this->assertSame('aman', $barisCustom->getAttribute('data-stok-status'));

        // Tersedia dihitung, bukan input manual. Input stok_fisik hanya ada di dialog Stock Opname.
        $this->assertSame(0, $xpath->query('//input[@name="stok_direservasi" or @name="stok_tersedia"]')->length);
        $this->assertSame(0, $xpath->query('//input[@name="stok_fisik"][not(ancestor::dialog[@data-dialog-opname])]')->length);
    }

    public function test_halaman_stok_kosong_menampilkan_empty_state_tanpa_tabel(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-stok-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada varian produk', $this->teks($kosong));
        $this->assertStringContainsString(
            'Varian produk yang ditambahkan akan muncul di sini untuk dikelola stoknya.',
            $this->teks($kosong)
        );
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-stok]'));
        $this->assertNull($this->satu($xpath, '//*[@data-stok-skeleton]'));
    }

    // ------------------------------------------------------------------
    // Content negotiation & pembatasan role
    // ------------------------------------------------------------------

    public function test_daftar_stok_json_tetap_utuh_untuk_permintaan_json(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-JSON', 8, 2, 3);

        $this->actingAs($this->adminScm())
            ->getJson('/admin/stok')
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('data.0.id', $varian->id)
            ->assertJsonPath('data.0.sku', 'TOTE-JSON')
            ->assertJsonPath('data.0.nama_produk', 'Tote Bag')
            ->assertJsonPath('data.0.stok_fisik', 8)
            ->assertJsonPath('data.0.stok_direservasi', 2)
            ->assertJsonPath('data.0.stok_tersedia', 6)
            ->assertJsonPath('data.0.stok_minimum', 3)
            ->assertJsonPath('data.0.status', 'aman');
    }

    public function test_daftar_stok_bisa_disaring_status_untuk_tautan_dashboard(): void
    {
        $produk = $this->produk();
        $aman = $this->varian($produk, 'TOTE-AMAN', 10, 0, 5);
        $menipis = $this->varian($produk, 'TOTE-MENIPIS', 5, 0, 5);
        $habis = $this->varian($produk, 'TOTE-HABIS', 3, 3, 0);
        $admin = $this->adminScm();

        $response = $this->actingAs($admin)
            ->get('/admin/stok?status=menipis')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $filter = $this->satu($xpath, '//*[@data-filter-stok]');
        $this->assertNotNull($filter);
        $this->assertSame('menipis', $filter->getAttribute('data-filter-stok-aktif'));

        $aktif = $this->satu($xpath, './/a[@aria-current="true"]', $filter);
        $this->assertNotNull($aktif);
        $this->assertSame(LabelStatus::stok('menipis')['label'], $this->teks($aktif));
        $this->assertSame(route('admin.stok.index', ['status' => 'menipis']), $aktif->getAttribute('href'));

        $baris = $xpath->query('//tr[@data-baris-stok]');
        $this->assertSame(1, $baris->length);
        $this->assertSame((string) $menipis->id, $baris->item(0)->getAttribute('data-baris-stok'));

        $this->getJson('/admin/stok?status=habis')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $habis->id)
            ->assertJsonPath('data.0.status', 'habis');

        $this->getJson('/admin/stok?status=aman')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $aman->id);

        $this->getJson('/admin/stok?status=tidak_valid')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_filter_stok_tanpa_hasil_menampilkan_pesan_tanpa_tabel(): void
    {
        $this->varian($this->produk(), 'TOTE-AMAN', 10, 0, 5);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok?status=menipis')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-stok-filter-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Tidak ada varian berstatus Menipis', $this->teks($kosong));
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-stok]'));
        $this->assertNull($this->satu($xpath, '//*[@data-stok-kosong]'));
    }

    public function test_halaman_stok_gudang_hanya_admin_scm(): void
    {
        $this->get('/admin/stok')->assertRedirect(route('login'));

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/stok')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/stok')
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();
    }

    // ------------------------------------------------------------------
    // Varian Menunggu Stok Awal (FR-SCM-01 #6)
    // ------------------------------------------------------------------

    public function test_daftar_varian_menunggu_stok_awal_dan_dialog_input_stok_awal(): void
    {
        $produk = $this->produk();
        $baru = $this->varian($produk, 'TOTE-BARU', 0);
        $berstok = $this->varian($produk, 'TOTE-ADA', 10);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $menunggu = $this->satu($xpath, '//*[@data-menunggu-awal]');
        $this->assertNotNull($menunggu);
        $this->assertStringContainsString('Varian Menunggu Stok Awal', $this->teks($menunggu));

        $itemBaru = $this->satu($xpath, './/*[@data-menunggu-stok="'.$baru->id.'"]', $menunggu);
        $this->assertNotNull($itemBaru);
        $this->assertStringContainsString('Tote Bag', $this->teks($itemBaru));
        $this->assertStringContainsString('TOTE-BARU', $this->teks($itemBaru));
        $this->assertNull($this->satu($xpath, './/*[@data-menunggu-stok="'.$berstok->id.'"]', $menunggu));

        $tombol = $this->satu($xpath, './/button[@data-stok-awal-buka="'.$baru->id.'"]', $itemBaru);
        $this->assertNotNull($tombol);
        $this->assertSame('dialog-awal-'.$baru->id, $tombol->getAttribute('aria-controls'));
        $this->assertSame('false', $tombol->getAttribute('aria-expanded'));
        $this->assertSame('Input stok awal TOTE-BARU', $tombol->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $tombol->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="plus"]', $tombol));
        $this->assertStringContainsString('Input Stok Awal', $this->teks($tombol));

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-awal="'.$baru->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertSame('dialog-awal-'.$baru->id, $dialog->getAttribute('id'));
        $this->assertFalse($dialog->hasAttribute('open'));
        $this->assertSame('false', $dialog->getAttribute('data-terbuka'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-tutup-dialog-awal]', $dialog));

        $form = $this->satu($xpath, './/form[@data-form-stok-awal]', $dialog);
        $this->assertNotNull($form);
        $this->assertSame(route('admin.stok.awal', $baru->id), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper((string) $form->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_form"][@value="awal"]', $form));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_varian_id"][@value="'.$baru->id.'"]', $form));

        $stokFisik = $this->satu($xpath, './/input[@name="stok_fisik"]', $form);
        $this->assertNotNull($stokFisik);
        $this->assertSame('number', $stokFisik->getAttribute('type'));
        $this->assertSame('1', $stokFisik->getAttribute('min'));
        $this->assertTrue($stokFisik->hasAttribute('required'));

        $alasan = $this->satu($xpath, './/*[@name="alasan"]', $form);
        $this->assertNotNull($alasan);
        $this->assertTrue($alasan->hasAttribute('required'));

        $simpan = $this->satu($xpath, './/button[@type="submit"]', $form);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Stok Awal', $this->teks($simpan));
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));

        // Varian yang sudah berstok tidak punya tombol maupun dialog stok awal.
        $this->assertNull($this->satu($xpath, '//button[@data-stok-awal-buka="'.$berstok->id.'"]'));
        $this->assertNull($this->satu($xpath, '//dialog[@data-dialog-awal="'.$berstok->id.'"]'));
    }

    public function test_daftar_varian_menunggu_stok_awal_tidak_tampil_bila_semua_varian_berstok(): void
    {
        $this->varian($this->produk(), 'TOTE-ADA', 10);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $this->assertNull($this->satu($xpath, '//*[@data-menunggu-awal]'));
        $this->assertNull($this->satu($xpath, '//dialog[@data-dialog-awal]'));
        $this->assertNotNull($this->satu($xpath, '//table[@data-tabel-stok]'));
    }

    public function test_tautan_input_stok_awal_dari_dashboard_membuka_dialog_varian(): void
    {
        $produk = $this->produk();
        $baru = $this->varian($produk, 'TOTE-BARU', 0);
        $lain = $this->varian($produk, 'TOTE-LAIN', 0);
        $berstok = $this->varian($produk, 'TOTE-ADA', 10);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok?awal='.$baru->id)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-awal="'.$baru->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));
        $this->assertSame('true', $dialog->getAttribute('data-terbuka'));

        $tombol = $this->satu($xpath, '//button[@data-stok-awal-buka="'.$baru->id.'"]');
        $this->assertNotNull($tombol);
        $this->assertSame('true', $tombol->getAttribute('aria-expanded'));

        $dialogLain = $this->satu($xpath, '//dialog[@data-dialog-awal="'.$lain->id.'"]');
        $this->assertNotNull($dialogLain);
        $this->assertFalse($dialogLain->hasAttribute('open'));
        $this->assertSame('false', $dialogLain->getAttribute('data-terbuka'));

        $this->assertNull($this->satu($xpath, '//dialog[@data-dialog-awal="'.$berstok->id.'"]'));

        // Parameter awal untuk varian yang sudah berstok diabaikan.
        $responseLain = $this->actingAs($this->adminScm())
            ->get('/admin/stok?awal='.$berstok->id)
            ->assertOk();

        $xpathLain = $this->xpath($responseLain->getContent());
        $this->assertNull($this->satu($xpathLain, '//dialog[@data-dialog-awal][@open]'));
    }

    // ------------------------------------------------------------------
    // Atur Stok Minimum (FR-SCM-02 #1)
    // ------------------------------------------------------------------

    public function test_setiap_baris_punya_tombol_dan_dialog_atur_stok_minimum(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-MIN', 10, 0, 4);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $baris = $this->satu($xpath, '//tr[@data-baris-stok="'.$varian->id.'"]');
        $this->assertNotNull($baris);

        $tombol = $this->satu($xpath, './/button[@data-minimum-buka="'.$varian->id.'"]', $baris);
        $this->assertNotNull($tombol);
        $this->assertSame('dialog-minimum-'.$varian->id, $tombol->getAttribute('aria-controls'));
        $this->assertSame('false', $tombol->getAttribute('aria-expanded'));
        $this->assertSame('Atur stok minimum TOTE-MIN', $tombol->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $tombol->getAttribute('class'));
        $this->assertStringContainsString('min-w-[44px]', $tombol->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="pencil"]', $tombol));

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-minimum="'.$varian->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertSame('dialog-minimum-'.$varian->id, $dialog->getAttribute('id'));
        $this->assertFalse($dialog->hasAttribute('open'));
        $this->assertSame('false', $dialog->getAttribute('data-terbuka'));
        $this->assertStringContainsString('Atur Stok Minimum', $this->teks($dialog));
        $this->assertNotNull($this->satu($xpath, './/*[@data-tutup-dialog-minimum]', $dialog));

        $form = $this->satu($xpath, './/form[@data-form-stok-minimum]', $dialog);
        $this->assertNotNull($form);
        $this->assertSame(route('admin.stok.minimum', $varian->id), $form->getAttribute('action'));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_method"][@value="PUT"]', $form));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_form"][@value="minimum"]', $form));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_varian_id"][@value="'.$varian->id.'"]', $form));

        $input = $this->satu($xpath, './/input[@name="stok_minimum"]', $form);
        $this->assertNotNull($input);
        $this->assertSame('number', $input->getAttribute('type'));
        $this->assertSame('0', $input->getAttribute('min'));
        $this->assertSame('4', $input->getAttribute('value'));
        $this->assertTrue($input->hasAttribute('required'));

        $simpan = $this->satu($xpath, './/button[@type="submit"]', $form);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Minimum', $this->teks($simpan));
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));
    }

    // ------------------------------------------------------------------
    // Aksi browser: atur stok minimum
    // ------------------------------------------------------------------

    public function test_browser_mengatur_stok_minimum_redirect_dan_flash(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-MIN', 5, 0, 0);

        $this->actingAs($admin)
            ->put('/admin/stok/varian/'.$varian->id.'/minimum', [
                'stok_minimum' => 5,
            ])
            ->assertRedirect(route('admin.stok.index'))
            ->assertSessionHas('success', 'Stok minimum berhasil diperbarui');

        $this->assertSame(5, $varian->refresh()->stok_minimum);

        $response = $this->actingAs($admin)
            ->get(route('admin.stok.index'))
            ->assertOk()
            ->assertSee('data-admin-flash', false)
            ->assertSee('Stok minimum berhasil diperbarui');

        $xpath = $this->xpath($response->getContent());
        $baris = $this->satu($xpath, '//tr[@data-baris-stok="'.$varian->id.'"]');
        $this->assertNotNull($baris);
        $this->assertSame('5', $baris->getAttribute('data-stok-minimum'));
        $this->assertSame('menipis', $baris->getAttribute('data-stok-status'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-status-chip][@data-domain="stok"][@data-status="menipis"]', $baris));
    }

    public function test_browser_stok_minimum_tidak_valid_membuka_kembali_dialog_dengan_galat(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-MIN', 5, 0, 1);
        $payload = [
            'stok_minimum' => -1,
            '_form' => 'minimum',
            '_varian_id' => $varian->id,
        ];

        $this->actingAs($admin)
            ->from('/admin/stok')
            ->put('/admin/stok/varian/'.$varian->id.'/minimum', $payload)
            ->assertRedirect('/admin/stok')
            ->assertSessionHasErrors(['stok_minimum' => 'Stok minimum tidak boleh negatif']);

        $this->assertSame(1, $varian->refresh()->stok_minimum);

        $response = $this->actingAs($admin)
            ->from('/admin/stok')
            ->followingRedirects()
            ->put('/admin/stok/varian/'.$varian->id.'/minimum', $payload)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $dialog = $this->satu($xpath, '//dialog[@data-dialog-minimum="'.$varian->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));
        $this->assertSame('true', $dialog->getAttribute('data-terbuka'));

        $galat = $this->satu($xpath, './/*[@data-galat-stok="stok_minimum"]', $dialog);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Stok minimum tidak boleh negatif', $this->teks($galat));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galat));

        $input = $this->satu($xpath, './/input[@name="stok_minimum"]', $dialog);
        $this->assertNotNull($input);
        $this->assertSame('true', $input->getAttribute('aria-invalid'));
        $this->assertSame('-1', $input->getAttribute('value'));
    }

    // ------------------------------------------------------------------
    // Aksi browser: input stok awal
    // ------------------------------------------------------------------

    public function test_browser_input_stok_awal_redirect_dan_flash(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-AWAL', 0);

        $this->actingAs($admin)
            ->post('/admin/stok/varian/'.$varian->id.'/awal', [
                'stok_fisik' => 25,
                'alasan' => 'Stok awal gudang',
            ])
            ->assertRedirect(route('admin.stok.index'))
            ->assertSessionHas('success', 'Stok awal berhasil disimpan');

        $this->assertSame(25, $varian->refresh()->stok_fisik);
        $this->assertDatabaseHas('stock_movements', [
            'variant_id' => $varian->id,
            'tipe' => 'stok_awal',
            'jumlah_masuk' => 25,
            'jumlah_keluar' => 0,
            'stok_fisik_setelah' => 25,
            'alasan' => 'Stok awal gudang',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.stok.index'))
            ->assertOk()
            ->assertSee('data-admin-flash', false)
            ->assertSee('Stok awal berhasil disimpan');

        $xpath = $this->xpath($response->getContent());
        $this->assertNull($this->satu($xpath, '//*[@data-menunggu-awal]'));
        $baris = $this->satu($xpath, '//tr[@data-baris-stok="'.$varian->id.'"]');
        $this->assertNotNull($baris);
        $this->assertSame('25', $baris->getAttribute('data-stok-fisik'));
        $this->assertSame('25', $baris->getAttribute('data-stok-tersedia'));
        $this->assertSame('aman', $baris->getAttribute('data-stok-status'));
    }

    public function test_browser_input_stok_awal_varian_sudah_berstok_ditolak_dengan_flash_error(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-ADA', 10);

        $this->actingAs($admin)
            ->post('/admin/stok/varian/'.$varian->id.'/awal', [
                'stok_fisik' => 5,
                'alasan' => 'Stok awal gudang',
            ])
            ->assertRedirect(route('admin.stok.index'))
            ->assertSessionHas('error', 'Stok awal hanya untuk varian yang belum memiliki stok');

        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_browser_input_stok_awal_tanpa_alasan_menampilkan_galat_di_dialog(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-AWAL', 0);
        $payload = [
            'stok_fisik' => 5,
            '_form' => 'awal',
            '_varian_id' => $varian->id,
        ];

        $this->actingAs($admin)
            ->from('/admin/stok')
            ->post('/admin/stok/varian/'.$varian->id.'/awal', $payload)
            ->assertRedirect('/admin/stok')
            ->assertSessionHasErrors(['alasan' => 'Alasan stok awal wajib diisi']);

        $this->assertSame(0, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());

        $response = $this->actingAs($admin)
            ->from('/admin/stok')
            ->followingRedirects()
            ->post('/admin/stok/varian/'.$varian->id.'/awal', $payload)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $dialog = $this->satu($xpath, '//dialog[@data-dialog-awal="'.$varian->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));
        $this->assertSame('true', $dialog->getAttribute('data-terbuka'));

        $galat = $this->satu($xpath, './/*[@data-galat-stok="alasan"]', $dialog);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Alasan stok awal wajib diisi', $this->teks($galat));

        $alasan = $this->satu($xpath, './/*[@name="alasan"]', $dialog);
        $this->assertNotNull($alasan);
        $this->assertSame('true', $alasan->getAttribute('aria-invalid'));

        $stokFisik = $this->satu($xpath, './/input[@name="stok_fisik"]', $dialog);
        $this->assertNotNull($stokFisik);
        $this->assertSame('5', $stokFisik->getAttribute('value'));
    }

    public function test_browser_input_stok_awal_nol_ditolak_dengan_galat(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-AWAL', 0);

        $this->actingAs($admin)
            ->from('/admin/stok')
            ->post('/admin/stok/varian/'.$varian->id.'/awal', [
                'stok_fisik' => 0,
                'alasan' => 'Stok awal gudang',
                '_form' => 'awal',
                '_varian_id' => $varian->id,
            ])
            ->assertRedirect('/admin/stok')
            ->assertSessionHasErrors(['stok_fisik' => 'Jumlah stok awal minimal 1']);

        $this->assertSame(0, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());
    }

    // ------------------------------------------------------------------
    // Stock Opname (FR-SCM-01 #4 / UC-46)
    // ------------------------------------------------------------------

    public function test_setiap_baris_punya_tombol_dan_dialog_stock_opname(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-OPN', 10, 2, 3);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $baris = $this->satu($xpath, '//tr[@data-baris-stok="'.$varian->id.'"]');
        $this->assertNotNull($baris);

        $tombol = $this->satu($xpath, './/button[@data-opname-buka="'.$varian->id.'"]', $baris);
        $this->assertNotNull($tombol);
        $this->assertSame('dialog-opname-'.$varian->id, $tombol->getAttribute('aria-controls'));
        $this->assertSame('false', $tombol->getAttribute('aria-expanded'));
        $this->assertSame('Stock opname TOTE-OPN', $tombol->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $tombol->getAttribute('class'));
        $this->assertStringContainsString('min-w-[44px]', $tombol->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="clipboard-check"]', $tombol));

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-opname="'.$varian->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertSame('dialog-opname-'.$varian->id, $dialog->getAttribute('id'));
        $this->assertFalse($dialog->hasAttribute('open'));
        $this->assertSame('false', $dialog->getAttribute('data-terbuka'));
        $this->assertStringContainsString('Stock Opname', $this->teks($dialog));
        $this->assertNotNull($this->satu($xpath, './/*[@data-tutup-dialog-opname]', $dialog));

        // Stok sistem ditampilkan sebagai pembanding angka fisik.
        $stokSistem = $this->satu($xpath, './/*[@data-opname-stok-sistem]', $dialog);
        $this->assertNotNull($stokSistem);
        $this->assertSame('10', $this->teks($stokSistem));

        $selisih = $this->satu($xpath, './/*[@data-opname-selisih]', $dialog);
        $this->assertNotNull($selisih);
        $this->assertSame('10', $selisih->getAttribute('data-stok-sistem'));
        $this->assertSame('polite', $selisih->getAttribute('aria-live'));
        $this->assertStringContainsString('—', $this->teks($selisih));

        $form = $this->satu($xpath, './/form[@data-form-stok-opname]', $dialog);
        $this->assertNotNull($form);
        $this->assertSame(route('admin.stok.opname', $varian->id), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper((string) $form->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_form"][@value="opname"]', $form));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_varian_id"][@value="'.$varian->id.'"]', $form));

        $stokFisik = $this->satu($xpath, './/input[@name="stok_fisik"]', $form);
        $this->assertNotNull($stokFisik);
        $this->assertSame('number', $stokFisik->getAttribute('type'));
        $this->assertSame('0', $stokFisik->getAttribute('min'));
        $this->assertTrue($stokFisik->hasAttribute('required'));

        $alasan = $this->satu($xpath, './/*[@name="alasan"]', $form);
        $this->assertNotNull($alasan);
        $this->assertTrue($alasan->hasAttribute('required'));

        foreach (['stok_fisik', 'alasan'] as $field) {
            $galat = $this->satu($xpath, './/*[@data-galat-stok="'.$field.'"]', $form);
            $this->assertNotNull($galat, "Wadah galat {$field} tidak ada.");
            $this->assertTrue($galat->hasAttribute('hidden'));
        }

        $simpan = $this->satu($xpath, './/button[@type="submit"]', $form);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Opname', $this->teks($simpan));
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));
    }

    public function test_browser_stok_opname_redirect_dan_flash(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-OPN', 10, 2, 6);

        $this->actingAs($admin)
            ->post('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 7,
                'alasan' => 'Tiga tas rusak saat pengecekan',
            ])
            ->assertRedirect(route('admin.stok.index'))
            ->assertSessionHas('success', 'Stok opname berhasil disimpan');

        $this->assertSame(7, $varian->refresh()->stok_fisik);
        $this->assertDatabaseHas('stock_movements', [
            'variant_id' => $varian->id,
            'tipe' => 'penyesuaian',
            'jumlah_masuk' => 0,
            'jumlah_keluar' => 3,
            'stok_fisik_setelah' => 7,
            'alasan' => 'Tiga tas rusak saat pengecekan',
        ]);

        $jejak = AuditLog::sole();
        $this->assertSame('penyesuaian_stok', $jejak->aksi);
        $this->assertSame($varian->id, $jejak->entitas_id);

        $response = $this->actingAs($admin)
            ->get(route('admin.stok.index'))
            ->assertOk()
            ->assertSee('data-admin-flash', false)
            ->assertSee('Stok opname berhasil disimpan');

        $xpath = $this->xpath($response->getContent());
        $baris = $this->satu($xpath, '//tr[@data-baris-stok="'.$varian->id.'"]');
        $this->assertNotNull($baris);
        $this->assertSame('7', $baris->getAttribute('data-stok-fisik'));
        $this->assertSame('5', $baris->getAttribute('data-stok-tersedia'));
        $this->assertSame('menipis', $baris->getAttribute('data-stok-status'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-status-chip][@data-domain="stok"][@data-status="menipis"]', $baris));
    }

    public function test_browser_stok_opname_tanpa_alasan_membuka_kembali_dialog_dengan_galat(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-OPN', 10);
        $payload = [
            'stok_fisik' => 7,
            '_form' => 'opname',
            '_varian_id' => $varian->id,
        ];

        $this->actingAs($admin)
            ->from('/admin/stok')
            ->post('/admin/stok/varian/'.$varian->id.'/opname', $payload)
            ->assertRedirect('/admin/stok')
            ->assertSessionHasErrors(['alasan' => 'Alasan penyesuaian wajib diisi']);

        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(0, AuditLog::count());

        $response = $this->actingAs($admin)
            ->from('/admin/stok')
            ->followingRedirects()
            ->post('/admin/stok/varian/'.$varian->id.'/opname', $payload)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $dialog = $this->satu($xpath, '//dialog[@data-dialog-opname="'.$varian->id.'"]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));
        $this->assertSame('true', $dialog->getAttribute('data-terbuka'));

        $galat = $this->satu($xpath, './/*[@data-galat-stok="alasan"]', $dialog);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Alasan penyesuaian wajib diisi', $this->teks($galat));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galat));

        $alasan = $this->satu($xpath, './/*[@name="alasan"]', $dialog);
        $this->assertNotNull($alasan);
        $this->assertSame('true', $alasan->getAttribute('aria-invalid'));

        $stokFisik = $this->satu($xpath, './/input[@name="stok_fisik"]', $dialog);
        $this->assertNotNull($stokFisik);
        $this->assertSame('7', $stokFisik->getAttribute('value'));
    }

    public function test_browser_stok_opname_stok_fisik_negatif_ditolak_dengan_galat(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-OPN', 10);

        $this->actingAs($admin)
            ->from('/admin/stok')
            ->post('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => -1,
                'alasan' => 'Salah hitung',
                '_form' => 'opname',
                '_varian_id' => $varian->id,
            ])
            ->assertRedirect('/admin/stok')
            ->assertSessionHasErrors(['stok_fisik' => 'Stok fisik tidak boleh negatif']);

        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_browser_stok_opname_varian_tidak_ditemukan_404(): void
    {
        $this->actingAs($this->adminScm())
            ->post('/admin/stok/varian/999999/opname', [
                'stok_fisik' => 5,
                'alasan' => 'Opname',
            ])
            ->assertNotFound();
    }

    public function test_browser_stok_opname_hanya_admin_scm(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-OPN', 10);

        foreach ([$this->adminEcommerce(), User::factory()->create(['role' => 'user'])] as $bukanScm) {
            $this->actingAs($bukanScm)
                ->post('/admin/stok/varian/'.$varian->id.'/opname', [
                    'stok_fisik' => 5,
                    'alasan' => 'Opname',
                ])
                ->assertForbidden();
        }

        $this->assertSame(10, $varian->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_opname_json_tetap_utuh_untuk_permintaan_json(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-OPN', 10, 2);

        $this->actingAs($this->adminScm())
            ->postJson('/admin/stok/varian/'.$varian->id.'/opname', [
                'stok_fisik' => 7,
                'alasan' => 'Tiga tas rusak saat pengecekan',
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_fisik', 7)
            ->assertJsonPath('data.stok_direservasi', 2)
            ->assertJsonPath('data.stok_tersedia', 5)
            ->assertJsonPath('data.selisih', -3);
    }

    // ------------------------------------------------------------------
    // Kartu Stok per varian (FR-SCM-01 #5 / UC-44)
    // ------------------------------------------------------------------

    public function test_setiap_baris_punya_tautan_ke_kartu_stok(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-KRT', 10);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $baris = $this->satu($xpath, '//tr[@data-baris-stok="'.$varian->id.'"]');
        $this->assertNotNull($baris);

        $tautan = $this->satu($xpath, './/a[@data-kartu-stok="'.$varian->id.'"]', $baris);
        $this->assertNotNull($tautan);
        $this->assertSame(route('admin.stok.kartu', $varian->id), $tautan->getAttribute('href'));
        $this->assertSame('Kartu stok TOTE-KRT', $tautan->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $tautan->getAttribute('class'));
        $this->assertStringContainsString('min-w-[44px]', $tautan->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="history"]', $tautan));
    }

    public function test_halaman_kartu_stok_menampilkan_ringkasan_dan_histori_terbaru_di_atas(): void
    {
        $admin = $this->adminScm();
        $varian = $this->varian($this->produk(), 'TOTE-KRT', 8, 2, 3);

        $this->travelTo(Carbon::parse('2026-01-15 09:30:00', 'Asia/Jakarta'));
        StockMovement::create([
            'variant_id' => $varian->id,
            'tipe' => 'stok_awal',
            'jumlah_masuk' => 10,
            'jumlah_keluar' => 0,
            'stok_fisik_setelah' => 10,
            'stok_direservasi_setelah' => 0,
            'alasan' => 'Stok awal gudang',
            'referensi' => 'admin_scm:1',
        ]);

        $this->travelTo(Carbon::parse('2026-01-16 10:45:00', 'Asia/Jakarta'));
        StockMovement::create([
            'variant_id' => $varian->id,
            'tipe' => 'penjualan',
            'jumlah_masuk' => 0,
            'jumlah_keluar' => 2,
            'stok_fisik_setelah' => 8,
            'stok_direservasi_setelah' => 2,
            'alasan' => 'Pesanan INV-UJI-1',
            'referensi' => 'pesanan:INV-UJI-1',
        ]);
        $this->travelBack();

        $response = $this->actingAs($admin)
            ->get('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertOk()
            ->assertViewIs('scm.stok.kartu')
            ->assertSee('data-halaman-kartu-stok', false)
            ->assertSee('data-admin-sidebar', false);

        $xpath = $this->xpath($response->getContent());

        $kembali = $this->satu($xpath, '//a[@data-kembali-stok]');
        $this->assertNotNull($kembali);
        $this->assertSame(route('admin.stok.index'), $kembali->getAttribute('href'));
        $this->assertStringContainsString('Kembali ke Stok Gudang', $this->teks($kembali));
        $this->assertStringContainsString('min-h-[44px]', $kembali->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="arrow-left"]', $kembali));

        $sidebar = $this->satu($xpath, '//*[@data-admin-sidebar]');
        $this->assertNotNull($sidebar);
        $aktif = $this->satu($xpath, './/a[@aria-current="page"]', $sidebar);
        $this->assertNotNull($aktif);
        $this->assertSame('Stok Gudang & Kartu Stok', $aktif->getAttribute('aria-label'));
        $this->assertSame(route('admin.stok.index'), $aktif->getAttribute('href'));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Tote Bag', $this->teks($h1));
        $this->assertStringContainsString('TOTE-KRT', $response->getContent());
        $this->assertStringContainsString('Kartu Stok', $response->getContent());

        $chip = $this->satu($xpath, '//*[@data-status-chip][@data-domain="stok"][@data-status="aman"]');
        $this->assertNotNull($chip);
        $this->assertStringContainsString('Aman', $this->teks($chip));

        foreach (['fisik' => ['Stok Fisik', '8'], 'direservasi' => ['Stok Direservasi', '2'], 'tersedia' => ['Stok Tersedia', '6'], 'minimum' => ['Stok Minimum', '3']] as $kunci => $harapan) {
            $ringkasan = $this->satu($xpath, '//*[@data-ringkasan="'.$kunci.'"]');
            $this->assertNotNull($ringkasan, "Ringkasan {$kunci} tidak ada.");
            foreach ($harapan as $teks) {
                $this->assertStringContainsString($teks, $this->teks($ringkasan));
            }
        }

        $tabel = $this->satu($xpath, '//table[@data-tabel-kartu-stok]');
        $this->assertNotNull($tabel);

        $kepala = $this->satu($xpath, './/thead', $tabel);
        $this->assertNotNull($kepala);
        foreach (['Tanggal WIB', 'Tipe', 'Masuk / Keluar', 'Fisik', 'Reservasi', 'Tersedia', 'Catatan'] as $kolom) {
            $this->assertStringContainsString($kolom, $this->teks($kepala));
        }

        $baris = $xpath->query('.//tbody/tr[@data-baris-gerakan]', $tabel);
        $this->assertNotFalse($baris);
        $this->assertSame(2, $baris->length);

        $terbaru = $baris->item(0);
        $this->assertInstanceOf(\DOMElement::class, $terbaru);
        $this->assertSame('penjualan', $terbaru->getAttribute('data-tipe-gerakan'));
        $this->assertSame('0', $terbaru->getAttribute('data-jumlah-masuk'));
        $this->assertSame('2', $terbaru->getAttribute('data-jumlah-keluar'));
        $this->assertSame('8', $terbaru->getAttribute('data-stok-fisik'));
        $this->assertSame('2', $terbaru->getAttribute('data-stok-direservasi'));
        $this->assertSame('6', $terbaru->getAttribute('data-stok-tersedia'));
        $teksTerbaru = $this->teks($terbaru);
        foreach (['16/01/2026 10:45 WIB', 'Penjualan', 'Masuk: 0', 'Keluar: 2', 'Pesanan INV-UJI-1', 'pesanan:INV-UJI-1'] as $harapan) {
            $this->assertStringContainsString($harapan, $teksTerbaru);
        }

        $terlama = $baris->item(1);
        $this->assertInstanceOf(\DOMElement::class, $terlama);
        $this->assertSame('stok_awal', $terlama->getAttribute('data-tipe-gerakan'));
        $this->assertSame('10', $terlama->getAttribute('data-stok-tersedia'));
        $teksTerlama = $this->teks($terlama);
        foreach (['15/01/2026 09:30 WIB', 'Stok Awal', 'Masuk: 10', 'Keluar: 0', 'Stok awal gudang', 'admin_scm:1'] as $harapan) {
            $this->assertStringContainsString($harapan, $teksTerlama);
        }
    }

    public function test_halaman_kartu_stok_kosong_menampilkan_empty_state_tanpa_tabel(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-KOSONG', 0);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-kartu-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada pergerakan stok', $this->teks($kosong));
        $this->assertStringContainsString(
            'Pergerakan stok akan tercatat di sini setelah ada stok awal, penjualan, restock, pembatalan, atau penyesuaian.',
            $this->teks($kosong)
        );
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-kartu-stok]'));

        $ringkasan = $this->satu($xpath, '//*[@data-ringkasan-stok]');
        $this->assertNotNull($ringkasan);
        $this->assertStringContainsString('Stok Fisik', $this->teks($ringkasan));
        $this->assertNotNull($this->satu($xpath, '//*[@data-status-chip][@data-domain="stok"][@data-status="habis"]'));
    }

    public function test_kartu_stok_browser_varian_tidak_ditemukan_404(): void
    {
        $this->actingAs($this->adminScm())
            ->get('/admin/stok/varian/999999/kartu')
            ->assertNotFound();
    }

    public function test_kartu_stok_browser_hanya_admin_scm(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-KRT', 10);

        foreach ([$this->adminEcommerce(), User::factory()->create(['role' => 'user'])] as $bukanScm) {
            $this->actingAs($bukanScm)
                ->get('/admin/stok/varian/'.$varian->id.'/kartu')
                ->assertForbidden();
        }
    }

    public function test_kartu_stok_json_tetap_utuh_untuk_permintaan_json(): void
    {
        $varian = $this->varian($this->produk(), 'TOTE-KRT', 5);

        StockMovement::create([
            'variant_id' => $varian->id,
            'tipe' => 'penyesuaian',
            'jumlah_masuk' => 2,
            'jumlah_keluar' => 0,
            'stok_fisik_setelah' => 5,
            'stok_direservasi_setelah' => 0,
            'alasan' => 'Barang ditemukan',
            'referensi' => 'admin_scm:1',
        ]);

        $this->actingAs($this->adminScm())
            ->getJson('/admin/stok/varian/'.$varian->id.'/kartu')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tipe', 'penyesuaian')
            ->assertJsonPath('data.0.jumlah_masuk', 2)
            ->assertJsonPath('data.0.stok_fisik', 5)
            ->assertJsonPath('data.0.stok_tersedia', 5)
            ->assertJsonPath('data.0.alasan', 'Barang ditemukan');
    }
}
