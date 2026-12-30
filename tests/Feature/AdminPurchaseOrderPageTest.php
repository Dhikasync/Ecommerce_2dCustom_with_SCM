<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-ADM-S-03 (1/6): sidebar Admin SCM dan halaman Daftar Purchase Order.
 * FR-SCM-03 #1 (UC-49): Admin SCM melihat daftar PO berisi Nomor PO,
 * Distributor, Total, Status, Tanggal, dan Aksi (CMP-14). Kontrak JSON
 * dipertahankan lewat content negotiation.
 */
class AdminPurchaseOrderPageTest extends TestCase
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

    private function distributor(string $nama = 'CV Kain Nusantara', string $noHp = '081234567890'): Distributor
    {
        return Distributor::create([
            'nama_toko' => $nama,
            'no_hp' => $noHp,
        ]);
    }

    /** @param array<string, mixed> $atribut */
    private function po(Distributor $distributor, array $atribut = []): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => $atribut['nomor_po'] ?? 'PO-20260105-ABCDEFGH',
            'status' => $atribut['status'] ?? 'dibuat',
            'total_biaya' => $atribut['total_biaya'] ?? 150000,
            'estimasi_tanggal_kirim' => $atribut['estimasi_tanggal_kirim'] ?? null,
            'catatan' => $atribut['catatan'] ?? null,
            'alasan_pembatalan' => $atribut['alasan_pembatalan'] ?? null,
        ]);

        if (isset($atribut['dibuat_pada'])) {
            $po->forceFill(['created_at' => $atribut['dibuat_pada']])->saveQuietly();
        }

        return $po;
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

    public function test_daftar_po_merender_layout_dan_sidebar_admin_scm(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order')
            ->assertOk()
            ->assertViewIs('scm.po.index')
            ->assertSee('data-halaman-po', false)
            ->assertSee('data-admin-layout', false)
            ->assertSee('Admin SCM')
            ->assertSee('Navigasi Admin SCM', false)
            ->assertDontSee('Navigasi Admin Ecommerce', false);

        $xpath = $this->xpath($response->getContent());

        $sidebar = $this->satu($xpath, '//*[@data-admin-sidebar]');
        $this->assertNotNull($sidebar);

        $aktif = $this->satu($xpath, './/a[@aria-current="page"]', $sidebar);
        $this->assertNotNull($aktif);
        $this->assertSame('Purchase Order (PO)', $aktif->getAttribute('aria-label'));
        $this->assertSame(route('admin.purchase-order.index'), $aktif->getAttribute('href'));
        $this->assertStringContainsString('min-h-[44px]', $aktif->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="file-text"]', $aktif));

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

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Purchase Order', $this->teks($h1));

        $breadcrumb = $this->satu($xpath, '//nav[@aria-label="Breadcrumb"]');
        $this->assertNotNull($breadcrumb);
        $this->assertStringContainsString('Purchase Order', $this->teks($breadcrumb));
    }

    // ------------------------------------------------------------------
    // Tabel daftar PO (CMP-14)
    // ------------------------------------------------------------------

    public function test_daftar_po_menampilkan_tabel_kolom_dan_chip_status(): void
    {
        $distributor = $this->distributor('CV Kain Nusantara');
        $waktu = Carbon::parse('2026-01-05 10:30:00', 'Asia/Jakarta');

        $dibuat = $this->po($distributor, [
            'nomor_po' => 'PO-20260105-DIBUAT01',
            'status' => 'dibuat',
            'total_biaya' => 150000,
            'dibuat_pada' => $waktu->copy()->subMinutes(4),
        ]);
        $dikirim = $this->po($distributor, [
            'nomor_po' => 'PO-20260105-DIKIRIM1',
            'status' => 'dikirim',
            'total_biaya' => 125000,
            'dibuat_pada' => $waktu->copy()->subMinutes(3),
        ]);
        $diproses = $this->po($distributor, [
            'nomor_po' => 'PO-20260105-PROSES01',
            'status' => 'diproses_distributor',
            'total_biaya' => 200000,
            'dibuat_pada' => $waktu->copy()->subMinutes(2),
        ]);
        $selesai = $this->po($distributor, [
            'nomor_po' => 'PO-20260105-SELESAI1',
            'status' => 'selesai',
            'total_biaya' => 175000,
            'dibuat_pada' => $waktu,
        ]);
        $dibatalkan = $this->po($distributor, [
            'nomor_po' => 'PO-20260105-BATAL001',
            'status' => 'dibatalkan',
            'total_biaya' => 90000,
            'alasan_pembatalan' => 'Distributor kehabisan bahan',
            'dibuat_pada' => $waktu->copy()->subMinutes(5),
        ]);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $tabel = $this->satu($xpath, '//table[@data-tabel-po]');
        $this->assertNotNull($tabel);

        $kolom = [];
        foreach ($xpath->query('.//thead//th', $tabel) as $th) {
            $kolom[] = $this->teks($th);
        }
        $this->assertSame(['Nomor PO', 'Distributor', 'Total', 'Status', 'Tanggal', 'Aksi'], $kolom);

        $harapan = [
            [$dibuat, 'Dibuat', 'clock', '05/01/2026 10:26 WIB', 'Rp150.000'],
            [$dikirim, 'Dikirim', 'send', '05/01/2026 10:27 WIB', 'Rp125.000'],
            [$diproses, 'Diproses Distributor', 'package', '05/01/2026 10:28 WIB', 'Rp200.000'],
            [$selesai, 'Selesai', 'circle-check', '05/01/2026 10:30 WIB', 'Rp175.000'],
            [$dibatalkan, 'Dibatalkan', 'x', '05/01/2026 10:25 WIB', 'Rp90.000'],
        ];

        foreach ($harapan as [$po, $label, $ikon, $tanggal, $total]) {
            $baris = $this->satu($xpath, ".//tr[@data-baris-po=\"{$po->id}\"]", $tabel);
            $this->assertNotNull($baris, "Baris PO {$po->nomor_po} tidak ditemukan.");
            $this->assertSame($po->status, $baris->getAttribute('data-po-status'));
            $this->assertSame($po->nomor_po, $baris->getAttribute('data-nomor-po'));

            $teksBaris = $this->teks($baris);
            $this->assertStringContainsString($po->nomor_po, $teksBaris);
            $this->assertStringContainsString($distributor->nama_toko, $teksBaris);
            $this->assertStringContainsString($total, $teksBaris);
            $this->assertStringContainsString($tanggal, $teksBaris);

            $chip = $this->satu($xpath, './/*[@data-status-chip]', $baris);
            $this->assertNotNull($chip, "Chip status PO {$po->nomor_po} tidak ditemukan.");
            $this->assertSame('po', $chip->getAttribute('data-domain'));
            $this->assertSame($po->status, $chip->getAttribute('data-status'));
            $this->assertStringContainsString($label, $this->teks($chip));
            $this->assertNotNull($this->satu($xpath, ".//i[@data-lucide=\"{$ikon}\"]", $chip));

            $detail = $this->satu($xpath, ".//a[@data-detail-po=\"{$po->id}\"]", $baris);
            $this->assertNotNull($detail);
            $this->assertSame(route('admin.purchase-order.detail', $po->id), $detail->getAttribute('href'));
            $this->assertSame("Lihat detail PO {$po->nomor_po}", $detail->getAttribute('aria-label'));
            $this->assertStringContainsString('min-h-[44px]', $detail->getAttribute('class'));
            $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="eye"]', $detail));
        }
    }

    public function test_daftar_po_kosong_menampilkan_empty_state(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-po-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada Purchase Order', $this->teks($kosong));
        $this->assertStringContainsString(
            'Purchase Order yang dibuat untuk restock akan muncul di sini.',
            $this->teks($kosong)
        );
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-po]'));
        $this->assertNull($this->satu($xpath, '//*[@data-po-skeleton]'));
    }

    public function test_daftar_po_menampilkan_skeleton_dan_urutan_terbaru_di_atas(): void
    {
        $distributor = $this->distributor();
        $sama = Carbon::parse('2026-01-05 09:00:00', 'Asia/Jakarta');

        $lama = $this->po($distributor, [
            'nomor_po' => 'PO-LAMA-0001',
            'dibuat_pada' => $sama->copy()->subDay(),
        ]);
        $seriPertama = $this->po($distributor, [
            'nomor_po' => 'PO-SERI-0001',
            'dibuat_pada' => $sama,
        ]);
        $seriKedua = $this->po($distributor, [
            'nomor_po' => 'PO-SERI-0002',
            'dibuat_pada' => $sama,
        ]);
        $terbaru = $this->po($distributor, [
            'nomor_po' => 'PO-BARU-0001',
            'dibuat_pada' => $sama->copy()->addHour(),
        ]);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $skeleton = $this->satu($xpath, '//*[@data-po-skeleton]');
        $this->assertNotNull($skeleton);
        $this->assertNotNull($skeleton->getAttribute('hidden'));
        $statusSkeleton = $this->satu($xpath, './/*[@data-skeleton-tabel]', $skeleton);
        $this->assertNotNull($statusSkeleton);
        $this->assertSame('Memuat daftar purchase order', $statusSkeleton->getAttribute('aria-label'));

        $region = $this->satu($xpath, '//*[@data-tabel-po-wrapper]//*[@role="region"]');
        $this->assertNotNull($region);
        $this->assertSame('Tabel purchase order', $region->getAttribute('aria-label'));
        $this->assertSame('0', $region->getAttribute('tabindex'));
        $this->assertStringContainsString('overflow-x-auto', $region->getAttribute('class'));

        $urutan = [];
        foreach ($xpath->query('//tr[@data-baris-po]') as $baris) {
            $urutan[] = $baris->getAttribute('data-baris-po');
        }

        $this->assertSame(
            [(string) $terbaru->id, (string) $seriKedua->id, (string) $seriPertama->id, (string) $lama->id],
            $urutan
        );
    }

    // ------------------------------------------------------------------
    // Kontrak JSON & hak akses
    // ------------------------------------------------------------------

    public function test_daftar_po_json_mengembalikan_data_ringkas(): void
    {
        $distributor = $this->distributor('CV Kain Nusantara', '081234567890');
        $waktu = Carbon::parse('2026-01-05 10:30:00', 'Asia/Jakarta');

        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20260105-JSON0001',
            'status' => 'diproses_distributor',
            'total_biaya' => 150000,
            'estimasi_tanggal_kirim' => '2026-01-10',
            'catatan' => 'Restock mingguan',
            'dibuat_pada' => $waktu,
        ]);

        $po->purchaseOrderItems()->createMany([
            [
                'variant_id' => null,
                'nama_produk' => 'Tote Bag',
                'nama_varian' => 'M / Hitam',
                'sku' => 'TOTE-M-HITAM',
                'quantity' => 10,
                'harga_beli' => 10000,
            ],
            [
                'variant_id' => null,
                'nama_produk' => 'Tote Bag',
                'nama_varian' => 'L / Hitam',
                'sku' => 'TOTE-L-HITAM',
                'quantity' => 5,
                'harga_beli' => 10000,
            ],
        ]);

        $response = $this->actingAs($this->adminScm())
            ->getJson('/admin/purchase-order')
            ->assertOk()
            ->assertHeader('content-type', 'application/json');

        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertSame($po->id, $data[0]['id']);
        $this->assertSame('PO-20260105-JSON0001', $data[0]['nomor_po']);
        $this->assertSame('diproses_distributor', $data[0]['status']);
        $this->assertSame(150000, $data[0]['total_biaya']);
        $this->assertSame('Restock mingguan', $data[0]['catatan']);
        $this->assertSame('2026-01-10', $data[0]['estimasi_tanggal_kirim']);
        $this->assertSame($waktu->toIso8601String(), $data[0]['dibuat_pada']);
        $this->assertSame(2, $data[0]['jumlah_item']);
        $this->assertSame([
            'id' => $distributor->id,
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
        ], $data[0]['distributor']);
    }

    public function test_daftar_po_bisa_disaring_status_dan_lewat_estimasi_untuk_tautan_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15 10:00:00', 'Asia/Jakarta'));
        $distributor = $this->distributor();
        $admin = $this->adminScm();

        $dibuat = $this->po($distributor, ['nomor_po' => 'PO-DIBUAT-1', 'status' => 'dibuat']);
        $prosesLewat = $this->po($distributor, [
            'nomor_po' => 'PO-PROSES-LEWAT',
            'status' => 'diproses_distributor',
            'estimasi_tanggal_kirim' => '2026-01-14',
        ]);
        $this->po($distributor, [
            'nomor_po' => 'PO-PROSES-TEPAT',
            'status' => 'diproses_distributor',
            'estimasi_tanggal_kirim' => '2026-01-15',
        ]);
        $selesai = $this->po($distributor, [
            'nomor_po' => 'PO-SELESAI-1',
            'status' => 'selesai',
            'estimasi_tanggal_kirim' => '2026-01-10',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/purchase-order?status=dibuat')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $filter = $this->satu($xpath, '//*[@data-filter-po]');
        $this->assertNotNull($filter);
        $this->assertSame('dibuat', $filter->getAttribute('data-filter-po-aktif'));

        $aktif = $this->satu($xpath, './/a[@aria-current="true"]', $filter);
        $this->assertNotNull($aktif);
        $this->assertSame('Dibuat', $this->teks($aktif));
        $this->assertSame(route('admin.purchase-order.index', ['status' => 'dibuat']), $aktif->getAttribute('href'));

        $baris = $xpath->query('//tr[@data-baris-po]');
        $this->assertSame(1, $baris->length);
        $this->assertSame((string) $dibuat->id, $baris->item(0)->getAttribute('data-baris-po'));

        $responseLewat = $this->actingAs($admin)
            ->get('/admin/purchase-order?lewat_estimasi=1')
            ->assertOk();

        $xpathLewat = $this->xpath($responseLewat->getContent());
        $filterLewat = $this->satu($xpathLewat, '//*[@data-filter-po]');
        $this->assertNotNull($filterLewat);
        $this->assertSame('lewat_estimasi', $filterLewat->getAttribute('data-filter-po-aktif'));

        $aktifLewat = $this->satu($xpathLewat, './/a[@aria-current="true"]', $filterLewat);
        $this->assertNotNull($aktifLewat);
        $this->assertSame('Melewati Estimasi', $this->teks($aktifLewat));
        $this->assertSame(
            route('admin.purchase-order.index', ['lewat_estimasi' => 1]),
            $aktifLewat->getAttribute('href')
        );

        $barisLewat = $xpathLewat->query('//tr[@data-baris-po]');
        $this->assertSame(1, $barisLewat->length);
        $this->assertSame((string) $prosesLewat->id, $barisLewat->item(0)->getAttribute('data-baris-po'));
        $this->assertSame('true', $barisLewat->item(0)->getAttribute('data-po-lewat-estimasi'));
        $this->assertStringContainsString('Melewati Estimasi', $this->teks($barisLewat->item(0)));

        $this->getJson('/admin/purchase-order?status=selesai')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $selesai->id)
            ->assertJsonPath('data.0.status', 'selesai');

        $this->getJson('/admin/purchase-order?lewat_estimasi=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $prosesLewat->id);

        $this->getJson('/admin/purchase-order?status=tidak_valid')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->getJson('/admin/purchase-order?lewat_estimasi=bukan')
            ->assertStatus(422)
            ->assertJsonValidationErrors('lewat_estimasi');
    }

    public function test_filter_po_tanpa_hasil_menampilkan_pesan_tanpa_tabel(): void
    {
        $this->po($this->distributor(), ['nomor_po' => 'PO-DIBUAT-1', 'status' => 'dibuat']);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order?status=dibatalkan')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-po-filter-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Tidak ada Purchase Order berstatus Dibatalkan', $this->teks($kosong));
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-po]'));
        $this->assertNull($this->satu($xpath, '//*[@data-po-kosong]'));
    }

    public function test_daftar_po_hanya_admin_scm(): void
    {
        $this->get('/admin/purchase-order')->assertRedirect(route('login'));

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/purchase-order')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/purchase-order')
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order')
            ->assertOk();
    }
}
