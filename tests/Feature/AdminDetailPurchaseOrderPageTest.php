<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-ADM-S-03 (4/6): halaman Detail PO dan aksi status.
 * FR-SCM-03 #2/#3/#6 (UC-49, UC-51) dan FR-SCM-04 #1/#3/#4 (UC-52):
 * Admin SCM melihat info PO, item, barang masuk, catatan, lalu mengirim
 * ringkasan WhatsApp manual, mencatat konfirmasi distributor, menambah catatan
 * histori, dan membatalkan PO. Kontrak JSON lama tetap utuh.
 */
class AdminDetailPurchaseOrderPageTest extends TestCase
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
            'nomor_po' => $atribut['nomor_po'] ?? 'PO-20261206-ABCDEFGH',
            'status' => $atribut['status'] ?? 'dikirim',
            'total_biaya' => $atribut['total_biaya'] ?? 80000,
            'estimasi_tanggal_kirim' => $atribut['estimasi_tanggal_kirim'] ?? null,
            'catatan' => $atribut['catatan'] ?? null,
            'alasan_pembatalan' => $atribut['alasan_pembatalan'] ?? null,
        ]);

        if (isset($atribut['dibuat_pada'])) {
            $po->forceFill(['created_at' => $atribut['dibuat_pada']])->saveQuietly();
        }

        return $po;
    }

    private function item(
        PurchaseOrder $po,
        string $sku = 'TOTE-M',
        string $namaVarian = 'M',
        int $quantity = 5,
        int $hargaBeli = 10000,
        string $namaProduk = 'Tote Bag',
    ): PurchaseOrderItem {
        return $po->purchaseOrderItems()->create([
            'variant_id' => null,
            'nama_produk' => $namaProduk,
            'nama_varian' => $namaVarian,
            'sku' => $sku,
            'quantity' => $quantity,
            'harga_beli' => $hargaBeli,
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

    private function assertGalatTerlihat(\DOMXPath $xpath, string $kunci, string $pesan, ?\DOMNode $konteks = null): void
    {
        $galat = $this->satu($xpath, './/*[@data-galat-po="'.$kunci.'"]', $konteks);

        if ($galat === null) {
            $galat = $this->satu($xpath, '//*[@data-galat-po="'.$kunci.'"]');
        }

        $this->assertNotNull($galat, "Galat {$kunci} tidak ditemukan.");
        $this->assertFalse($galat->hasAttribute('hidden'), "Galat {$kunci} seharusnya terlihat.");
        $this->assertStringContainsString($pesan, $this->teks($galat));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galat));
    }

    // ------------------------------------------------------------------
    // Halaman Detail PO
    // ------------------------------------------------------------------

    public function test_halaman_detail_po_merender_info_item_barang_masuk_dan_modal_aksi(): void
    {
        $waktu = Carbon::parse('2026-12-06 10:30:00', 'Asia/Jakarta');
        $distributor = $this->distributor('CV Kain Nusantara', '081234567890');
        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-DETAIL01',
            'status' => 'dikirim',
            'total_biaya' => 80000,
            'estimasi_tanggal_kirim' => '2026-12-10',
            'catatan' => "Restock mingguan\n[06/12/2026 11.00 WIB] Harga turun Rp500 per unit",
            'dibuat_pada' => $waktu,
        ]);

        $m = $this->item($po, 'TOTE-M', 'M', 5, 10000);
        $l = $this->item($po, 'TOTE-L', 'L', 3, 10000);

        $m->goodsReceipts()->create([
            'jumlah_diterima' => 5,
            'tanggal_terima' => '2026-12-08',
            'catatan_selisih' => null,
        ]);
        $l->goodsReceipts()->create([
            'jumlah_diterima' => 2,
            'tanggal_terima' => '2026-12-08',
            'catatan_selisih' => 'Kurang 1, dikirim menyusul',
        ]);

        $response = $this->actingAs($this->adminScm())
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk()
            ->assertViewIs('scm.po.show')
            ->assertSee('data-halaman-po-detail', false)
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

        $breadcrumb = $this->satu($xpath, '//nav[@aria-label="Breadcrumb"]');
        $this->assertNotNull($breadcrumb);
        $this->assertStringContainsString('Detail Purchase Order', $this->teks($breadcrumb));

        $kembali = $this->satu($xpath, '//a[@data-po-kembali]');
        $this->assertNotNull($kembali);
        $this->assertSame(route('admin.purchase-order.index'), $kembali->getAttribute('href'));
        $this->assertStringContainsString('Kembali ke Purchase Order', $this->teks($kembali));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="arrow-left"]', $kembali));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('PO-20261206-DETAIL01', $this->teks($h1));

        $chip = $this->satu($xpath, '//*[@data-halaman-po-detail]//*[@data-status-chip]');
        $this->assertNotNull($chip);
        $this->assertSame('po', $chip->getAttribute('data-domain'));
        $this->assertSame('dikirim', $chip->getAttribute('data-status'));
        $this->assertStringContainsString('Dikirim', $this->teks($chip));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="send"]', $chip));

        $infoDistributor = $this->satu($xpath, '//*[@data-po-distributor]');
        $this->assertNotNull($infoDistributor);
        $this->assertStringContainsString('CV Kain Nusantara', $this->teks($infoDistributor));
        $this->assertStringContainsString('081234567890', $this->teks($infoDistributor));

        $dibuat = $this->satu($xpath, '//*[@data-po-tanggal-dibuat]');
        $this->assertNotNull($dibuat);
        $this->assertStringContainsString('06/12/2026 10:30 WIB', $this->teks($dibuat));

        $estimasi = $this->satu($xpath, '//*[@data-po-estimasi]');
        $this->assertNotNull($estimasi);
        $this->assertStringContainsString('10/12/2026', $this->teks($estimasi));

        $total = $this->satu($xpath, '//*[@data-po-total-biaya]');
        $this->assertNotNull($total);
        $this->assertSame('Rp80.000', $this->teks($total));

        $catatan = $this->satu($xpath, '//*[@data-po-catatan]');
        $this->assertNotNull($catatan);
        $this->assertStringContainsString('Restock mingguan', $catatan->textContent);
        $this->assertStringContainsString('Harga turun Rp500 per unit', $catatan->textContent);

        // Tabel item PO.
        $tabelItem = $this->satu($xpath, '//table[@data-tabel-item-po]');
        $this->assertNotNull($tabelItem);

        $kolomItem = [];
        foreach ($xpath->query('.//thead//th', $tabelItem) as $th) {
            $kolomItem[] = $this->teks($th);
        }
        $this->assertSame(['Produk', 'SKU', 'Jumlah', 'Harga Beli', 'Subtotal', 'Diterima'], $kolomItem);

        $barisM = $this->satu($xpath, './/tr[@data-item-po="'.$m->id.'"]', $tabelItem);
        $this->assertNotNull($barisM);
        $teksM = $this->teks($barisM);
        $this->assertStringContainsString('Tote Bag', $teksM);
        $this->assertStringContainsString('M', $teksM);
        $this->assertStringContainsString('TOTE-M', $teksM);
        $this->assertStringContainsString('Rp10.000', $teksM);
        $this->assertStringContainsString('Rp50.000', $teksM);
        $this->assertSame('5', $this->teks($this->satu($xpath, './/*[@data-item-diterima]', $barisM)));

        $barisL = $this->satu($xpath, './/tr[@data-item-po="'.$l->id.'"]', $tabelItem);
        $this->assertNotNull($barisL);
        $teksL = $this->teks($barisL);
        $this->assertStringContainsString('Tote Bag', $teksL);
        $this->assertStringContainsString('L', $teksL);
        $this->assertStringContainsString('TOTE-L', $teksL);
        $this->assertStringContainsString('Rp30.000', $teksL);
        $this->assertSame('2', $this->teks($this->satu($xpath, './/*[@data-item-diterima]', $barisL)));

        // Riwayat barang masuk.
        $tabelMasuk = $this->satu($xpath, '//table[@data-tabel-barang-masuk]');
        $this->assertNotNull($tabelMasuk);

        $kolomMasuk = [];
        foreach ($xpath->query('.//thead//th', $tabelMasuk) as $th) {
            $kolomMasuk[] = $this->teks($th);
        }
        $this->assertSame(
            ['Tanggal Terima', 'Produk', 'SKU', 'Jumlah Diterima', 'Catatan Selisih'],
            $kolomMasuk
        );

        $barisMasuk = $xpath->query('.//tr[@data-baris-barang-masuk]', $tabelMasuk);
        $this->assertNotFalse($barisMasuk);
        $this->assertSame(2, $barisMasuk->length);

        $teksMasukPertama = $this->teks($barisMasuk->item(0));
        $this->assertStringContainsString('08/12/2026', $teksMasukPertama);
        $this->assertStringContainsString('Tote Bag', $teksMasukPertama);
        $this->assertStringContainsString('TOTE-M', $teksMasukPertama);

        $teksMasukKedua = $this->teks($barisMasuk->item(1));
        $this->assertStringContainsString('TOTE-L', $teksMasukKedua);
        $this->assertStringContainsString('2', $teksMasukKedua);
        $this->assertStringContainsString('Kurang 1, dikirim menyusul', $teksMasukKedua);

        // Tombol aksi status untuk PO dikirim.
        $catatanBuka = $this->satu($xpath, '//button[@data-po-catatan-buka]');
        $this->assertNotNull($catatanBuka);
        $this->assertSame('dialog-po-catatan', $catatanBuka->getAttribute('aria-controls'));
        $this->assertSame('false', $catatanBuka->getAttribute('aria-expanded'));
        $this->assertStringContainsString('min-h-[44px]', $catatanBuka->getAttribute('class'));
        $this->assertStringContainsString('Tambah Catatan', $this->teks($catatanBuka));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="pencil"]', $catatanBuka));

        $konfirmasiBuka = $this->satu($xpath, '//button[@data-po-konfirmasi-buka]');
        $this->assertNotNull($konfirmasiBuka);
        $this->assertSame('dialog-po-konfirmasi', $konfirmasiBuka->getAttribute('aria-controls'));
        $this->assertStringContainsString('Konfirmasi Distributor', $this->teks($konfirmasiBuka));
        $this->assertStringContainsString('min-h-[44px]', $konfirmasiBuka->getAttribute('class'));

        $batalBuka = $this->satu($xpath, '//button[@data-po-batal-buka]');
        $this->assertNotNull($batalBuka);
        $this->assertSame('dialog-po-batal', $batalBuka->getAttribute('aria-controls'));
        $this->assertStringContainsString('Batalkan PO', $this->teks($batalBuka));
        $this->assertStringContainsString('min-h-[44px]', $batalBuka->getAttribute('class'));

        $this->assertNull($this->satu($xpath, '//button[@data-po-kirim-buka]'));

        // Dialog Konfirmasi Distributor.
        $dialogKonfirmasi = $this->satu($xpath, '//dialog[@data-dialog-po-konfirmasi]');
        $this->assertNotNull($dialogKonfirmasi);
        $this->assertSame('dialog-po-konfirmasi', $dialogKonfirmasi->getAttribute('id'));
        $this->assertFalse($dialogKonfirmasi->hasAttribute('open'));
        $this->assertStringContainsString('Konfirmasi Distributor', $this->teks($dialogKonfirmasi));

        $formKonfirmasi = $this->satu($xpath, './/form[@data-form-po-konfirmasi]', $dialogKonfirmasi);
        $this->assertNotNull($formKonfirmasi);
        $this->assertSame(route('admin.purchase-order.konfirmasi-distributor', $po->id), $formKonfirmasi->getAttribute('action'));
        $this->assertSame('POST', strtoupper($formKonfirmasi->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_token"]', $formKonfirmasi));
        $this->assertSame('po-konfirmasi', $this->satu($xpath, './/input[@type="hidden"][@name="_form"]', $formKonfirmasi)?->getAttribute('value'));

        $estimasiInput = $this->satu($xpath, './/input[@name="estimasi_tanggal_kirim"]', $formKonfirmasi);
        $this->assertNotNull($estimasiInput);
        $this->assertSame('date', $estimasiInput->getAttribute('type'));
        $this->assertSame('po-estimasi-tanggal', $estimasiInput->getAttribute('id'));
        $this->assertTrue($estimasiInput->hasAttribute('required'));
        $this->assertNotNull($this->satu($xpath, './/label[@for="po-estimasi-tanggal"]', $formKonfirmasi));

        $galatEstimasi = $this->satu($xpath, './/*[@data-galat-po="estimasi_tanggal_kirim"]', $formKonfirmasi);
        $this->assertNotNull($galatEstimasi);
        $this->assertTrue($galatEstimasi->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galatEstimasi));

        $simpanKonfirmasi = $this->satu($xpath, './/button[@type="submit"]', $formKonfirmasi);
        $this->assertNotNull($simpanKonfirmasi);
        $this->assertStringContainsString('Simpan Konfirmasi', $this->teks($simpanKonfirmasi));
        $this->assertStringContainsString('min-h-[44px]', $simpanKonfirmasi->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-loading]', $simpanKonfirmasi));

        $tutupKonfirmasi = $this->satu($xpath, './/button[@data-tutup-dialog-po]', $dialogKonfirmasi);
        $this->assertNotNull($tutupKonfirmasi);
        $this->assertSame('Tutup', $tutupKonfirmasi->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="x"]', $tutupKonfirmasi));

        // Dialog Tambah Catatan.
        $dialogCatatan = $this->satu($xpath, '//dialog[@data-dialog-po-catatan]');
        $this->assertNotNull($dialogCatatan);
        $this->assertSame('dialog-po-catatan', $dialogCatatan->getAttribute('id'));
        $this->assertFalse($dialogCatatan->hasAttribute('open'));

        $formCatatan = $this->satu($xpath, './/form[@data-form-po-catatan]', $dialogCatatan);
        $this->assertNotNull($formCatatan);
        $this->assertSame(route('admin.purchase-order.catatan', $po->id), $formCatatan->getAttribute('action'));
        $this->assertSame('po-catatan', $this->satu($xpath, './/input[@type="hidden"][@name="_form"]', $formCatatan)?->getAttribute('value'));

        $areaCatatan = $this->satu($xpath, './/textarea[@name="catatan"]', $formCatatan);
        $this->assertNotNull($areaCatatan);
        $this->assertSame('po-catatan-detail', $areaCatatan->getAttribute('id'));
        $this->assertTrue($areaCatatan->hasAttribute('required'));
        $this->assertNotNull($this->satu($xpath, './/label[@for="po-catatan-detail"]', $formCatatan));

        $galatCatatan = $this->satu($xpath, './/*[@data-galat-po="catatan"]', $formCatatan);
        $this->assertNotNull($galatCatatan);
        $this->assertTrue($galatCatatan->hasAttribute('hidden'));

        $simpanCatatan = $this->satu($xpath, './/button[@type="submit"]', $formCatatan);
        $this->assertNotNull($simpanCatatan);
        $this->assertStringContainsString('Simpan Catatan', $this->teks($simpanCatatan));
        $this->assertStringContainsString('min-h-[44px]', $simpanCatatan->getAttribute('class'));

        // Dialog Batalkan PO (destruktif) untuk PO sudah dikirim.
        $dialogBatal = $this->satu($xpath, '//dialog[@data-dialog-po-batal]');
        $this->assertNotNull($dialogBatal);
        $this->assertSame('dialog-po-batal', $dialogBatal->getAttribute('id'));
        $this->assertFalse($dialogBatal->hasAttribute('open'));

        $formBatal = $this->satu($xpath, './/form[@data-form-po-batal]', $dialogBatal);
        $this->assertNotNull($formBatal);
        $this->assertSame(route('admin.purchase-order.batal', $po->id), $formBatal->getAttribute('action'));
        $this->assertSame('po-batal', $this->satu($xpath, './/input[@type="hidden"][@name="_form"]', $formBatal)?->getAttribute('value'));

        $areaAlasan = $this->satu($xpath, './/textarea[@name="alasan_pembatalan"]', $formBatal);
        $this->assertNotNull($areaAlasan);
        $this->assertSame('po-alasan-pembatalan', $areaAlasan->getAttribute('id'));
        $this->assertTrue($areaAlasan->hasAttribute('required'));
        $this->assertNotNull($this->satu($xpath, './/label[@for="po-alasan-pembatalan"]', $formBatal));

        $galatAlasan = $this->satu($xpath, './/*[@data-galat-po="alasan_pembatalan"]', $formBatal);
        $this->assertNotNull($galatAlasan);
        $this->assertTrue($galatAlasan->hasAttribute('hidden'));

        $persetujuan = $this->satu($xpath, './/input[@name="persetujuan_distributor"]', $formBatal);
        $this->assertNotNull($persetujuan);
        $this->assertSame('checkbox', $persetujuan->getAttribute('type'));
        $this->assertSame('1', $persetujuan->getAttribute('value'));
        $this->assertSame('po-persetujuan-distributor', $persetujuan->getAttribute('id'));
        $this->assertNotNull($this->satu($xpath, './/label[@for="po-persetujuan-distributor"]', $formBatal));

        $galatPersetujuan = $this->satu($xpath, './/*[@data-galat-po="persetujuan_distributor"]', $formBatal);
        $this->assertNotNull($galatPersetujuan);
        $this->assertTrue($galatPersetujuan->hasAttribute('hidden'));

        $submitBatal = $this->satu($xpath, './/button[@type="submit"]', $formBatal);
        $this->assertNotNull($submitBatal);
        $this->assertStringContainsString('Ya, Batalkan PO', $this->teks($submitBatal));
        $this->assertStringContainsString('min-h-[44px]', $submitBatal->getAttribute('class'));
        $this->assertStringContainsString('bg-danger', $submitBatal->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-loading]', $submitBatal));
    }

    public function test_detail_po_dibuat_menampilkan_modal_kirim_whatsapp_dan_tombol_batal_tanpa_persetujuan(): void
    {
        $distributor = $this->distributor('CV Kain Nusantara', '081234567890');
        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-KIRIMWA1',
            'status' => 'dibuat',
            'total_biaya' => 250000,
            'catatan' => 'Restock mingguan',
        ]);

        $this->item($po, 'TOTE-1', 'M / Hitam', 10, 15000);
        $this->item($po, 'TOTE-2', 'L / Hitam', 5, 20000);

        $response = $this->actingAs($this->adminScm())
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $chip = $this->satu($xpath, '//*[@data-halaman-po-detail]//*[@data-status-chip]');
        $this->assertNotNull($chip);
        $this->assertSame('dibuat', $chip->getAttribute('data-status'));
        $this->assertStringContainsString('Dibuat', $this->teks($chip));

        $kirimBuka = $this->satu($xpath, '//button[@data-po-kirim-buka]');
        $this->assertNotNull($kirimBuka);
        $this->assertSame('dialog-po-kirim', $kirimBuka->getAttribute('aria-controls'));
        $this->assertSame('false', $kirimBuka->getAttribute('aria-expanded'));
        $this->assertStringContainsString('Kirim ke Distributor', $this->teks($kirimBuka));
        $this->assertStringContainsString('min-h-[44px]', $kirimBuka->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="send"]', $kirimBuka));

        $dialogKirim = $this->satu($xpath, '//dialog[@data-dialog-po-kirim]');
        $this->assertNotNull($dialogKirim);
        $this->assertSame('dialog-po-kirim', $dialogKirim->getAttribute('id'));
        $this->assertFalse($dialogKirim->hasAttribute('open'));

        $pesan = $this->satu($xpath, './/*[@data-wa-pesan]', $dialogKirim);
        $this->assertNotNull($pesan);
        $this->assertStringContainsString('PO-20261206-KIRIMWA1', $pesan->textContent);
        $this->assertStringContainsString('CV Kain Nusantara', $pesan->textContent);
        $this->assertStringContainsString('Tote Bag - M / Hitam', $pesan->textContent);
        $this->assertStringContainsString('10 x Rp15.000 = Rp150.000', $pesan->textContent);
        $this->assertStringContainsString('5 x Rp20.000 = Rp100.000', $pesan->textContent);
        $this->assertStringContainsString('Total: Rp250.000', $pesan->textContent);
        $this->assertStringContainsString('Catatan: Restock mingguan', $pesan->textContent);

        $tautan = $this->satu($xpath, './/a[@data-wa-tautan]', $dialogKirim);
        $this->assertNotNull($tautan);
        $href = $tautan->getAttribute('href');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $href);
        $this->assertStringContainsString('PO-20261206-KIRIMWA1', rawurldecode($href));
        $this->assertSame('_blank', $tautan->getAttribute('target'));
        $this->assertStringContainsString('noopener', $tautan->getAttribute('rel'));
        $this->assertStringContainsString('Buka WhatsApp', $this->teks($tautan));
        $this->assertStringContainsString('min-h-[44px]', $tautan->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="external-link"]', $tautan));

        $formKirim = $this->satu($xpath, './/form[@data-form-po-kirim]', $dialogKirim);
        $this->assertNotNull($formKirim);
        $this->assertSame(route('admin.purchase-order.kirim', $po->id), $formKirim->getAttribute('action'));
        $this->assertSame('POST', strtoupper($formKirim->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_token"]', $formKirim));

        $submitKirim = $this->satu($xpath, './/button[@type="submit"]', $formKirim);
        $this->assertNotNull($submitKirim);
        $this->assertStringContainsString('Ya, Tandai Sudah Dikirim', $this->teks($submitKirim));
        $this->assertStringContainsString('min-h-[44px]', $submitKirim->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-loading]', $submitKirim));

        $this->assertNull($this->satu($xpath, '//button[@data-po-konfirmasi-buka]'));

        $formBatal = $this->satu($xpath, '//form[@data-form-po-batal]');
        $this->assertNotNull($formBatal);
        $this->assertNull($this->satu($xpath, './/input[@name="persetujuan_distributor"]', $formBatal));
    }

    public function test_detail_po_selesai_dan_dibatalkan_menampilkan_riwayat_tanpa_aksi_status(): void
    {
        $distributor = $this->distributor();
        $admin = $this->adminScm();

        $selesai = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-SELESAI1',
            'status' => 'selesai',
            'total_biaya' => 50000,
            'catatan' => null,
        ]);
        $this->item($selesai, 'TOTE-M', 'M', 5, 10000);

        $responseSelesai = $this->actingAs($admin)
            ->get(route('admin.purchase-order.detail', $selesai->id))
            ->assertOk();
        $xpathSelesai = $this->xpath($responseSelesai->getContent());

        $chipSelesai = $this->satu($xpathSelesai, '//*[@data-halaman-po-detail]//*[@data-status-chip]');
        $this->assertNotNull($chipSelesai);
        $this->assertSame('selesai', $chipSelesai->getAttribute('data-status'));
        $this->assertStringContainsString('Selesai', $this->teks($chipSelesai));

        $catatanKosong = $this->satu($xpathSelesai, '//*[@data-po-catatan]');
        $this->assertNotNull($catatanKosong);
        $this->assertStringContainsString('Belum ada catatan', $this->teks($catatanKosong));

        $masukKosong = $this->satu($xpathSelesai, '//*[@data-barang-masuk-kosong]');
        $this->assertNotNull($masukKosong);
        $this->assertStringContainsString('Belum ada barang masuk', $this->teks($masukKosong));
        $this->assertNull($this->satu($xpathSelesai, '//table[@data-tabel-barang-masuk]'));

        $this->assertNull($this->satu($xpathSelesai, '//button[@data-po-kirim-buka]'));
        $this->assertNull($this->satu($xpathSelesai, '//button[@data-po-konfirmasi-buka]'));
        $this->assertNull($this->satu($xpathSelesai, '//button[@data-po-batal-buka]'));
        $this->assertNotNull($this->satu($xpathSelesai, '//button[@data-po-catatan-buka]'));

        $dibatalkan = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-BATAL000',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Distributor kehabisan bahan',
        ]);

        $responseBatal = $this->actingAs($admin)
            ->get(route('admin.purchase-order.detail', $dibatalkan->id))
            ->assertOk();
        $xpathBatal = $this->xpath($responseBatal->getContent());

        $chipBatal = $this->satu($xpathBatal, '//*[@data-halaman-po-detail]//*[@data-status-chip]');
        $this->assertNotNull($chipBatal);
        $this->assertSame('dibatalkan', $chipBatal->getAttribute('data-status'));
        $this->assertStringContainsString('Dibatalkan', $this->teks($chipBatal));

        $alasan = $this->satu($xpathBatal, '//*[@data-alasan-pembatalan]');
        $this->assertNotNull($alasan);
        $this->assertStringContainsString('Distributor kehabisan bahan', $this->teks($alasan));

        $this->assertNull($this->satu($xpathBatal, '//button[@data-po-kirim-buka]'));
        $this->assertNull($this->satu($xpathBatal, '//button[@data-po-konfirmasi-buka]'));
        $this->assertNull($this->satu($xpathBatal, '//button[@data-po-batal-buka]'));
        $this->assertNotNull($this->satu($xpathBatal, '//button[@data-po-catatan-buka]'));
    }

    // ------------------------------------------------------------------
    // Aksi browser
    // ------------------------------------------------------------------

    public function test_aksi_kirim_browser_redirect_detail_dan_flash_sukses(): void
    {
        $admin = $this->adminScm();
        $distributor = $this->distributor();
        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-KIRIM001',
            'status' => 'dibuat',
            'total_biaya' => 50000,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.kirim', $po->id))
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Purchase Order berhasil ditandai Dikirim');

        $this->assertSame('dikirim', $po->refresh()->status);

        $halaman = $this->actingAs($admin)
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk()
            ->assertSee('data-admin-flash', false);

        $flash = $this->satu($this->xpath($halaman->getContent()), '//*[@data-admin-flash]');
        $this->assertNotNull($flash);
        $this->assertSame('success', $flash->getAttribute('data-variant'));
        $this->assertSame('Purchase Order berhasil ditandai Dikirim', $flash->getAttribute('data-message'));

        $tetapDikirim = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-KIRIM002',
            'status' => 'dikirim',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $tetapDikirim->id))
            ->post(route('admin.purchase-order.kirim', $tetapDikirim->id))
            ->assertRedirect(route('admin.purchase-order.detail', $tetapDikirim->id))
            ->assertSessionHas('error', 'Perubahan status tidak valid');

        $this->assertSame('dikirim', $tetapDikirim->refresh()->status);
    }

    public function test_aksi_konfirmasi_browser_sukses_validasi_dan_status_salah(): void
    {
        $admin = $this->adminScm();
        $distributor = $this->distributor();
        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-KONFIRM1',
            'status' => 'dikirim',
            'estimasi_tanggal_kirim' => null,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.konfirmasi-distributor', $po->id), [
                '_form' => 'po-konfirmasi',
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Konfirmasi distributor berhasil disimpan');

        $po->refresh();
        $this->assertSame('diproses_distributor', $po->status);
        $this->assertSame('2026-12-10', $po->estimasi_tanggal_kirim?->toDateString());

        $poKosong = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-KONFIRM2',
            'status' => 'dikirim',
        ]);

        $responseKosong = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $poKosong->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.konfirmasi-distributor', $poKosong->id), [
                '_form' => 'po-konfirmasi',
                'estimasi_tanggal_kirim' => '',
            ])
            ->assertOk();

        $xpathKosong = $this->xpath($responseKosong->getContent());
        $dialogKosong = $this->satu($xpathKosong, '//dialog[@data-dialog-po-konfirmasi]');
        $this->assertNotNull($dialogKosong);
        $this->assertTrue($dialogKosong->hasAttribute('open'));

        $inputKosong = $this->satu($xpathKosong, './/input[@name="estimasi_tanggal_kirim"]', $dialogKosong);
        $this->assertNotNull($inputKosong);
        $this->assertSame('true', $inputKosong->getAttribute('aria-invalid'));

        $this->assertGalatTerlihat($xpathKosong, 'estimasi_tanggal_kirim', 'Estimasi tanggal kirim wajib diisi', $dialogKosong);
        $this->assertSame('dikirim', $poKosong->refresh()->status);
        $this->assertNull($poKosong->estimasi_tanggal_kirim);

        $responseInvalid = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $poKosong->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.konfirmasi-distributor', $poKosong->id), [
                '_form' => 'po-konfirmasi',
                'estimasi_tanggal_kirim' => 'bukan-tanggal',
            ])
            ->assertOk();

        $xpathInvalid = $this->xpath($responseInvalid->getContent());
        $this->assertGalatTerlihat($xpathInvalid, 'estimasi_tanggal_kirim', 'Estimasi tanggal kirim tidak valid');
        $this->assertSame('dikirim', $poKosong->refresh()->status);

        $poDibuat = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-KONFIRM3',
            'status' => 'dibuat',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $poDibuat->id))
            ->post(route('admin.purchase-order.konfirmasi-distributor', $poDibuat->id), [
                'estimasi_tanggal_kirim' => '2026-12-10',
            ])
            ->assertRedirect(route('admin.purchase-order.detail', $poDibuat->id))
            ->assertSessionHas('error', 'Perubahan status tidak valid');

        $this->assertSame('dibuat', $poDibuat->refresh()->status);
    }

    public function test_aksi_catatan_browser_menambah_histori_dan_validasi_kosong(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 10:30:00'));
        $admin = $this->adminScm();
        $distributor = $this->distributor();
        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-CATATAN1',
            'status' => 'dibuat',
            'catatan' => 'Restock mingguan',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.catatan', $po->id), [
                '_form' => 'po-catatan',
                'catatan' => 'Harga turun Rp500 per unit',
            ])
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Catatan berhasil ditambahkan');

        $this->assertSame(
            "Restock mingguan\n[06/12/2026 10.30 WIB] Harga turun Rp500 per unit",
            $po->refresh()->catatan
        );

        $halaman = $this->actingAs($admin)
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk()
            ->assertSee('data-admin-flash', false);

        $xpathHalaman = $this->xpath($halaman->getContent());
        $catatan = $this->satu($xpathHalaman, '//*[@data-po-catatan]');
        $this->assertNotNull($catatan);
        $this->assertStringContainsString('Harga turun Rp500 per unit', $catatan->textContent);

        $flash = $this->satu($xpathHalaman, '//*[@data-admin-flash]');
        $this->assertNotNull($flash);
        $this->assertSame('success', $flash->getAttribute('data-variant'));
        $this->assertSame('Catatan berhasil ditambahkan', $flash->getAttribute('data-message'));

        $responseKosong = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.catatan', $po->id), [
                '_form' => 'po-catatan',
                'catatan' => '   ',
            ])
            ->assertOk();

        $xpathKosong = $this->xpath($responseKosong->getContent());
        $dialogKosong = $this->satu($xpathKosong, '//dialog[@data-dialog-po-catatan]');
        $this->assertNotNull($dialogKosong);
        $this->assertTrue($dialogKosong->hasAttribute('open'));

        $areaKosong = $this->satu($xpathKosong, './/textarea[@name="catatan"]', $dialogKosong);
        $this->assertNotNull($areaKosong);
        $this->assertSame('true', $areaKosong->getAttribute('aria-invalid'));

        $this->assertGalatTerlihat($xpathKosong, 'catatan', 'Catatan wajib diisi', $dialogKosong);

        $this->assertSame(
            "Restock mingguan\n[06/12/2026 10.30 WIB] Harga turun Rp500 per unit",
            $po->refresh()->catatan
        );
    }

    public function test_aksi_batal_browser_dibuat_sukses_dan_validasi_alasan(): void
    {
        $admin = $this->adminScm();
        $distributor = $this->distributor();

        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-BATAL001',
            'status' => 'dibuat',
            'total_biaya' => 250000,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.batal', $po->id), [
                '_form' => 'po-batal',
                'alasan_pembatalan' => 'Distributor tidak punya stok',
            ])
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Purchase Order berhasil dibatalkan');

        $po->refresh();
        $this->assertSame('dibatalkan', $po->status);
        $this->assertSame('Distributor tidak punya stok', $po->alasan_pembatalan);

        $halaman = $this->actingAs($admin)
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk()
            ->assertSee('data-admin-flash', false);

        $xpathHalaman = $this->xpath($halaman->getContent());
        $alasan = $this->satu($xpathHalaman, '//*[@data-alasan-pembatalan]');
        $this->assertNotNull($alasan);
        $this->assertStringContainsString('Distributor tidak punya stok', $this->teks($alasan));

        $flash = $this->satu($xpathHalaman, '//*[@data-admin-flash]');
        $this->assertNotNull($flash);
        $this->assertSame('success', $flash->getAttribute('data-variant'));
        $this->assertSame('Purchase Order berhasil dibatalkan', $flash->getAttribute('data-message'));

        $poKosong = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-BATAL002',
            'status' => 'dibuat',
        ]);

        $responseKosong = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $poKosong->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.batal', $poKosong->id), [
                '_form' => 'po-batal',
                'alasan_pembatalan' => '',
            ])
            ->assertOk();

        $xpathKosong = $this->xpath($responseKosong->getContent());
        $dialogKosong = $this->satu($xpathKosong, '//dialog[@data-dialog-po-batal]');
        $this->assertNotNull($dialogKosong);
        $this->assertTrue($dialogKosong->hasAttribute('open'));

        $areaKosong = $this->satu($xpathKosong, './/textarea[@name="alasan_pembatalan"]', $dialogKosong);
        $this->assertNotNull($areaKosong);
        $this->assertSame('true', $areaKosong->getAttribute('aria-invalid'));

        $this->assertGalatTerlihat($xpathKosong, 'alasan_pembatalan', 'Alasan pembatalan wajib diisi', $dialogKosong);

        $this->assertSame('dibuat', $poKosong->refresh()->status);
        $this->assertNull($poKosong->alasan_pembatalan);
    }

    public function test_aksi_batal_browser_po_dikirim_butuh_persetujuan_distributor(): void
    {
        $admin = $this->adminScm();
        $distributor = $this->distributor();
        $po = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-BATAL003',
            'status' => 'dikirim',
            'total_biaya' => 250000,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.batal', $po->id), [
                '_form' => 'po-batal',
                'alasan_pembatalan' => 'Barang tidak tersedia',
            ])
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $dialog = $this->satu($xpath, '//dialog[@data-dialog-po-batal]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));

        $area = $this->satu($xpath, './/textarea[@name="alasan_pembatalan"]', $dialog);
        $this->assertNotNull($area);
        $this->assertSame('Barang tidak tersedia', $this->teks($area));

        $persetujuan = $this->satu($xpath, './/input[@name="persetujuan_distributor"]', $dialog);
        $this->assertNotNull($persetujuan);
        $this->assertSame('true', $persetujuan->getAttribute('aria-invalid'));

        $this->assertGalatTerlihat(
            $xpath,
            'persetujuan_distributor',
            'Pembatalan PO yang sudah dikirim butuh persetujuan distributor',
            $dialog
        );

        $this->assertSame('dikirim', $po->refresh()->status);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.batal', $po->id), [
                '_form' => 'po-batal',
                'alasan_pembatalan' => 'Barang tidak tersedia',
                'persetujuan_distributor' => '1',
            ])
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Purchase Order berhasil dibatalkan');

        $this->assertSame('dibatalkan', $po->refresh()->status);

        $selesai = $this->po($distributor, [
            'nomor_po' => 'PO-20261206-BATAL004',
            'status' => 'selesai',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $selesai->id))
            ->post(route('admin.purchase-order.batal', $selesai->id), [
                'alasan_pembatalan' => 'Telat',
            ])
            ->assertRedirect(route('admin.purchase-order.detail', $selesai->id))
            ->assertSessionHas('error', 'Perubahan status tidak valid');

        $this->assertSame('selesai', $selesai->refresh()->status);
    }

    public function test_detail_dan_aksi_browser_po_tidak_ditemukan_404(): void
    {
        $admin = $this->adminScm();

        $this->actingAs($admin)->get('/admin/purchase-order/999999')->assertNotFound();
        $this->actingAs($admin)->post('/admin/purchase-order/999999/kirim')->assertNotFound();
        $this->actingAs($admin)->post('/admin/purchase-order/999999/konfirmasi-distributor', [
            'estimasi_tanggal_kirim' => '2026-12-10',
        ])->assertNotFound();
        $this->actingAs($admin)->post('/admin/purchase-order/999999/catatan', [
            'catatan' => 'Halo',
        ])->assertNotFound();
        $this->actingAs($admin)->post('/admin/purchase-order/999999/batal', [
            'alasan_pembatalan' => 'Tidak ada',
        ])->assertNotFound();
    }

    public function test_detail_po_browser_hanya_admin_scm(): void
    {
        $po = $this->po($this->distributor());

        $this->get(route('admin.purchase-order.detail', $po->id))->assertRedirect(route('login'));

        $this->actingAs($this->adminEcommerce())
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk();
    }
}
