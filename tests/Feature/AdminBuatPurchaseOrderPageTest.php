<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-S-03 (3/6): halaman Buat Purchase Order Admin SCM.
 * FR-SCM-03 #1 (UC-49): Admin SCM memilih distributor, mengisi item
 * (varian, jumlah, harga beli), melihat total biaya dihitung otomatis, dan
 * menambahkan catatan. Kontrak JSON lama tetap utuh lewat content negotiation.
 */
class AdminBuatPurchaseOrderPageTest extends TestCase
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
        string $ukuran,
        string $warna = 'Hitam',
    ): Variant {
        return $produk->variants()->create([
            'sku' => $sku,
            'ukuran' => $ukuran,
            'warna' => $warna,
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 5,
            'stok_direservasi' => 0,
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
    // Halaman form Buat PO
    // ------------------------------------------------------------------

    public function test_halaman_buat_po_merender_layout_sidebar_form_dan_pilihan_data(): void
    {
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $l = $this->varian($produk, 'TOTE-L-HITAM', 'L');

        $kain = $this->distributor('CV Kain Nusantara', '081234567890');
        $jaya = $this->distributor('Toko Bahan Jaya', '082111222333');

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order/buat')
            ->assertOk()
            ->assertViewIs('scm.po.create')
            ->assertSee('data-halaman-po-buat', false)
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
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="file-text"]', $aktif));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Buat Purchase Order', $this->teks($h1));

        $breadcrumb = $this->satu($xpath, '//nav[@aria-label="Breadcrumb"]');
        $this->assertNotNull($breadcrumb);
        $this->assertStringContainsString('Buat Purchase Order', $this->teks($breadcrumb));

        $kembali = $this->satu($xpath, '//a[@data-po-kembali]');
        $this->assertNotNull($kembali);
        $this->assertSame(route('admin.purchase-order.index'), $kembali->getAttribute('href'));
        $this->assertStringContainsString('Kembali ke Purchase Order', $this->teks($kembali));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="arrow-left"]', $kembali));

        $form = $this->satu($xpath, '//form[@data-form-po]');
        $this->assertNotNull($form);
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertSame(route('admin.purchase-order.simpan'), $form->getAttribute('action'));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_token"]', $form));

        $this->assertStringContainsString('* wajib diisi', $this->teks($form));

        $pilihDistributor = $this->satu($xpath, './/select[@name="distributor_id"]', $form);
        $this->assertNotNull($pilihDistributor);
        $this->assertSame('po-distributor', $pilihDistributor->getAttribute('id'));
        $this->assertTrue($pilihDistributor->hasAttribute('required'));
        $this->assertSame('true', $pilihDistributor->getAttribute('aria-required'));

        $opsiDistributor = $xpath->query('.//option', $pilihDistributor);
        $this->assertNotFalse($opsiDistributor);
        $this->assertSame('', $opsiDistributor->item(0)?->getAttribute('value'));
        $this->assertStringContainsString('Pilih distributor', $this->teks($opsiDistributor->item(0)));

        $labelDistributor = [];
        foreach ($opsiDistributor as $opsi) {
            if ($opsi->getAttribute('value') !== '') {
                $labelDistributor[$opsi->getAttribute('value')] = $this->teks($opsi);
            }
        }

        $this->assertArrayHasKey((string) $kain->id, $labelDistributor);
        $this->assertArrayHasKey((string) $jaya->id, $labelDistributor);
        $this->assertStringContainsString('CV Kain Nusantara', $labelDistributor[(string) $kain->id]);
        $this->assertStringContainsString('081234567890', $labelDistributor[(string) $kain->id]);
        $this->assertStringContainsString('Toko Bahan Jaya', $labelDistributor[(string) $jaya->id]);
        $this->assertStringContainsString('082111222333', $labelDistributor[(string) $jaya->id]);

        $baris = $this->satu($xpath, './/*[@data-po-item="0"]', $form);
        $this->assertNotNull($baris);

        $pilihVarian = $this->satu($xpath, './/select[@name="items[0][variant_id]"]', $baris);
        $this->assertNotNull($pilihVarian);
        $this->assertTrue($pilihVarian->hasAttribute('required'));

        $labelVarian = [];
        foreach ($xpath->query('.//option', $pilihVarian) as $opsi) {
            $labelVarian[$opsi->getAttribute('value')] = $this->teks($opsi);
        }

        $this->assertArrayHasKey((string) $m->id, $labelVarian);
        $this->assertArrayHasKey((string) $l->id, $labelVarian);
        $this->assertStringContainsString('Tote Bag', $labelVarian[(string) $m->id]);
        $this->assertStringContainsString('TOTE-M-HITAM', $labelVarian[(string) $m->id]);
        $this->assertStringContainsString('M / Hitam', $labelVarian[(string) $m->id]);

        $jumlah = $this->satu($xpath, './/input[@name="items[0][quantity]"]', $baris);
        $this->assertNotNull($jumlah);
        $this->assertSame('number', $jumlah->getAttribute('type'));
        $this->assertSame('1', $jumlah->getAttribute('min'));
        $this->assertTrue($jumlah->hasAttribute('required'));

        $hargaBeli = $this->satu($xpath, './/input[@name="items[0][harga_beli]"]', $baris);
        $this->assertNotNull($hargaBeli);
        $this->assertSame('number', $hargaBeli->getAttribute('type'));
        $this->assertSame('0', $hargaBeli->getAttribute('min'));
        $this->assertTrue($hargaBeli->hasAttribute('required'));

        $subtotal = $this->satu($xpath, './/*[@data-po-subtotal]', $baris);
        $this->assertNotNull($subtotal);
        $this->assertSame('Rp0', $this->teks($subtotal));

        $hapus = $this->satu($xpath, './/button[@data-po-hapus-baris]', $baris);
        $this->assertNotNull($hapus);
        $this->assertSame('button', $hapus->getAttribute('type'));
        $this->assertTrue($hapus->hasAttribute('disabled'));
        $this->assertStringContainsString('min-h-[44px]', $hapus->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="trash-2"]', $hapus));

        $tambah = $this->satu($xpath, './/button[@data-po-tambah-baris]', $form);
        $this->assertNotNull($tambah);
        $this->assertSame('button', $tambah->getAttribute('type'));
        $this->assertStringContainsString('Tambah Item', $this->teks($tambah));
        $this->assertStringContainsString('min-h-[44px]', $tambah->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="plus"]', $tambah));

        $template = $this->satu($xpath, '//template[@data-po-template-item]');
        $this->assertNotNull($template);
        $this->assertNotNull($this->satu(
            $xpath,
            './/select[@name="items[__INDEX__][variant_id]"]',
            $template
        ));
        $this->assertNotNull($this->satu(
            $xpath,
            './/input[@name="items[__INDEX__][quantity]"]',
            $template
        ));
        $this->assertNotNull($this->satu(
            $xpath,
            './/input[@name="items[__INDEX__][harga_beli]"]',
            $template
        ));
        $templateHapus = $this->satu($xpath, './/button[@data-po-hapus-baris]', $template);
        $this->assertNotNull($templateHapus);
        $this->assertFalse($templateHapus->hasAttribute('disabled'));

        $total = $this->satu($xpath, '//*[@data-po-total]');
        $this->assertNotNull($total);
        $this->assertSame('Rp0', $this->teks($total));

        $catatan = $this->satu($xpath, './/textarea[@name="catatan"]', $form);
        $this->assertNotNull($catatan);
        $this->assertSame('po-catatan', $catatan->getAttribute('id'));
        $this->assertNotNull($this->satu($xpath, './/label[@for="po-catatan"]', $form));

        $simpan = $this->satu($xpath, './/button[@type="submit"]', $form);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Purchase Order', $this->teks($simpan));
        $this->assertStringContainsString('min-h-[44px]', $simpan->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="save"]', $simpan));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-loading]', $simpan));

        $batal = $this->satu($xpath, './/a[@href="'.route('admin.purchase-order.index').'"]', $form);
        $this->assertNotNull($batal);
        $this->assertSame('Batal', $this->teks($batal));
        $this->assertStringContainsString('min-h-[44px]', $batal->getAttribute('class'));
    }

    public function test_daftar_po_menampilkan_tombol_buat_po(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $tautan = $this->satu($xpath, '//a[@data-po-buat]');
        $this->assertNotNull($tautan);
        $this->assertSame(route('admin.purchase-order.buat'), $tautan->getAttribute('href'));
        $this->assertStringContainsString('Buat PO', $this->teks($tautan));
        $this->assertStringContainsString('min-h-[44px]', $tautan->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="plus"]', $tautan));
    }

    public function test_form_buat_po_saat_belum_ada_distributor_dan_varian_menampilkan_pesan_kosong(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order/buat')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $pilihDistributor = $this->satu($xpath, '//select[@name="distributor_id"]');
        $this->assertNotNull($pilihDistributor);
        $this->assertStringContainsString(
            'Belum ada distributor tersedia',
            $this->teks($pilihDistributor)
        );

        $tautanDistributor = $this->satu($xpath, '//a[@data-po-tautan-distributor]');
        $this->assertNotNull($tautanDistributor);
        $this->assertSame(route('admin.distributor.index'), $tautanDistributor->getAttribute('href'));

        $pilihVarian = $this->satu($xpath, '//select[@name="items[0][variant_id]"]');
        $this->assertNotNull($pilihVarian);
        $this->assertStringContainsString(
            'Belum ada varian tersedia',
            $this->teks($pilihVarian)
        );

        $simpan = $this->satu($xpath, '//form[@data-form-po]//button[@type="submit"]');
        $this->assertNotNull($simpan);
        $this->assertTrue($simpan->hasAttribute('disabled'));
    }

    // ------------------------------------------------------------------
    // Aksi browser
    // ------------------------------------------------------------------

    public function test_browser_membuat_po_multi_item_redirect_ke_daftar_dan_flash_sukses(): void
    {
        $admin = $this->adminScm();
        $distributor = $this->distributor();
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $l = $this->varian($produk, 'TOTE-L-HITAM', 'L');

        $this->actingAs($admin)
            ->post('/admin/purchase-order', [
                'distributor_id' => $distributor->id,
                'catatan' => 'Restock mingguan',
                'items' => [
                    ['variant_id' => $m->id, 'quantity' => '10', 'harga_beli' => '15000'],
                    ['variant_id' => $l->id, 'quantity' => '5', 'harga_beli' => '20000'],
                ],
            ])
            ->assertRedirect(route('admin.purchase-order.index'))
            ->assertSessionHas('success', 'Purchase Order berhasil dibuat');

        $po = PurchaseOrder::with('purchaseOrderItems')->sole();
        $this->assertSame($distributor->id, $po->distributor_id);
        $this->assertSame('dibuat', $po->status);
        $this->assertSame(250000, $po->total_biaya);
        $this->assertSame('Restock mingguan', $po->catatan);
        $this->assertStringStartsWith('PO-', $po->nomor_po);
        $this->assertCount(2, $po->purchaseOrderItems);
        $this->assertSame(5, $m->refresh()->stok_fisik);
        $this->assertSame(5, $l->refresh()->stok_fisik);
        $this->assertSame(0, StockMovement::count());

        $response = $this->actingAs($admin)
            ->get(route('admin.purchase-order.index'))
            ->assertOk()
            ->assertSee('data-admin-flash', false)
            ->assertSee('Purchase Order berhasil dibuat');

        $xpath = $this->xpath($response->getContent());
        $flash = $this->satu($xpath, '//*[@data-admin-flash]');
        $this->assertNotNull($flash);
        $this->assertSame('success', $flash->getAttribute('data-variant'));
        $this->assertNotNull($this->satu($xpath, '//tr[@data-baris-po="'.$po->id.'"]'));
    }

    public function test_browser_validasi_buat_po_mengembalikan_isian_dan_galat_indonesia(): void
    {
        $admin = $this->adminScm();
        $distributor = $this->distributor();
        $varian = $this->varian($this->produk(), 'TOTE-M-HITAM', 'M');

        $this->actingAs($admin)
            ->from('/admin/purchase-order/buat')
            ->post('/admin/purchase-order', ['catatan' => ''])
            ->assertRedirect('/admin/purchase-order/buat')
            ->assertSessionHasErrors([
                'distributor_id' => 'Distributor wajib dipilih',
                'items' => 'Item Purchase Order wajib diisi',
            ]);

        $payload = [
            '_form' => 'buat-po',
            'distributor_id' => $distributor->id,
            'catatan' => 'Catatan lama',
            'items' => [
                ['variant_id' => $varian->id, 'quantity' => '2', 'harga_beli' => '15000'],
                ['variant_id' => '', 'quantity' => '0', 'harga_beli' => '-1'],
            ],
        ];

        $response = $this->actingAs($admin)
            ->from('/admin/purchase-order/buat')
            ->followingRedirects()
            ->post('/admin/purchase-order', $payload)
            ->assertOk();

        $this->assertSame(0, PurchaseOrder::count());

        $xpath = $this->xpath($response->getContent());

        $form = $this->satu($xpath, '//form[@data-form-po]');
        $this->assertNotNull($form);

        $pilihDistributor = $this->satu($xpath, './/select[@name="distributor_id"]', $form);
        $this->assertNotNull($pilihDistributor);
        $opsiTerpilih = $this->satu(
            $xpath,
            './/option[@value="'.$distributor->id.'"]',
            $pilihDistributor
        );
        $this->assertNotNull($opsiTerpilih);
        $this->assertTrue($opsiTerpilih->hasAttribute('selected'));

        $catatan = $this->satu($xpath, './/textarea[@name="catatan"]', $form);
        $this->assertNotNull($catatan);
        $this->assertSame('Catatan lama', $this->teks($catatan));

        $barisPertama = $this->satu($xpath, './/*[@data-po-item="0"]', $form);
        $this->assertNotNull($barisPertama);
        $this->assertNotNull($this->satu(
            $xpath,
            './/option[@value="'.$varian->id.'"][@selected]',
            $this->satu($xpath, './/select[@name="items[0][variant_id]"]', $barisPertama)
        ));
        $this->assertSame(
            '2',
            $this->satu($xpath, './/input[@name="items[0][quantity]"]', $barisPertama)?->getAttribute('value')
        );
        $this->assertSame(
            '15000',
            $this->satu($xpath, './/input[@name="items[0][harga_beli]"]', $barisPertama)?->getAttribute('value')
        );
        $this->assertSame('Rp30.000', $this->teks($this->satu($xpath, './/*[@data-po-subtotal]', $barisPertama)));

        $galatPertama = $this->satu($xpath, './/*[@data-galat-po="items.0.variant_id"]', $barisPertama);
        $this->assertNotNull($galatPertama);
        $this->assertTrue($galatPertama->hasAttribute('hidden'));

        $barisKedua = $this->satu($xpath, './/*[@data-po-item="1"]', $form);
        $this->assertNotNull($barisKedua);

        $pilihVarianKedua = $this->satu($xpath, './/select[@name="items[1][variant_id]"]', $barisKedua);
        $this->assertNotNull($pilihVarianKedua);
        $this->assertSame('true', $pilihVarianKedua->getAttribute('aria-invalid'));

        $jumlahKedua = $this->satu($xpath, './/input[@name="items[1][quantity]"]', $barisKedua);
        $this->assertNotNull($jumlahKedua);
        $this->assertSame('0', $jumlahKedua->getAttribute('value'));
        $this->assertSame('true', $jumlahKedua->getAttribute('aria-invalid'));

        $hargaKedua = $this->satu($xpath, './/input[@name="items[1][harga_beli]"]', $barisKedua);
        $this->assertNotNull($hargaKedua);
        $this->assertSame('-1', $hargaKedua->getAttribute('value'));
        $this->assertSame('true', $hargaKedua->getAttribute('aria-invalid'));

        $galat = [
            'items.1.variant_id' => 'Varian wajib dipilih',
            'items.1.quantity' => 'Jumlah minimal 1',
            'items.1.harga_beli' => 'Harga beli minimal 0',
        ];

        foreach ($galat as $kunci => $pesan) {
            $elemen = $this->satu($xpath, './/*[@data-galat-po="'.$kunci.'"]', $barisKedua);
            $this->assertNotNull($elemen, "Galat {$kunci} tidak ditemukan.");
            $this->assertFalse($elemen->hasAttribute('hidden'));
            $this->assertStringContainsString($pesan, $this->teks($elemen));
            $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $elemen));
        }

        $total = $this->satu($xpath, '//*[@data-po-total]');
        $this->assertNotNull($total);
        $this->assertSame('Rp30.000', $this->teks($total));

        // Baris kedua tetap ditampilkan dengan nilai lama, tombol hapus aktif
        // karena sekarang ada lebih dari satu baris.
        $hapusKedua = $this->satu($xpath, './/button[@data-po-hapus-baris]', $barisKedua);
        $this->assertNotNull($hapusKedua);
        $this->assertFalse($hapusKedua->hasAttribute('disabled'));
    }

    public function test_halaman_buat_po_hanya_admin_scm(): void
    {
        $this->get('/admin/purchase-order/buat')->assertRedirect(route('login'));

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/purchase-order/buat')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/purchase-order/buat')
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->get('/admin/purchase-order/buat')
            ->assertOk();
    }
}
