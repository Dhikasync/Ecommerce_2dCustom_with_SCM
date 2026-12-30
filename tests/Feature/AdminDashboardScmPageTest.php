<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Support\LabelStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-ADM-S-01 (1/5-5/5): Dashboard Admin SCM.
 * FR-DASH-02 #1/#3/#4/#5/#6 + FR-AUTH-01 #1/#7: hanya Admin SCM, login
 * diarahkan ke dashboard SCM, layout/sidebar Admin SCM menandai menu
 * Dashboard SCM aktif, ringkasan kondisi stok, Purchase Order, dan keuangan
 * per periode menampilkan jumlah, setiap kartu menaut ke halaman terfilter,
 * serta skeleton kartu dan skrip pemuatan tersedia.
 */
class AdminDashboardScmPageTest extends TestCase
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

    private function produk(string $nama = 'Tote Bag'): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $nama,
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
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

    private function distributor(string $nama = 'CV Kain Nusantara'): Distributor
    {
        return Distributor::create([
            'nama_toko' => $nama,
            'no_hp' => '081234567890',
        ]);
    }

    /** @param array<string, mixed> $atribut */
    private function po(Distributor $distributor, array $atribut = []): PurchaseOrder
    {
        return PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => $atribut['nomor_po'] ?? 'PO-20260115-ABCDEFGH',
            'status' => $atribut['status'] ?? 'dibuat',
            'total_biaya' => $atribut['total_biaya'] ?? 150000,
            'estimasi_tanggal_kirim' => $atribut['estimasi_tanggal_kirim'] ?? null,
        ]);
    }

    private function pesanan(string $nomor): Order
    {
        return Order::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor_pesanan' => $nomor,
            'status' => 'selesai',
            'subtotal_barang' => 100000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'total' => 100000,
            'nama_penerima' => 'Pembeli',
            'no_hp' => '081234567890',
            'alamat_pengiriman' => 'Jl. Contoh 1',
        ]);
    }

    /** @param array<string, mixed> $ubah */
    private function bayar(string $nomor, int $jumlah, string $dibayar, array $ubah = []): Payment
    {
        return Payment::create(array_merge([
            'order_id' => $this->pesanan($nomor)->id,
            'jumlah' => $jumlah,
            'status' => 'lunas',
            'dibayar_pada' => $dibayar,
        ], $ubah));
    }

    private function poSelesai(
        string $nomor,
        string $tanggalTerima,
        int $diterima,
        int $hargaBeli,
        ?Variant $varian = null,
    ): void {
        $po = PurchaseOrder::create([
            'distributor_id' => $this->distributor('CV '.$nomor)->id,
            'nomor_po' => $nomor,
            'status' => 'selesai',
            'total_biaya' => $diterima * $hargaBeli,
        ]);

        $item = $po->purchaseOrderItems()->create([
            'variant_id' => $varian?->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'M / Hitam',
            'sku' => $varian?->sku ?? 'TOTE-1',
            'quantity' => $diterima,
            'harga_beli' => $hargaBeli,
        ]);

        $item->goodsReceipts()->create([
            'jumlah_diterima' => $diterima,
            'tanggal_terima' => $tanggalTerima,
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

    public function test_dashboard_scm_hanya_untuk_admin_scm_dan_guest_diarahkan_ke_login(): void
    {
        $this->get('/admin/scm/dashboard')->assertRedirect('/login');
        $this->getJson('/admin/scm/dashboard')->assertUnauthorized();

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/scm/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke halaman ini');

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson('/admin/scm/dashboard')
            ->assertForbidden();
    }

    public function test_dashboard_scm_merender_layout_dan_sidebar_admin_scm_dengan_menu_aktif(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk()
            ->assertViewIs('scm.dashboard.index')
            ->assertSee('data-halaman-dashboard-scm', false)
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Admin SCM')
            ->assertSee('Navigasi Admin SCM', false)
            ->assertDontSee('Navigasi Admin Ecommerce', false);

        $xpath = $this->xpath($response->getContent());

        $sidebar = $this->satu($xpath, '//*[@data-admin-sidebar]');
        $this->assertNotNull($sidebar);

        $nav = $this->satu($xpath, './/nav[@aria-label="Navigasi Admin SCM"]', $sidebar);
        $this->assertNotNull($nav);

        $aktif = $this->satu($xpath, './/a[@aria-current="page"]', $sidebar);
        $this->assertNotNull($aktif);
        $this->assertSame('Dashboard SCM', $aktif->getAttribute('aria-label'));
        $this->assertSame(route('admin.scm.dashboard'), $aktif->getAttribute('href'));
        $this->assertStringContainsString('min-h-[44px]', $aktif->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="layout-dashboard"]', $aktif));

        foreach ([
            'Stok Gudang & Kartu Stok' => ['boxes', 'admin.stok.index'],
            'Purchase Order (PO)' => ['file-text', 'admin.purchase-order.index'],
            'Data Distributor' => ['users', 'admin.distributor.index'],
            'Laporan Keuangan' => ['chart-line', 'admin.laporan-keuangan.index'],
        ] as $label => [$ikon, $rute]) {
            $menu = $this->satu($xpath, ".//a[@aria-label=\"{$label}\"]", $sidebar);
            $this->assertNotNull($menu, "Menu {$label} tidak ada.");
            $this->assertSame(route($rute), $menu->getAttribute('href'));
            $this->assertFalse($menu->hasAttribute('aria-current'));
            $this->assertNotNull($this->satu($xpath, ".//i[@data-lucide=\"{$ikon}\"]", $menu));
        }

        $drawer = $this->satu($xpath, '//*[@data-admin-drawer]');
        $this->assertNotNull($drawer);
        $this->assertNotNull($this->satu($xpath, './/nav[@aria-label="Navigasi Admin SCM Mobile"]', $drawer));
        $aktifMobile = $this->satu($xpath, './/a[@aria-current="page"]', $drawer);
        $this->assertNotNull($aktifMobile);
        $this->assertSame('Dashboard SCM', $this->teks($aktifMobile));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Dashboard Admin SCM', $this->teks($h1));

        $breadcrumb = $this->satu($xpath, '//nav[@aria-label="Breadcrumb"]');
        $this->assertNotNull($breadcrumb);
        $teksBreadcrumb = $this->teks($breadcrumb);
        $this->assertStringContainsString('Admin SCM', $teksBreadcrumb);
        $this->assertStringContainsString('Dashboard SCM', $teksBreadcrumb);
        $this->assertStringNotContainsString('Admin Ecommerce', $teksBreadcrumb);
    }

    public function test_ringkasan_kondisi_stok_menghitung_aman_menipis_habis_dengan_chip_dan_tautan_terfilter(): void
    {
        $produk = $this->produk();

        // Aman: tersedia di atas minimum, termasuk setelah dikurangi reservasi.
        $this->varian($produk, 'TOTE-AMAN', 10, 0, 5);
        $this->varian($produk, 'TOTE-AMAN-RESERVASI', 8, 2, 3);
        // Menipis: tersedia menyentuh/berada di bawah minimum.
        $this->varian($produk, 'TOTE-MENIPIS', 5, 0, 5);
        $this->varian($produk, 'TOTE-MENIPIS-RESERVASI', 4, 1, 3);
        // Habis: tersedia 0 walau stok fisik masih ada karena seluruhnya direservasi.
        $this->varian($produk, 'TOTE-HABIS', 3, 3, 0);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk()
            ->assertViewIs('scm.dashboard.index');

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-ringkasan-stok]');
        $this->assertNotNull($section);

        $h2 = $this->satu($xpath, './/h2', $section);
        $this->assertNotNull($h2);
        $this->assertSame('Ringkasan Stok', $this->teks($h2));

        foreach ([
            'aman' => ['2', 'circle-check'],
            'menipis' => ['2', 'triangle-alert'],
            'habis' => ['1', 'circle-x'],
        ] as $status => [$jumlah, $ikon]) {
            $kartu = $this->satu($xpath, './/a[@data-kartu-stok="'.$status.'"]', $section);
            $this->assertNotNull($kartu, "Kartu stok {$status} tidak ada.");
            $this->assertSame(route('admin.stok.index', ['status' => $status]), $kartu->getAttribute('href'));
            $this->assertSame($jumlah, $kartu->getAttribute('data-nilai'));
            $this->assertStringContainsString('min-h-[44px]', $kartu->getAttribute('class'));

            $chip = $this->satu(
                $xpath,
                './/*[@data-status-chip][@data-domain="stok"][@data-status="'.$status.'"]',
                $kartu
            );
            $this->assertNotNull($chip);
            $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="'.$ikon.'"]', $chip));
            $this->assertStringContainsString(LabelStatus::stok($status)['label'], $this->teks($chip));
        }
    }

    public function test_daftar_varian_menipis_dan_habis_teratas_urut_menurut_urgensi_dan_menaut_ke_kartu_stok(): void
    {
        $produk = $this->produk();
        $aman = $this->varian($produk, 'TOTE-AMAN', 10, 0, 5);

        $habisB = $this->varian($produk, 'TOTE-HABIS-B', 0, 0, 0);
        $habisA = $this->varian($produk, 'TOTE-HABIS-A', 2, 2, 1);

        // Tersedia 2 (fisik 2) lebih kritis daripada tersedia 5.
        $menipisSedikit = $this->varian($produk, 'TOTE-MENIPIS-2', 2, 0, 3);
        $menipisBanyak = $this->varian($produk, 'TOTE-MENIPIS-5', 5, 0, 5);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-daftar-stok-kritis]');
        $this->assertNotNull($section);
        $this->assertStringContainsString('Varian Menipis / Habis Teratas', $this->teks($section));

        $tautan = $xpath->query('.//a[@data-varian-kritis]', $section);
        $this->assertSame(4, $tautan->length);

        $urutan = [];
        foreach ($tautan as $item) {
            $urutan[] = (int) $item->getAttribute('data-varian-kritis');
        }

        $this->assertSame(
            [$habisA->id, $habisB->id, $menipisSedikit->id, $menipisBanyak->id],
            $urutan
        );

        foreach ([
            [$habisA, 'habis'],
            [$habisB, 'habis'],
            [$menipisSedikit, 'menipis'],
            [$menipisBanyak, 'menipis'],
        ] as [$varian, $status]) {
            $item = $this->satu($xpath, './/a[@data-varian-kritis="'.$varian->id.'"]', $section);
            $this->assertNotNull($item);
            $this->assertSame(route('admin.stok.kartu', $varian->id), $item->getAttribute('href'));
            $this->assertStringContainsString('min-h-[44px]', $item->getAttribute('class'));
            $this->assertStringContainsString($varian->sku, $this->teks($item));
            $this->assertNotNull(
                $this->satu($xpath, './/*[@data-status-chip][@data-domain="stok"][@data-status="'.$status.'"]', $item)
            );
        }

        $this->assertNull($this->satu($xpath, './/a[@data-varian-kritis="'.$aman->id.'"]', $section));
    }

    public function test_dashboard_scm_tanpa_varian_tetap_menampilkan_angka_nol_dan_pesan_kosong(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        foreach (['aman', 'menipis', 'habis'] as $status) {
            $kartu = $this->satu($xpath, '//a[@data-kartu-stok="'.$status.'"]');
            $this->assertNotNull($kartu);
            $this->assertSame('0', $kartu->getAttribute('data-nilai'));
        }

        $kosong = $this->satu($xpath, '//*[@data-daftar-stok-kritis-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString(
            'Tidak ada varian berstatus menipis atau habis',
            $this->teks($kosong)
        );
        $this->assertSame(0, $xpath->query('//a[@data-varian-kritis]')->length);

        $kosongAwal = $this->satu($xpath, '//*[@data-menunggu-stok-awal-kosong]');
        $this->assertNotNull($kosongAwal);
        $this->assertStringContainsString(
            'Tidak ada varian yang menunggu stok awal',
            $this->teks($kosongAwal)
        );
    }

    public function test_daftar_varian_menunggu_stok_awal_menampilkan_tautan_input_stok(): void
    {
        $produk = $this->produk();
        $baru = $this->varian($produk, 'TOTE-BARU', 0);
        $berstok = $this->varian($produk, 'TOTE-ADA', 10, 0, 5);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-menunggu-stok-awal]');
        $this->assertNotNull($section);

        $h2 = $this->satu($xpath, './/h2', $section);
        $this->assertNotNull($h2);
        $this->assertSame('Varian Menunggu Stok Awal', $this->teks($h2));
        $this->assertNull($this->satu($xpath, './/*[@data-menunggu-stok-awal-kosong]', $section));

        $tautan = $this->satu($xpath, './/a[@data-input-stok-awal="'.$baru->id.'"]', $section);
        $this->assertNotNull($tautan);
        $this->assertSame(route('admin.stok.index', ['awal' => $baru->id]), $tautan->getAttribute('href'));
        $this->assertSame('Input stok awal TOTE-BARU', $tautan->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $tautan->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="plus"]', $tautan));
        $this->assertStringContainsString('Input Stok Awal', $this->teks($tautan));

        $item = $this->satu($xpath, './/*[@data-menunggu-awal-dashboard="'.$baru->id.'"]', $section);
        $this->assertNotNull($item);
        $this->assertStringContainsString('Tote Bag', $this->teks($item));
        $this->assertStringContainsString('TOTE-BARU', $this->teks($item));

        $this->assertNull($this->satu($xpath, './/*[@data-menunggu-awal-dashboard="'.$berstok->id.'"]', $section));
        $this->assertNull($this->satu($xpath, './/a[@data-input-stok-awal="'.$berstok->id.'"]', $section));
    }

    public function test_daftar_menunggu_stok_awal_kosong_saat_semua_varian_berstok(): void
    {
        $this->varian($this->produk(), 'TOTE-ADA', 10, 0, 5);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-menunggu-stok-awal]');
        $this->assertNotNull($section);

        $kosong = $this->satu($xpath, './/*[@data-menunggu-stok-awal-kosong]', $section);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString(
            'Tidak ada varian yang menunggu stok awal',
            $this->teks($kosong)
        );
        $this->assertSame(0, $xpath->query('//a[@data-input-stok-awal]')->length);
    }

    public function test_ringkasan_po_menghitung_per_status_dan_melewati_estimasi_dengan_tautan_terfilter(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15 10:00:00', 'Asia/Jakarta'));
        $distributor = $this->distributor();

        $this->po($distributor, ['nomor_po' => 'PO-DIBUAT-1', 'status' => 'dibuat']);
        $this->po($distributor, ['nomor_po' => 'PO-DIBUAT-2', 'status' => 'dibuat']);
        $this->po($distributor, ['nomor_po' => 'PO-DIKIRIM-1', 'status' => 'dikirim']);
        $this->po($distributor, [
            'nomor_po' => 'PO-PROSES-LEWAT',
            'status' => 'diproses_distributor',
            'estimasi_tanggal_kirim' => '2026-01-14',
        ]);
        $this->po($distributor, [
            'nomor_po' => 'PO-PROSES-HARI-INI',
            'status' => 'diproses_distributor',
            'estimasi_tanggal_kirim' => '2026-01-15',
        ]);
        $this->po($distributor, [
            'nomor_po' => 'PO-SELESAI-LEWAT',
            'status' => 'selesai',
            'estimasi_tanggal_kirim' => '2026-01-10',
        ]);
        $this->po($distributor, [
            'nomor_po' => 'PO-BATAL-LEWAT',
            'status' => 'dibatalkan',
            'estimasi_tanggal_kirim' => '2026-01-09',
        ]);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-ringkasan-po]');
        $this->assertNotNull($section);

        $h2 = $this->satu($xpath, './/h2', $section);
        $this->assertNotNull($h2);
        $this->assertSame('Ringkasan Purchase Order', $this->teks($h2));

        foreach ([
            'dibuat' => '2',
            'dikirim' => '1',
            'diproses_distributor' => '2',
            'selesai' => '1',
            'dibatalkan' => '1',
        ] as $status => $jumlah) {
            $kartu = $this->satu($xpath, './/a[@data-kartu-po="'.$status.'"]', $section);
            $this->assertNotNull($kartu, "Kartu PO {$status} tidak ada.");
            $this->assertSame(route('admin.purchase-order.index', ['status' => $status]), $kartu->getAttribute('href'));
            $this->assertSame($jumlah, $kartu->getAttribute('data-nilai'));
            $this->assertStringContainsString('min-h-[44px]', $kartu->getAttribute('class'));

            $chip = $this->satu(
                $xpath,
                './/*[@data-status-chip][@data-domain="po"][@data-status="'.$status.'"]',
                $kartu
            );
            $this->assertNotNull($chip);
            $this->assertStringContainsString(LabelStatus::po($status)['label'], $this->teks($chip));
        }

        $lewat = $this->satu($xpath, './/a[@data-kartu-po="lewat_estimasi"]', $section);
        $this->assertNotNull($lewat);
        $this->assertSame(route('admin.purchase-order.index', ['lewat_estimasi' => 1]), $lewat->getAttribute('href'));
        $this->assertSame('1', $lewat->getAttribute('data-nilai'));
        $this->assertStringContainsString('min-h-[44px]', $lewat->getAttribute('class'));
        $this->assertStringContainsString('PO Melewati Estimasi', $this->teks($lewat));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="triangle-alert"]', $lewat));
    }

    public function test_ringkasan_po_tanpa_data_tetap_menampilkan_angka_nol(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-ringkasan-po]');
        $this->assertNotNull($section);

        foreach (array_keys(LabelStatus::PO) as $status) {
            $kartu = $this->satu($xpath, './/a[@data-kartu-po="'.$status.'"]', $section);
            $this->assertNotNull($kartu);
            $this->assertSame('0', $kartu->getAttribute('data-nilai'));
        }

        $lewat = $this->satu($xpath, './/a[@data-kartu-po="lewat_estimasi"]', $section);
        $this->assertNotNull($lewat);
        $this->assertSame('0', $lewat->getAttribute('data-nilai'));
    }

    public function test_ringkasan_keuangan_menghitung_pemasukan_pengeluaran_laba_kotor_dan_menaut_ke_laporan_terfilter(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        // Periode bawaan 30 hari: 17 Nov - 16 Des 2026.
        $this->bayar('INV-1', 200000, '2026-12-15 09:00:00');
        $this->bayar('INV-2', 100000, '2026-12-10 09:00:00');
        // Refund: uang masuk tetap dihitung pemasukan, koreksinya mengurangi laba.
        $this->bayar('INV-R', 50000, '2026-12-12 09:00:00', [
            'status' => 'dikembalikan',
            'dikembalikan_pada' => '2026-12-13 09:00:00',
            'jumlah_dikembalikan' => 50000,
        ]);
        // Di luar periode: tidak dihitung.
        $this->bayar('INV-X', 900000, '2026-11-10 09:00:00');
        // Pengeluaran dari PO selesai memakai jumlah aktual diterima.
        $this->poSelesai('PO-1', '2026-12-14', 3, 10000, $this->varian($this->produk(), 'TOTE-M', 10));

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $section = $this->satu($xpath, '//*[@data-ringkasan-keuangan]');
        $this->assertNotNull($section);

        $h2 = $this->satu($xpath, './/h2', $section);
        $this->assertNotNull($h2);
        $this->assertSame('Ringkasan Keuangan', $this->teks($h2));

        $tautanLaporan = route('admin.laporan-keuangan.index', [
            'dari' => '2026-11-17',
            'sampai' => '2026-12-16',
        ]);

        foreach ([
            'pemasukan' => ['350000', 'Rp 350.000', 'credit-card'],
            'pengeluaran' => ['30000', 'Rp 30.000', 'package'],
            'laba-kotor' => ['270000', 'Rp 270.000', 'chart-line'],
        ] as $kunci => [$nilai, $format, $ikon]) {
            $kartu = $this->satu($xpath, './/a[@data-kartu-keuangan="'.$kunci.'"]', $section);
            $this->assertNotNull($kartu, "Kartu keuangan {$kunci} tidak ada.");
            $this->assertSame($tautanLaporan, $kartu->getAttribute('href'));
            $this->assertSame($nilai, $kartu->getAttribute('data-nilai'));
            $this->assertStringContainsString($format, $this->teks($kartu));
            $this->assertStringContainsString('min-h-[44px]', $kartu->getAttribute('class'));
            $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="'.$ikon.'"]', $kartu));

            $this->get($kartu->getAttribute('href'))->assertOk();
        }

        // Pilihan periode dan form rentang tanggal tersedia di bagian keuangan.
        foreach (['hari_ini', '7_hari', '30_hari'] as $pilihan) {
            $tautan = $this->satu($xpath, './/a[@data-pilih-periode-keuangan="'.$pilihan.'"]', $section);
            $this->assertNotNull($tautan, "Pilihan periode {$pilihan} tidak ada.");
            $this->assertSame(
                route('admin.scm.dashboard', ['periode' => $pilihan]),
                $tautan->getAttribute('href')
            );
            $this->assertStringContainsString('min-h-[44px]', $tautan->getAttribute('class'));
        }
        $aktif = $this->satu($xpath, './/a[@data-pilih-periode-keuangan="30_hari"]', $section);
        $this->assertNotNull($aktif);
        $this->assertSame('true', $aktif->getAttribute('aria-current'));

        $form = $this->satu($xpath, './/form[@data-form-periode-keuangan]', $section);
        $this->assertNotNull($form);
        $this->assertSame(route('admin.scm.dashboard'), $form->getAttribute('action'));
        $this->assertSame('get', strtolower($form->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@name="periode"][@value="rentang"]', $form));
        $this->assertSame('2026-11-17', $this->satu($xpath, './/input[@name="dari"]', $form)?->getAttribute('value'));
        $this->assertSame('2026-12-16', $this->satu($xpath, './/input[@name="sampai"]', $form)?->getAttribute('value'));
    }

    public function test_pemilih_periode_keuangan_menyaring_hari_ini_7_hari_dan_rentang_tanggal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $varian = $this->varian($this->produk(), 'TOTE-M', 10);

        $this->bayar('INV-HARI', 100000, '2026-12-16 08:00:00');
        $this->bayar('INV-7HARI', 200000, '2026-12-12 08:00:00');
        $this->bayar('INV-30HARI', 400000, '2026-12-05 08:00:00');
        $this->bayar('INV-LEBIH', 800000, '2026-11-16 23:59:00');
        $this->poSelesai('PO-HARI', '2026-12-16', 3, 1000, $varian);
        $this->poSelesai('PO-7HARI', '2026-12-12', 2, 1000, $varian);
        $this->poSelesai('PO-30HARI', '2026-12-05', 1, 1000, $varian);
        $this->poSelesai('PO-LEBIH', '2026-11-15', 9, 1000, $varian);

        $admin = $this->adminScm();

        // Bawaan 30 hari terakhir (17 Nov - 16 Des): 700.000 - 6.000 = 694.000.
        $response = $this->actingAs($admin)
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $this->assertSame('700000', $this->satu($xpath, '//a[@data-kartu-keuangan="pemasukan"]')?->getAttribute('data-nilai'));
        $this->assertSame('6000', $this->satu($xpath, '//a[@data-kartu-keuangan="pengeluaran"]')?->getAttribute('data-nilai'));
        $this->assertSame('694000', $this->satu($xpath, '//a[@data-kartu-keuangan="laba-kotor"]')?->getAttribute('data-nilai'));

        // Hari ini (16 Des): 100.000 - 3.000 = 97.000.
        $response = $this->actingAs($admin)->get('/admin/scm/dashboard?periode=hari_ini')->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertSame('100000', $this->satu($xpath, '//a[@data-kartu-keuangan="pemasukan"]')?->getAttribute('data-nilai'));
        $this->assertSame('3000', $this->satu($xpath, '//a[@data-kartu-keuangan="pengeluaran"]')?->getAttribute('data-nilai'));
        $this->assertSame('97000', $this->satu($xpath, '//a[@data-kartu-keuangan="laba-kotor"]')?->getAttribute('data-nilai'));
        $this->assertSame('true', $this->satu($xpath, '//a[@data-pilih-periode-keuangan="hari_ini"]')?->getAttribute('aria-current'));
        $this->assertSame(
            route('admin.laporan-keuangan.index', ['dari' => '2026-12-16', 'sampai' => '2026-12-16']),
            $this->satu($xpath, '//a[@data-kartu-keuangan="pemasukan"]')?->getAttribute('href')
        );

        // 7 hari terakhir (10-16 Des): 300.000 - 5.000 = 295.000.
        $response = $this->actingAs($admin)->get('/admin/scm/dashboard?periode=7_hari')->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertSame('300000', $this->satu($xpath, '//a[@data-kartu-keuangan="pemasukan"]')?->getAttribute('data-nilai'));
        $this->assertSame('5000', $this->satu($xpath, '//a[@data-kartu-keuangan="pengeluaran"]')?->getAttribute('data-nilai'));
        $this->assertSame('295000', $this->satu($xpath, '//a[@data-kartu-keuangan="laba-kotor"]')?->getAttribute('data-nilai'));
        $this->assertSame('true', $this->satu($xpath, '//a[@data-pilih-periode-keuangan="7_hari"]')?->getAttribute('aria-current'));

        // Rentang 5-12 Des: 600.000 - 3.000 = 597.000.
        $response = $this->actingAs($admin)
            ->get('/admin/scm/dashboard?periode=rentang&dari=2026-12-05&sampai=2026-12-12')
            ->assertOk()
            ->assertSee('Rentang Tanggal')
            ->assertSee('value="2026-12-05"', false)
            ->assertSee('value="2026-12-12"', false);
        $xpath = $this->xpath($response->getContent());
        $this->assertSame('600000', $this->satu($xpath, '//a[@data-kartu-keuangan="pemasukan"]')?->getAttribute('data-nilai'));
        $this->assertSame('3000', $this->satu($xpath, '//a[@data-kartu-keuangan="pengeluaran"]')?->getAttribute('data-nilai'));
        $this->assertSame('597000', $this->satu($xpath, '//a[@data-kartu-keuangan="laba-kotor"]')?->getAttribute('data-nilai'));
        $this->assertSame(
            route('admin.laporan-keuangan.index', ['dari' => '2026-12-05', 'sampai' => '2026-12-12']),
            $this->satu($xpath, '//a[@data-kartu-keuangan="pengeluaran"]')?->getAttribute('href')
        );

        // Kontrak JSON validasi periode tetap 422.
        $this->actingAs($admin)
            ->getJson('/admin/scm/dashboard?periode=tidak_dikenal')
            ->assertStatus(422)
            ->assertJsonValidationErrors('periode');

        $this->actingAs($admin)
            ->getJson('/admin/scm/dashboard?periode=rentang')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dari', 'sampai']);

        $this->actingAs($admin)
            ->getJson('/admin/scm/dashboard?periode=rentang&dari=2026-12-16&sampai=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sampai');
    }

    public function test_ringkasan_keuangan_kosong_tetap_menampilkan_angka_nol_dan_tautan_laporan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $section = $this->satu($xpath, '//*[@data-ringkasan-keuangan]');
        $this->assertNotNull($section);

        $tautanLaporan = route('admin.laporan-keuangan.index', [
            'dari' => '2026-11-17',
            'sampai' => '2026-12-16',
        ]);

        foreach (['pemasukan', 'pengeluaran', 'laba-kotor'] as $kunci) {
            $kartu = $this->satu($xpath, './/a[@data-kartu-keuangan="'.$kunci.'"]', $section);
            $this->assertNotNull($kartu);
            $this->assertSame('0', $kartu->getAttribute('data-nilai'));
            $this->assertSame($tautanLaporan, $kartu->getAttribute('href'));
            $this->assertStringContainsString('Rp 0', $this->teks($kartu));
        }
    }

    public function test_dashboard_scm_menyertakan_skeleton_dan_skrip_pemuatan_periode(): void
    {
        $html = $this->actingAs($this->adminScm())
            ->get('/admin/scm/dashboard?periode=7_hari')
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        $skeleton = $this->satu($xpath, '//*[@data-dashboard-scm-skeleton]');
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-skeleton-dashboard-scm]', $skeleton));
        $this->assertSame(3, $xpath->query('.//*[@data-skeleton-kartu-stok-scm]', $skeleton)->length);
        $this->assertSame(3, $xpath->query('.//*[@data-skeleton-kartu-keuangan-scm]', $skeleton)->length);

        $konten = $this->satu($xpath, '//*[@data-dashboard-scm-konten]');
        $this->assertNotNull($konten);
        $this->assertFalse($konten->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/form[@data-form-periode-keuangan]', $konten));

        $js = resource_path('js/dashboard-scm.js');
        $this->assertFileExists($js);
        $isi = file_get_contents($js);

        foreach ([
            'data-halaman-dashboard-scm',
            'data-dashboard-scm-skeleton',
            'data-dashboard-scm-konten',
            'data-pilih-periode-keuangan',
            'data-form-periode-keuangan',
            "removeAttribute('hidden')",
            "setAttribute('hidden'",
            'aria-busy',
            'kurangiGerakan',
            "addEventListener('pageshow'",
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $isi, "dashboard-scm.js harus memuat {$potongan}");
        }

        $this->assertStringContainsString(
            "import './dashboard-scm';",
            file_get_contents(resource_path('js/app.js')),
        );
    }
}
