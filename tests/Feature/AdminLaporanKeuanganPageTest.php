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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * S-ADM-S-04: sidebar Admin SCM dan halaman Laporan Keuangan.
 * FR-SCM-05 (UC-53): Admin SCM membuka halaman laporan keuangan untuk
 * melihat rekap pemasukan, pengeluaran, laba kotor, dan nilai persediaan.
 * Kontrak JSON lama dipertahankan lewat content negotiation.
 */
class AdminLaporanKeuanganPageTest extends TestCase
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

    private function varian(string $sku = 'TOTE-M', int $stokFisik = 10): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
            'sla_hari' => null,
        ]);

        return $produk->variants()->create([
            'sku' => $sku,
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $stokFisik,
            'stok_direservasi' => 0,
            'stok_minimum' => 0,
        ]);
    }

    private function poSelesai(
        string $nomor,
        string $tanggalTerima,
        int $diterima,
        int $hargaBeli,
        ?Variant $varian = null,
        string $namaDistributor = 'CV Kain Nusantara'
    ): void {
        $distributor = Distributor::create([
            'nama_toko' => $namaDistributor,
            'no_hp' => '0811',
        ]);

        $po = PurchaseOrder::create([
            'distributor_id' => $distributor->id,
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

    // ------------------------------------------------------------------
    // Layout, sidebar, dan kontrak JSON
    // ------------------------------------------------------------------

    public function test_halaman_laporan_keuangan_merender_layout_dan_sidebar_admin_scm(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan')
            ->assertOk()
            ->assertViewIs('scm.laporan.index')
            ->assertSee('data-halaman-laporan-keuangan', false)
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Admin SCM')
            ->assertSee('Navigasi Admin SCM', false)
            ->assertDontSee('Navigasi Admin Ecommerce', false);

        $xpath = $this->xpath($response->getContent());

        $sidebar = $this->satu($xpath, '//*[@data-admin-sidebar]');
        $this->assertNotNull($sidebar);

        $aktif = $this->satu($xpath, './/a[@aria-current="page"]', $sidebar);
        $this->assertNotNull($aktif);
        $this->assertSame('Laporan Keuangan', $aktif->getAttribute('aria-label'));
        $this->assertSame(route('admin.laporan-keuangan.index'), $aktif->getAttribute('href'));
        $this->assertStringContainsString('min-h-[44px]', $aktif->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="chart-line"]', $aktif));

        $dashboard = $this->satu($xpath, './/a[@aria-label="Dashboard SCM"]', $sidebar);
        $this->assertNotNull($dashboard);
        $this->assertSame(route('admin.scm.dashboard'), $dashboard->getAttribute('href'));
        $this->assertFalse($dashboard->hasAttribute('aria-current'));

        $drawer = $this->satu($xpath, '//*[@data-admin-drawer]');
        $this->assertNotNull($drawer);
        $aktifMobile = $this->satu($xpath, './/a[@aria-current="page"]', $drawer);
        $this->assertNotNull($aktifMobile);
        $this->assertSame('Laporan Keuangan', $this->teks($aktifMobile));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Laporan Keuangan', $this->teks($h1));

        $breadcrumb = $this->satu($xpath, '//nav[@aria-label="Breadcrumb"]');
        $this->assertNotNull($breadcrumb);
        $teksBreadcrumb = $this->teks($breadcrumb);
        $this->assertStringContainsString('Admin SCM', $teksBreadcrumb);
        $this->assertStringContainsString('Laporan Keuangan', $teksBreadcrumb);
    }

    public function test_kontrak_json_laporan_keuangan_tetap_utuh(): void
    {
        $this->actingAs($this->adminScm())
            ->getJson('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'periode' => ['dari', 'sampai'],
                    'pemasukan',
                    'total_pemasukan',
                    'koreksi',
                    'total_koreksi',
                    'pengeluaran',
                    'total_pengeluaran',
                    'laba_kotor',
                ],
            ]);
    }

    public function test_halaman_laporan_keuangan_hanya_admin_scm(): void
    {
        $this->get('/admin/laporan-keuangan')->assertRedirect(route('login'));

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/laporan-keuangan')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/laporan-keuangan')
            ->assertForbidden();
    }

    // ------------------------------------------------------------------
    // S-ADM-S-04 (2/5): isi halaman laporan
    // ------------------------------------------------------------------

    public function test_halaman_menampilkan_filter_kartu_ringkasan_tabel_dan_tautan_unduh(): void
    {
        $this->bayar('INV-1', 100000, '2026-12-01 09:00:00');
        $this->bayar('INV-2', 250000, '2026-12-03 14:00:00');
        // Refund yang dibayar di luar periode tetap menjadi koreksi di periode refund.
        $this->bayar('INV-R', 50000, '2026-11-20 10:00:00', [
            'status' => 'dikembalikan',
            'dikembalikan_pada' => '2026-12-04 10:00:00',
            'jumlah_dikembalikan' => 50000,
        ]);
        // Di luar periode: tidak boleh tampil.
        $this->bayar('INV-X', 999000, '2026-11-30 23:59:59');

        $this->poSelesai('PO-1', '2026-12-03', 3, 10000, $this->varian('TOTE-M', 10));

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertSee('data-halaman-laporan-keuangan', false)
            ->assertDontSee('Harga Beli Terakhir');

        $xpath = $this->xpath($response->getContent());

        // Filter tanggal CMP-02 dengan ikon calendar dan nilai periode terpilih.
        $form = $this->satu($xpath, '//form[@data-form-filter-laporan]');
        $this->assertNotNull($form);
        $this->assertSame(route('admin.laporan-keuangan.index'), $form->getAttribute('action'));
        $this->assertSame('get', strtolower($form->getAttribute('method')));

        $dari = $this->satu($xpath, './/input[@name="dari"]', $form);
        $sampai = $this->satu($xpath, './/input[@name="sampai"]', $form);
        $this->assertNotNull($dari);
        $this->assertNotNull($sampai);
        $this->assertSame('2026-12-01', $dari->getAttribute('value'));
        $this->assertSame('2026-12-31', $sampai->getAttribute('value'));
        $this->assertSame('date', $dari->getAttribute('type'));
        $this->assertSame('date', $sampai->getAttribute('type'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="calendar"]', $form));

        $periode = $this->satu($xpath, '//*[@data-periode-laporan]');
        $this->assertNotNull($periode);
        $this->assertStringContainsString('01/12/2026', $this->teks($periode));
        $this->assertStringContainsString('31/12/2026', $this->teks($periode));

        // Skeleton kartu ringkasan CMP-11 tersedia dalam keadaan tersembunyi.
        $skeleton = $this->satu($xpath, '//*[@data-laporan-skeleton]');
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));

        // Empat kartu ringkasan.
        $kartu = [
            'pemasukan' => 'Rp 350.000',
            'pengeluaran' => 'Rp 30.000',
            'laba-kotor' => 'Rp 270.000',
            'nilai-persediaan' => 'Rp 100.000',
        ];

        foreach ($kartu as $nama => $nilai) {
            $elemen = $this->satu($xpath, "//*[@data-kartu-laporan=\"{$nama}\"]");
            $this->assertNotNull($elemen, "Kartu ringkasan {$nama} tidak ada.");
            $this->assertStringContainsString($nilai, $this->teks($elemen));
        }

        // Tabel pemasukan: tanggal, nomor pesanan, nominal, dan total periode.
        $tabelPemasukan = $this->satu($xpath, '//table[@data-tabel-laporan="pemasukan"]');
        $this->assertNotNull($tabelPemasukan);
        $teksPemasukan = $this->teks($tabelPemasukan);
        $this->assertStringContainsString('INV-1', $teksPemasukan);
        $this->assertStringContainsString('INV-2', $teksPemasukan);
        $this->assertStringContainsString('01/12/2026 09:00', $teksPemasukan);
        $this->assertStringContainsString('03/12/2026 14:00', $teksPemasukan);
        $this->assertStringContainsString('Rp 100.000', $teksPemasukan);
        $this->assertStringContainsString('Rp 250.000', $teksPemasukan);
        $this->assertStringContainsString('Rp 350.000', $teksPemasukan);
        $this->assertStringNotContainsString('INV-X', $teksPemasukan);

        // Tabel pengeluaran: tanggal, nomor PO, distributor, nominal, dan total.
        $tabelPengeluaran = $this->satu($xpath, '//table[@data-tabel-laporan="pengeluaran"]');
        $this->assertNotNull($tabelPengeluaran);
        $teksPengeluaran = $this->teks($tabelPengeluaran);
        $this->assertStringContainsString('PO-1', $teksPengeluaran);
        $this->assertStringContainsString('CV Kain Nusantara', $teksPengeluaran);
        $this->assertStringContainsString('03/12/2026', $teksPengeluaran);
        $this->assertStringContainsString('Rp 30.000', $teksPengeluaran);

        // Tabel koreksi refund tampil negatif.
        $tabelKoreksi = $this->satu($xpath, '//table[@data-tabel-laporan="koreksi"]');
        $this->assertNotNull($tabelKoreksi);
        $teksKoreksi = $this->teks($tabelKoreksi);
        $this->assertStringContainsString('INV-R', $teksKoreksi);
        $this->assertStringContainsString('04/12/2026 10:00', $teksKoreksi);
        $this->assertStringContainsString('-Rp 50.000', $teksKoreksi);

        // Tidak ada empty state karena ada transaksi.
        $this->assertNull($this->satu($xpath, '//*[@data-laporan-kosong]'));

        // Tombol unduh PDF dan CSV membawa periode terpilih.
        $unduhPdf = $this->satu($xpath, '//a[@data-unduh-laporan="pdf"]');
        $this->assertNotNull($unduhPdf);
        $this->assertSame(
            route('admin.laporan-keuangan.ekspor', [
                'format' => 'pdf',
                'dari' => '2026-12-01',
                'sampai' => '2026-12-31',
            ]),
            $unduhPdf->getAttribute('href')
        );
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="download"]', $unduhPdf));
        $this->assertStringContainsString('min-h-[44px]', $unduhPdf->getAttribute('class'));

        $unduhCsv = $this->satu($xpath, '//a[@data-unduh-laporan="csv"]');
        $this->assertNotNull($unduhCsv);
        $this->assertSame(
            route('admin.laporan-keuangan.ekspor', [
                'format' => 'csv',
                'dari' => '2026-12-01',
                'sampai' => '2026-12-31',
            ]),
            $unduhCsv->getAttribute('href')
        );
    }

    public function test_periode_kosong_menampilkan_empty_state_dan_nilai_nol(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-laporan-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Tidak ada transaksi pada periode ini', $this->teks($kosong));

        foreach (['pemasukan', 'pengeluaran', 'laba-kotor', 'nilai-persediaan'] as $nama) {
            $elemen = $this->satu($xpath, "//*[@data-kartu-laporan=\"{$nama}\"]");
            $this->assertNotNull($elemen, "Kartu ringkasan {$nama} tidak ada.");
            $this->assertStringContainsString('Rp 0', $this->teks($elemen));
        }

        $this->assertNull($this->satu($xpath, '//table[@data-tabel-laporan]'));
    }

    public function test_filter_rentang_tanggal_membatasi_data_dan_tautan_unduh(): void
    {
        $this->bayar('INV-NOV', 500000, '2026-11-30 23:00:00');
        $this->bayar('INV-DES', 100000, '2026-12-01 09:00:00');

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/laporan-keuangan?dari=2026-11-01&sampai=2026-11-30')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $dari = $this->satu($xpath, '//form[@data-form-filter-laporan]//input[@name="dari"]');
        $sampai = $this->satu($xpath, '//form[@data-form-filter-laporan]//input[@name="sampai"]');
        $this->assertSame('2026-11-01', $dari?->getAttribute('value'));
        $this->assertSame('2026-11-30', $sampai?->getAttribute('value'));

        $kartuPemasukan = $this->satu($xpath, '//*[@data-kartu-laporan="pemasukan"]');
        $this->assertNotNull($kartuPemasukan);
        $this->assertStringContainsString('Rp 500.000', $this->teks($kartuPemasukan));

        $tabelPemasukan = $this->satu($xpath, '//table[@data-tabel-laporan="pemasukan"]');
        $this->assertNotNull($tabelPemasukan);
        $teksPemasukan = $this->teks($tabelPemasukan);
        $this->assertStringContainsString('INV-NOV', $teksPemasukan);
        $this->assertStringNotContainsString('INV-DES', $teksPemasukan);

        $unduhPdf = $this->satu($xpath, '//a[@data-unduh-laporan="pdf"]');
        $this->assertNotNull($unduhPdf);
        $this->assertSame(
            route('admin.laporan-keuangan.ekspor', [
                'format' => 'pdf',
                'dari' => '2026-11-01',
                'sampai' => '2026-11-30',
            ]),
            $unduhPdf->getAttribute('href')
        );
    }

    // ------------------------------------------------------------------
    // S-ADM-S-04 (3/5): validasi rentang tanggal di browser dan JSON
    // ------------------------------------------------------------------

    public function test_validasi_tanggal_di_browser_redirect_dengan_pesan_field_dan_nilai_lama(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));
        $admin = $this->adminScm();

        // Format tanggal tidak valid -> kembali ke formulir dengan pesan field.
        $response = $this->followingRedirects()
            ->actingAs($admin)
            ->from('/admin/laporan-keuangan')
            ->get('/admin/laporan-keuangan?dari=bukan-tanggal')
            ->assertOk()
            ->assertViewIs('scm.laporan.index');

        $xpath = $this->xpath($response->getContent());

        $galatDari = $this->satu($xpath, '//*[@data-field-error="dari"]');
        $this->assertNotNull($galatDari);
        $this->assertStringContainsString('Tanggal awal harus berupa tanggal yang valid', $this->teks($galatDari));

        $inputDari = $this->satu($xpath, '//form[@data-form-filter-laporan]//input[@name="dari"]');
        $this->assertNotNull($inputDari);
        $this->assertSame('true', $inputDari->getAttribute('aria-invalid'));
        $this->assertSame('laporan-dari-error', $inputDari->getAttribute('aria-describedby'));
        $this->assertSame('bukan-tanggal', $inputDari->getAttribute('value'));
        $this->assertStringContainsString('border-danger', $inputDari->getAttribute('class'));

        $this->assertNull($this->satu($xpath, '//*[@data-field-error="sampai"]'));

        // Rentang terbalik -> pesan di field sampai dan kedua nilai lama dipertahankan.
        $response = $this->followingRedirects()
            ->actingAs($admin)
            ->from('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->get('/admin/laporan-keuangan?dari=2026-12-31&sampai=2026-12-01')
            ->assertOk()
            ->assertViewIs('scm.laporan.index');

        $xpath = $this->xpath($response->getContent());

        $galatSampai = $this->satu($xpath, '//*[@data-field-error="sampai"]');
        $this->assertNotNull($galatSampai);
        $this->assertStringContainsString('Tanggal akhir tidak boleh sebelum tanggal awal', $this->teks($galatSampai));

        $inputSampai = $this->satu($xpath, '//form[@data-form-filter-laporan]//input[@name="sampai"]');
        $this->assertNotNull($inputSampai);
        $this->assertSame('true', $inputSampai->getAttribute('aria-invalid'));
        $this->assertSame('laporan-sampai-error', $inputSampai->getAttribute('aria-describedby'));
        $this->assertSame('2026-12-01', $inputSampai->getAttribute('value'));
        $this->assertStringContainsString('border-danger', $inputSampai->getAttribute('class'));

        $inputDari = $this->satu($xpath, '//form[@data-form-filter-laporan]//input[@name="dari"]');
        $this->assertNotNull($inputDari);
        $this->assertSame('2026-12-31', $inputDari->getAttribute('value'));
        $this->assertFalse($inputDari->hasAttribute('aria-invalid'));
        $this->assertNull($this->satu($xpath, '//*[@data-field-error="dari"]'));

        // Tanpa parameter dari, default awal bulan (1 Des 2026) > sampai -> tetap redirect, bukan JSON.
        $response = $this->followingRedirects()
            ->actingAs($admin)
            ->from('/admin/laporan-keuangan')
            ->get('/admin/laporan-keuangan?sampai=2026-11-01')
            ->assertOk()
            ->assertViewIs('scm.laporan.index');

        $xpath = $this->xpath($response->getContent());
        $galatSampai = $this->satu($xpath, '//*[@data-field-error="sampai"]');
        $this->assertNotNull($galatSampai);
        $this->assertStringContainsString('Tanggal akhir tidak boleh sebelum tanggal awal', $this->teks($galatSampai));
    }

    public function test_kontrak_json_validasi_tetap_422(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));
        $admin = $this->adminScm();

        $this->actingAs($admin)
            ->getJson('/admin/laporan-keuangan?dari=bukan-tanggal')
            ->assertStatus(422)
            ->assertJsonValidationErrors('dari');

        $this->actingAs($admin)
            ->getJson('/admin/laporan-keuangan?dari=2026-12-31&sampai=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sampai')
            ->assertJsonPath('errors.sampai.0', 'Tanggal akhir tidak boleh sebelum tanggal awal');

        // Jalur buatan controller (default awal bulan > sampai) tetap berbentuk JSON lama.
        $this->actingAs($admin)
            ->getJson('/admin/laporan-keuangan?sampai=2026-11-01')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Rentang tanggal tidak valid')
            ->assertJsonPath('errors.sampai.0', 'Tanggal akhir tidak boleh sebelum tanggal awal');
    }

    // ------------------------------------------------------------------
    // S-ADM-S-04 (4/5): template PDF + integrasi tautan unduh halaman
    // ------------------------------------------------------------------

    public function test_template_pdf_menampilkan_nilai_persediaan(): void
    {
        $rekap = [
            'periode' => ['dari' => '2026-12-01', 'sampai' => '2026-12-31'],
            'pemasukan' => [],
            'total_pemasukan' => 0,
            'koreksi' => [],
            'total_koreksi' => 0,
            'pengeluaran' => [],
            'total_pengeluaran' => 0,
            'laba_kotor' => 0,
        ];

        $html = view('laporan.keuangan-pdf', [
            'rekap' => $rekap,
            'judul' => 'laporan-keuangan-2026-12-01_sd_2026-12-31',
            'nilaiPersediaan' => 125000,
        ])->render();

        $this->assertStringContainsString('Nilai Persediaan', $html);
        $this->assertStringContainsString('Rp 125.000', $html);
    }

    public function test_tautan_unduh_dari_halaman_menghasilkan_berkas_sesuai_periode_terpilih(): void
    {
        $this->bayar('INV-1', 200000, '2026-12-02 10:00:00');
        $this->bayar('INV-NOV', 999000, '2026-11-30 10:00:00');
        $this->poSelesai('PO-1', '2026-12-03', 3, 10000, $this->varian('TOTE-M', 10));

        $admin = $this->adminScm();

        $halaman = $this->actingAs($admin)
            ->get('/admin/laporan-keuangan?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk();

        $xpath = $this->xpath($halaman->getContent());
        $hrefPdf = $this->satu($xpath, '//a[@data-unduh-laporan="pdf"]')?->getAttribute('href');
        $hrefCsv = $this->satu($xpath, '//a[@data-unduh-laporan="csv"]')?->getAttribute('href');
        $this->assertNotNull($hrefPdf);
        $this->assertNotNull($hrefCsv);

        // Data yang dikirim controller ke template PDF ikut membawa nilai persediaan.
        $dataPdf = null;
        View::composer('laporan.keuangan-pdf', function ($view) use (&$dataPdf): void {
            $dataPdf = $view->getData();
        });

        $pdf = $this->actingAs($admin)->get($hrefPdf)->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringContainsString(
            'attachment; filename=laporan-keuangan-2026-12-01_sd_2026-12-31.pdf',
            $pdf->headers->get('content-disposition')
        );
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertNotNull($dataPdf);
        $this->assertSame(100000, $dataPdf['nilaiPersediaan']);
        $this->assertSame(200000, $dataPdf['rekap']['total_pemasukan']);
        $this->assertSame(30000, $dataPdf['rekap']['total_pengeluaran']);
        $this->assertSame(170000, $dataPdf['rekap']['laba_kotor']);

        // Tautan CSV dari halaman mengunduh berkas periode yang sama.
        $csv = $this->actingAs($admin)->get($hrefCsv)->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));
        $this->assertStringContainsString(
            'attachment; filename=laporan-keuangan-2026-12-01_sd_2026-12-31.csv',
            $csv->headers->get('content-disposition')
        );
        $isi = $csv->getContent();
        $this->assertStringContainsString('Periode;01/12/2026 - 31/12/2026', $isi);
        $this->assertStringContainsString('INV-1', $isi);
        $this->assertStringContainsString('PO-1;CV Kain Nusantara;30000', $isi);
        $this->assertStringNotContainsString('INV-NOV', $isi);
    }
}
