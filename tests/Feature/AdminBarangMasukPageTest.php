<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\GoodsReceipt;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-S-03 (5/6): Catat Barang Masuk dari halaman Detail PO.
 * FR-SCM-03 #4/#5 (UC-50): Admin SCM mengisi jumlah aktual diterima per SKU
 * beserta tanggal terima dan catatan selisih; Stok Fisik bertambah sesuai
 * jumlah aktual dan kartu stok mencatat mutasi restock. Kontrak JSON lama
 * tetap utuh.
 */
class AdminBarangMasukPageTest extends TestCase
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

    private function varian(string $ukuran, int $fisik = 0): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'ukuran' => $ukuran,
            'warna' => 'Hitam',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => $fisik,
            'stok_direservasi' => 0,
        ]);
    }

    private function distributor(): Distributor
    {
        return Distributor::create([
            'nama_toko' => 'CV Kain Nusantara',
            'no_hp' => '081234567890',
        ]);
    }

    /**
     * @param  list<array{variant: Variant, quantity: int}>  $baris
     */
    private function po(array $baris, string $status = 'diproses_distributor', string $nomor = 'PO-20261206-MASUK001'): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'distributor_id' => $this->distributor()->id,
            'nomor_po' => $nomor,
            'status' => $status,
            'total_biaya' => 150000,
        ]);

        foreach ($baris as $item) {
            $po->purchaseOrderItems()->create([
                'variant_id' => $item['variant']->id,
                'nama_produk' => 'Tote Bag',
                'nama_varian' => $item['variant']->ukuran.' / Hitam',
                'sku' => $item['variant']->sku,
                'quantity' => $item['quantity'],
                'harga_beli' => 15000,
            ]);
        }

        return $po->load('purchaseOrderItems');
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

    /**
     * @param  list<array{0: PurchaseOrderItem, 1: int|string, 2: string}>  $baris
     * @return array<string, mixed>
     */
    private function payloadMasuk(array $baris, string $tanggal = '2026-12-05'): array
    {
        return [
            '_form' => 'po-masuk',
            'tanggal_terima' => $tanggal,
            'items' => array_map(fn (array $b): array => [
                'purchase_order_item_id' => $b[0]->id,
                'jumlah_diterima' => $b[1],
                'catatan_selisih' => $b[2],
            ], $baris),
        ];
    }

    // ------------------------------------------------------------------
    // Tampilan tombol + dialog Catat Barang Masuk
    // ------------------------------------------------------------------

    public function test_detail_po_diproses_dan_dikirim_menampilkan_tombol_dan_dialog_catat_barang_masuk(): void
    {
        $m = $this->varian('M', 3);
        $l = $this->varian('L', 0);
        $po = $this->po([
            ['variant' => $m, 'quantity' => 10],
            ['variant' => $l, 'quantity' => 5],
        ]);

        $response = $this->actingAs($this->adminScm())
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk()
            ->assertViewIs('scm.po.show');

        $xpath = $this->xpath($response->getContent());
        $akar = $this->satu($xpath, '//*[@data-halaman-po-detail]');
        $this->assertNotNull($akar);

        $tombolBuka = $this->satu($xpath, '//button[@data-po-masuk-buka]');
        $this->assertNotNull($tombolBuka);
        $this->assertSame('dialog-po-masuk', $tombolBuka->getAttribute('aria-controls'));
        $this->assertSame('false', $tombolBuka->getAttribute('aria-expanded'));
        $this->assertStringContainsString('min-h-[44px]', $tombolBuka->getAttribute('class'));
        $this->assertStringContainsString('Catat Barang Masuk', $this->teks($tombolBuka));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="package"]', $tombolBuka));

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialog);
        $this->assertSame('dialog-po-masuk', $dialog->getAttribute('id'));
        $this->assertFalse($dialog->hasAttribute('open'));
        $this->assertStringContainsString('Catat Barang Masuk', $this->teks($dialog));

        $form = $this->satu($xpath, './/form[@data-form-po-masuk]', $dialog);
        $this->assertNotNull($form);
        $this->assertSame(route('admin.purchase-order.barang-masuk', $po->id), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_token"]', $form));
        $this->assertSame('po-masuk', $this->satu($xpath, './/input[@type="hidden"][@name="_form"]', $form)?->getAttribute('value'));

        $tanggal = $this->satu($xpath, './/input[@name="tanggal_terima"]', $form);
        $this->assertNotNull($tanggal);
        $this->assertSame('date', $tanggal->getAttribute('type'));
        $this->assertSame('po-tanggal-terima', $tanggal->getAttribute('id'));
        $this->assertTrue($tanggal->hasAttribute('required'));
        $this->assertNotNull($this->satu($xpath, './/label[@for="po-tanggal-terima"]', $form));

        $galatTanggal = $this->satu($xpath, './/*[@data-galat-po="tanggal_terima"]', $form);
        $this->assertNotNull($galatTanggal);
        $this->assertTrue($galatTanggal->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galatTanggal));

        $galatItems = $this->satu($xpath, './/*[@data-galat-po="items"]', $form);
        $this->assertNotNull($galatItems);
        $this->assertTrue($galatItems->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galatItems));

        $items = $po->purchaseOrderItems->values();

        foreach ($items as $i => $item) {
            $baris = $this->satu($xpath, './/*[@data-item-masuk="'.$item->id.'"]', $form);
            $this->assertNotNull($baris, "Baris barang masuk item {$i} tidak ditemukan.");

            $teksBaris = $this->teks($baris);
            $this->assertStringContainsString('Tote Bag', $teksBaris);
            $this->assertStringContainsString($item->sku, $teksBaris);
            $this->assertSame(
                (string) $item->quantity,
                $this->teks($this->satu($xpath, './/*[@data-qty-po]', $baris))
            );

            $idItem = $this->satu($xpath, './/input[@type="hidden"][@name="items['.$i.'][purchase_order_item_id]"]', $baris);
            $this->assertNotNull($idItem);
            $this->assertSame((string) $item->id, $idItem->getAttribute('value'));

            $jumlah = $this->satu($xpath, './/input[@name="items['.$i.'][jumlah_diterima]"]', $baris);
            $this->assertNotNull($jumlah);
            $this->assertSame('number', $jumlah->getAttribute('type'));
            $this->assertSame('po-item-'.$i.'-jumlah', $jumlah->getAttribute('id'));
            $this->assertSame('0', $jumlah->getAttribute('min'));
            $this->assertTrue($jumlah->hasAttribute('required'));
            $this->assertNotNull($this->satu($xpath, './/label[@for="po-item-'.$i.'-jumlah"]', $baris));

            $catatan = $this->satu($xpath, './/textarea[@name="items['.$i.'][catatan_selisih]"]', $baris);
            $this->assertNotNull($catatan);
            $this->assertSame('po-item-'.$i.'-catatan', $catatan->getAttribute('id'));
            $this->assertNotNull($this->satu($xpath, './/label[@for="po-item-'.$i.'-catatan"]', $baris));

            $galatJumlah = $this->satu($xpath, './/*[@data-galat-po="items.'.$i.'.jumlah_diterima"]', $baris);
            $this->assertNotNull($galatJumlah);
            $this->assertTrue($galatJumlah->hasAttribute('hidden'));
            $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galatJumlah));

            $galatCatatan = $this->satu($xpath, './/*[@data-galat-po="items.'.$i.'.catatan_selisih"]', $baris);
            $this->assertNotNull($galatCatatan);
            $this->assertTrue($galatCatatan->hasAttribute('hidden'));
            $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galatCatatan));
        }

        $simpan = $this->satu($xpath, './/button[@type="submit"]', $form);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Barang Masuk', $this->teks($simpan));
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-loading]', $simpan));

        $tutup = $this->satu($xpath, './/button[@data-tutup-dialog-po]', $dialog);
        $this->assertNotNull($tutup);
        $this->assertSame('Tutup', $tutup->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="x"]', $tutup));

        // PO berstatus "dikirim" juga boleh mencatat barang masuk.
        $dikirim = $this->po(
            [['variant' => $m, 'quantity' => 2]],
            'dikirim',
            'PO-20261206-MASUK002'
        );

        $responseDikirim = $this->actingAs($this->adminScm())
            ->get(route('admin.purchase-order.detail', $dikirim->id))
            ->assertOk();

        $xpathDikirim = $this->xpath($responseDikirim->getContent());
        $this->assertNotNull($this->satu($xpathDikirim, '//button[@data-po-masuk-buka]'));
        $this->assertNotNull($this->satu($xpathDikirim, '//dialog[@data-dialog-po-masuk]'));
    }

    public function test_detail_po_status_dibuat_selesai_dibatalkan_tidak_menampilkan_aksi_barang_masuk(): void
    {
        $m = $this->varian('M');
        $admin = $this->adminScm();

        foreach (['dibuat', 'selesai', 'dibatalkan'] as $status) {
            $po = $this->po(
                [['variant' => $m, 'quantity' => 1]],
                $status,
                'PO-20261206-NOMASUK-'.strtoupper($status)
            );

            $response = $this->actingAs($admin)
                ->get(route('admin.purchase-order.detail', $po->id))
                ->assertOk();

            $xpath = $this->xpath($response->getContent());
            $this->assertNull(
                $this->satu($xpath, '//button[@data-po-masuk-buka]'),
                "Status {$status} tidak boleh menampilkan tombol Catat Barang Masuk."
            );
            $this->assertNull($this->satu($xpath, '//dialog[@data-dialog-po-masuk]'));
        }
    }

    // ------------------------------------------------------------------
    // Aksi browser: sukses
    // ------------------------------------------------------------------

    public function test_catat_barang_masuk_browser_sukses_menambah_stok_dan_kartu_stok(): void
    {
        $admin = $this->adminScm();
        $m = $this->varian('M', 3);
        $l = $this->varian('L', 0);
        $po = $this->po([
            ['variant' => $m, 'quantity' => 10],
            ['variant' => $l, 'quantity' => 5],
        ], 'diproses_distributor', 'PO-20261206-SUKSES01');
        $items = $po->purchaseOrderItems->values();

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], 8, 'Kurang 2 karena cacat'],
                [$items[1], 5, ''],
            ]))
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Barang masuk berhasil dicatat');

        $this->assertSame('selesai', $po->refresh()->status);
        $this->assertSame(11, $m->refresh()->stok_fisik);
        $this->assertSame(5, $l->refresh()->stok_fisik);
        $this->assertSame(2, GoodsReceipt::count());
        $this->assertSame('2026-12-05', GoodsReceipt::orderBy('id')->first()->tanggal_terima->toDateString());
        $this->assertSame('Kurang 2 karena cacat', GoodsReceipt::orderBy('id')->first()->catatan_selisih);

        $gerakan = StockMovement::where('tipe', 'restock')->orderBy('id')->get();
        $this->assertCount(2, $gerakan);
        $this->assertSame(8, $gerakan[0]->jumlah_masuk);
        $this->assertSame(11, $gerakan[0]->stok_fisik_setelah);
        $this->assertSame('po:PO-20261206-SUKSES01', $gerakan[0]->referensi);
        $this->assertSame('PO-20261206-SUKSES01', $gerakan[0]->alasan);

        $halaman = $this->actingAs($admin)
            ->get(route('admin.purchase-order.detail', $po->id))
            ->assertOk()
            ->assertSee('data-admin-flash', false);

        $xpath = $this->xpath($halaman->getContent());

        $flash = $this->satu($xpath, '//*[@data-admin-flash]');
        $this->assertNotNull($flash);
        $this->assertSame('success', $flash->getAttribute('data-variant'));
        $this->assertSame('Barang masuk berhasil dicatat', $flash->getAttribute('data-message'));

        $chip = $this->satu($xpath, '//*[@data-halaman-po-detail]//*[@data-status-chip]');
        $this->assertNotNull($chip);
        $this->assertSame('selesai', $chip->getAttribute('data-status'));

        $this->assertNull($this->satu($xpath, '//button[@data-po-masuk-buka]'));
        $this->assertNull($this->satu($xpath, '//dialog[@data-dialog-po-masuk]'));

        $tabelMasuk = $this->satu($xpath, '//table[@data-tabel-barang-masuk]');
        $this->assertNotNull($tabelMasuk);
        $barisMasuk = $xpath->query('.//tr[@data-baris-barang-masuk]', $tabelMasuk);
        $this->assertNotFalse($barisMasuk);
        $this->assertSame(2, $barisMasuk->length);

        $teksPertama = $this->teks($barisMasuk->item(0));
        $this->assertStringContainsString('05/12/2026', $teksPertama);
        $this->assertStringContainsString($m->sku, $teksPertama);
        $this->assertStringContainsString('8', $teksPertama);
        $this->assertStringContainsString('Kurang 2 karena cacat', $teksPertama);

        $barisM = $this->satu($xpath, '//tr[@data-item-po="'.$items[0]->id.'"]');
        $this->assertNotNull($barisM);
        $this->assertSame('8', $this->teks($this->satu($xpath, './/*[@data-item-diterima]', $barisM)));

        // Kartu stok varian mencatat mutasi restock dari PO.
        $kartu = $this->actingAs($admin)
            ->getJson(route('admin.stok.kartu', $m->id))
            ->assertOk()
            ->assertJsonPath('data.0.tipe', 'restock')
            ->assertJsonPath('data.0.jumlah_masuk', 8)
            ->assertJsonPath('data.0.stok_fisik', 11)
            ->assertJsonPath('data.0.referensi', 'po:PO-20261206-SUKSES01');
        $this->assertNotNull($kartu);
    }

    public function test_catat_barang_masuk_browser_sebagian_diterima_tetap_selesai(): void
    {
        $admin = $this->adminScm();
        $m = $this->varian('M');
        $l = $this->varian('L');
        $po = $this->po([
            ['variant' => $m, 'quantity' => 4],
            ['variant' => $l, 'quantity' => 2],
        ], 'dikirim', 'PO-20261206-SEBAGIAN');
        $items = $po->purchaseOrderItems->values();

        $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], 4, ''],
                [$items[1], 0, 'Belum dikirim distributor'],
            ]))
            ->assertRedirect(route('admin.purchase-order.detail', $po->id))
            ->assertSessionHas('success', 'Barang masuk berhasil dicatat');

        $this->assertSame('selesai', $po->refresh()->status);
        $this->assertSame(4, $m->refresh()->stok_fisik);
        $this->assertSame(0, $l->refresh()->stok_fisik);
        $this->assertSame(2, GoodsReceipt::count());
        $this->assertSame(1, StockMovement::where('tipe', 'restock')->count());

        $halaman = $this->actingAs($admin)->get(route('admin.purchase-order.detail', $po->id))->assertOk();
        $xpath = $this->xpath($halaman->getContent());
        $tabelMasuk = $this->satu($xpath, '//table[@data-tabel-barang-masuk]');
        $this->assertNotNull($tabelMasuk);

        $teks = $this->teks($tabelMasuk);
        $this->assertStringContainsString($m->sku, $teks);
        $this->assertStringContainsString($l->sku, $teks);
        $this->assertStringContainsString('Belum dikirim distributor', $teks);
    }

    // ------------------------------------------------------------------
    // Validasi browser
    // ------------------------------------------------------------------

    public function test_catat_barang_masuk_browser_validasi_tanggal_dan_pertahankan_isian(): void
    {
        $admin = $this->adminScm();
        $m = $this->varian('M');
        $l = $this->varian('L');
        $po = $this->po([
            ['variant' => $m, 'quantity' => 10],
            ['variant' => $l, 'quantity' => 5],
        ]);
        $items = $po->purchaseOrderItems->values();

        $kosong = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], 10, ''],
                [$items[1], 5, ''],
            ], ''))
            ->assertOk();

        $xpathKosong = $this->xpath($kosong->getContent());
        $dialog = $this->satu($xpathKosong, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));

        $tanggal = $this->satu($xpathKosong, './/input[@name="tanggal_terima"]', $dialog);
        $this->assertNotNull($tanggal);
        $this->assertSame('true', $tanggal->getAttribute('aria-invalid'));

        $this->assertGalatTerlihat($xpathKosong, 'tanggal_terima', 'Tanggal terima wajib diisi', $dialog);

        // Isian jumlah yang sudah diketik dipertahankan.
        $this->assertSame(
            '10',
            $this->satu($xpathKosong, './/input[@name="items[0][jumlah_diterima]"]', $dialog)?->getAttribute('value')
        );
        $this->assertSame(
            '5',
            $this->satu($xpathKosong, './/input[@name="items[1][jumlah_diterima]"]', $dialog)?->getAttribute('value')
        );

        $this->assertSame('diproses_distributor', $po->refresh()->status);
        $this->assertSame(0, $m->refresh()->stok_fisik);
        $this->assertSame(0, GoodsReceipt::count());

        $invalid = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], 10, ''],
                [$items[1], 5, ''],
            ], 'bukan-tanggal'))
            ->assertOk();

        $xpathInvalid = $this->xpath($invalid->getContent());
        $dialogInvalid = $this->satu($xpathInvalid, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialogInvalid);
        $this->assertTrue($dialogInvalid->hasAttribute('open'));
        $this->assertGalatTerlihat($xpathInvalid, 'tanggal_terima', 'Tanggal terima tidak valid', $dialogInvalid);
        $this->assertSame('diproses_distributor', $po->refresh()->status);
    }

    public function test_catat_barang_masuk_browser_validasi_jumlah_dan_catatan_selisih(): void
    {
        $admin = $this->adminScm();
        $m = $this->varian('M');
        $l = $this->varian('L');
        $po = $this->po([
            ['variant' => $m, 'quantity' => 10],
            ['variant' => $l, 'quantity' => 5],
        ]);
        $items = $po->purchaseOrderItems->values();

        // Selisih jumlah tanpa catatan selisih.
        $selisih = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], 7, ''],
                [$items[1], 5, ''],
            ]))
            ->assertOk();

        $xpathSelisih = $this->xpath($selisih->getContent());
        $dialogSelisih = $this->satu($xpathSelisih, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialogSelisih);
        $this->assertTrue($dialogSelisih->hasAttribute('open'));

        $this->assertGalatTerlihat(
            $xpathSelisih,
            'items.0.catatan_selisih',
            'Catatan selisih wajib diisi bila jumlah diterima berbeda dari PO',
            $dialogSelisih
        );

        $baris0 = $this->satu($xpathSelisih, './/*[@data-item-masuk="'.$items[0]->id.'"]', $dialogSelisih);
        $this->assertNotNull($baris0);
        $catatan0 = $this->satu($xpathSelisih, './/textarea[@name="items[0][catatan_selisih]"]', $baris0);
        $this->assertNotNull($catatan0);
        $this->assertSame('true', $catatan0->getAttribute('aria-invalid'));
        $this->assertSame(
            '7',
            $this->satu($xpathSelisih, './/input[@name="items[0][jumlah_diterima]"]', $baris0)?->getAttribute('value')
        );

        $baris1 = $this->satu($xpathSelisih, './/*[@data-item-masuk="'.$items[1]->id.'"]', $dialogSelisih);
        $this->assertNotNull($baris1);
        $galatCatatan1 = $this->satu($xpathSelisih, './/*[@data-galat-po="items.1.catatan_selisih"]', $baris1);
        $this->assertNotNull($galatCatatan1);
        $this->assertTrue($galatCatatan1->hasAttribute('hidden'));

        // Jumlah aktual negatif.
        $negatif = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], -1, ''],
                [$items[1], 5, ''],
            ]))
            ->assertOk();

        $xpathNegatif = $this->xpath($negatif->getContent());
        $dialogNegatif = $this->satu($xpathNegatif, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialogNegatif);
        $this->assertTrue($dialogNegatif->hasAttribute('open'));
        $this->assertGalatTerlihat($xpathNegatif, 'items.0.jumlah_diterima', 'Jumlah aktual diterima minimal 0', $dialogNegatif);

        // Jumlah aktual kosong.
        $kosong = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], '', ''],
                [$items[1], 5, ''],
            ]))
            ->assertOk();

        $xpathKosong = $this->xpath($kosong->getContent());
        $dialogKosong = $this->satu($xpathKosong, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialogKosong);
        $this->assertTrue($dialogKosong->hasAttribute('open'));
        $this->assertGalatTerlihat($xpathKosong, 'items.0.jumlah_diterima', 'Jumlah aktual diterima wajib diisi', $dialogKosong);

        // Semua item jumlahnya nol.
        $nol = $this->actingAs($admin)
            ->from(route('admin.purchase-order.detail', $po->id))
            ->followingRedirects()
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                [$items[0], 0, 'Kosong'],
                [$items[1], 0, 'Kosong'],
            ]))
            ->assertOk();

        $xpathNol = $this->xpath($nol->getContent());
        $dialogNol = $this->satu($xpathNol, '//dialog[@data-dialog-po-masuk]');
        $this->assertNotNull($dialogNol);
        $this->assertTrue($dialogNol->hasAttribute('open'));
        $this->assertGalatTerlihat($xpathNol, 'items', 'Minimal satu item harus diterima', $dialogNol);

        $this->assertSame('diproses_distributor', $po->refresh()->status);
        $this->assertSame(0, $m->refresh()->stok_fisik);
        $this->assertSame(0, $l->refresh()->stok_fisik);
        $this->assertSame(0, GoodsReceipt::count());
        $this->assertSame(0, StockMovement::count());
    }

    // ------------------------------------------------------------------
    // Status tidak valid, 404, dan otorisasi
    // ------------------------------------------------------------------

    public function test_catat_barang_masuk_browser_status_tidak_valid_redirect_flash_error(): void
    {
        $admin = $this->adminScm();
        $m = $this->varian('M');

        foreach (['dibuat', 'selesai', 'dibatalkan'] as $status) {
            $po = $this->po(
                [['variant' => $m, 'quantity' => 1]],
                $status,
                'PO-20261206-TOLAK-'.strtoupper($status)
            );
            $item = $po->purchaseOrderItems->first();

            $this->actingAs($admin)
                ->from(route('admin.purchase-order.detail', $po->id))
                ->post(route('admin.purchase-order.barang-masuk', $po->id), $this->payloadMasuk([
                    [$item, 1, ''],
                ]))
                ->assertRedirect(route('admin.purchase-order.detail', $po->id))
                ->assertSessionHas('error', 'Perubahan status tidak valid');

            $this->assertSame($status, $po->refresh()->status);
        }

        $this->assertSame(0, $m->refresh()->stok_fisik);
        $this->assertSame(0, GoodsReceipt::count());
    }

    public function test_barang_masuk_browser_404_dan_hanya_admin_scm(): void
    {
        $m = $this->varian('M');
        $po = $this->po([['variant' => $m, 'quantity' => 1]]);
        $item = $po->purchaseOrderItems->first();
        $payload = $this->payloadMasuk([[$item, 1, '']]);

        $this->post(route('admin.purchase-order.barang-masuk', $po->id), $payload)
            ->assertRedirect(route('login'));

        $this->actingAs($this->adminScm())
            ->post('/admin/purchase-order/999999/barang-masuk', $payload)
            ->assertNotFound();

        $this->actingAs($this->adminEcommerce())
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->post(route('admin.purchase-order.barang-masuk', $po->id), $payload)
            ->assertForbidden();

        $this->assertSame('diproses_distributor', $po->refresh()->status);
        $this->assertSame(0, $m->refresh()->stok_fisik);
        $this->assertSame(0, GoodsReceipt::count());
    }
}
