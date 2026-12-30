<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Distributor;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-ADM-S-03 (2/6): halaman Data Distributor Admin SCM.
 * FR-SCM-04 #2 (UC-52): Admin SCM melihat daftar distributor, menambah dan
 * mengubah nama toko, nomor WhatsApp, serta daftar varian yang biasa disuplai,
 * lalu melihat riwayat PO per distributor. Kontrak JSON lama tetap utuh.
 */
class AdminDistributorPageTest extends TestCase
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

    private function produk(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'is_aktif' => true,
        ]);
    }

    private function varian(Product $produk, string $sku, string $ukuran, string $warna = 'Hitam'): Variant
    {
        return $produk->variants()->create([
            'sku' => $sku,
            'ukuran' => $ukuran,
            'warna' => $warna,
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 0,
            'stok_direservasi' => 0,
        ]);
    }

    private function distributor(string $nama = 'CV Kain Nusantara', string $noHp = '081234567890'): Distributor
    {
        return Distributor::create([
            'nama_toko' => $nama,
            'no_hp' => $noHp,
        ]);
    }

    private function po(Distributor $distributor, string $nomor, string $status = 'dibuat', int $total = 150000): PurchaseOrder
    {
        return PurchaseOrder::create([
            'distributor_id' => $distributor->id,
            'nomor_po' => $nomor,
            'status' => $status,
            'total_biaya' => $total,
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
    // Daftar distributor
    // ------------------------------------------------------------------

    public function test_daftar_distributor_merender_layout_sidebar_tabel_dan_dialog_tambah(): void
    {
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $l = $this->varian($produk, 'TOTE-L-HITAM', 'L');

        $kain = $this->distributor('CV Kain Nusantara', '081234567890');
        $kain->variants()->sync([$m->id, $l->id]);
        $this->po($kain, 'PO-20260105-AAAA0001');

        $jaya = $this->distributor('Toko Bahan Jaya', '082111222333');

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/distributor')
            ->assertOk()
            ->assertViewIs('scm.distributor.index')
            ->assertSee('data-halaman-distributor', false)
            ->assertSee('Admin SCM')
            ->assertSee('Navigasi Admin SCM', false)
            ->assertDontSee('Navigasi Admin Ecommerce', false);

        $xpath = $this->xpath($response->getContent());

        $sidebar = $this->satu($xpath, '//*[@data-admin-sidebar]');
        $this->assertNotNull($sidebar);

        $aktif = $this->satu($xpath, './/a[@aria-current="page"]', $sidebar);
        $this->assertNotNull($aktif);
        $this->assertSame('Data Distributor', $aktif->getAttribute('aria-label'));
        $this->assertSame(route('admin.distributor.index'), $aktif->getAttribute('href'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="users"]', $aktif));

        $menuPo = $this->satu($xpath, './/a[@aria-label="Purchase Order (PO)"]', $sidebar);
        $this->assertNotNull($menuPo);
        $this->assertSame(route('admin.purchase-order.index'), $menuPo->getAttribute('href'));
        $this->assertFalse($menuPo->hasAttribute('aria-current'));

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
        $this->assertSame('Data Distributor', $this->teks($h1));

        $tombolTambah = $this->satu($xpath, '//button[@data-distributor-buka]');
        $this->assertNotNull($tombolTambah);
        $this->assertSame('dialog-distributor-baru', $tombolTambah->getAttribute('aria-controls'));
        $this->assertSame('false', $tombolTambah->getAttribute('aria-expanded'));
        $this->assertStringContainsString('min-h-[44px]', $tombolTambah->getAttribute('class'));
        $this->assertStringContainsString('Tambah Distributor', $this->teks($tombolTambah));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="plus"]', $tombolTambah));

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-distributor]');
        $this->assertNotNull($dialog);
        $this->assertSame('dialog-distributor-baru', $dialog->getAttribute('id'));
        $this->assertSame('false', $dialog->getAttribute('data-terbuka'));
        $this->assertFalse($dialog->hasAttribute('open'));
        $this->assertStringContainsString('Tambah Distributor', $this->teks($dialog));

        $form = $this->satu($xpath, './/form[@data-form-distributor]', $dialog);
        $this->assertNotNull($form);
        $this->assertSame(route('admin.distributor.simpan'), $form->getAttribute('action'));
        $this->assertNotNull($this->satu($xpath, './/input[@name="nama_toko"]', $form));
        $this->assertNotNull($this->satu($xpath, './/input[@name="no_hp"]', $form));
        $this->assertNotNull($this->satu($xpath, ".//input[@name=\"variant_ids[]\" and @value=\"{$m->id}\"]", $form));
        $this->assertNotNull($this->satu($xpath, ".//input[@name=\"variant_ids[]\" and @value=\"{$l->id}\"]", $form));

        $tabel = $this->satu($xpath, '//table[@data-tabel-distributor]');
        $this->assertNotNull($tabel);

        $kolom = [];
        foreach ($xpath->query('.//thead//th', $tabel) as $th) {
            $kolom[] = $this->teks($th);
        }
        $this->assertSame(['Nama Toko', 'Kontak WhatsApp', 'Varian Disuplai', 'Jumlah PO', 'Aksi'], $kolom);

        $region = $this->satu($xpath, '//*[@data-tabel-distributor-wrapper]//*[@role="region"]');
        $this->assertNotNull($region);
        $this->assertSame('Tabel data distributor', $region->getAttribute('aria-label'));
        $this->assertSame('0', $region->getAttribute('tabindex'));

        $skeleton = $this->satu($xpath, '//*[@data-distributor-skeleton]');
        $this->assertNotNull($skeleton);
        $this->assertNotNull($skeleton->getAttribute('hidden'));
        $this->assertSame(
            'Memuat data distributor',
            $this->satu($xpath, './/*[@data-skeleton-tabel]', $skeleton)?->getAttribute('aria-label')
        );

        // Urut nama toko A-Z.
        $urutan = [];
        foreach ($xpath->query('//tr[@data-baris-distributor]') as $baris) {
            $urutan[] = $baris->getAttribute('data-baris-distributor');
        }
        $this->assertSame([(string) $kain->id, (string) $jaya->id], $urutan);

        $barisKain = $this->satu($xpath, ".//tr[@data-baris-distributor=\"{$kain->id}\"]", $tabel);
        $this->assertNotNull($barisKain);
        $teksKain = $this->teks($barisKain);
        $this->assertStringContainsString('CV Kain Nusantara', $teksKain);
        $this->assertStringContainsString('081234567890', $teksKain);
        $this->assertStringContainsString('2 varian', $teksKain);
        $this->assertStringContainsString('1 PO', $teksKain);

        $detail = $this->satu($xpath, ".//a[@data-detail-distributor=\"{$kain->id}\"]", $barisKain);
        $this->assertNotNull($detail);
        $this->assertSame(route('admin.distributor.detail', $kain->id), $detail->getAttribute('href'));
        $this->assertSame('Lihat detail distributor CV Kain Nusantara', $detail->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="eye"]', $detail));
        $this->assertStringContainsString('min-h-[44px]', $detail->getAttribute('class'));

        $ubah = $this->satu($xpath, ".//a[@data-ubah-distributor=\"{$kain->id}\"]", $barisKain);
        $this->assertNotNull($ubah);
        $this->assertSame(route('admin.distributor.edit', $kain->id), $ubah->getAttribute('href'));
        $this->assertSame('Ubah distributor CV Kain Nusantara', $ubah->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="pencil"]', $ubah));
        $this->assertStringContainsString('min-h-[44px]', $ubah->getAttribute('class'));

        $barisJaya = $this->satu($xpath, ".//tr[@data-baris-distributor=\"{$jaya->id}\"]", $tabel);
        $this->assertNotNull($barisJaya);
        $this->assertStringContainsString('0 varian', $this->teks($barisJaya));
        $this->assertStringContainsString('0 PO', $this->teks($barisJaya));
    }

    public function test_daftar_distributor_kosong_menampilkan_empty_state_dan_tetap_bisa_menambah(): void
    {
        $response = $this->actingAs($this->adminScm())
            ->get('/admin/distributor')
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-distributor-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada distributor', $this->teks($kosong));
        $this->assertStringContainsString(
            'Tambahkan distributor agar Purchase Order restock dapat dibuat.',
            $this->teks($kosong)
        );
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-distributor]'));
        $this->assertNull($this->satu($xpath, '//*[@data-distributor-skeleton]'));
        $this->assertNotNull($this->satu($xpath, '//button[@data-distributor-buka]'));
        $this->assertNotNull($this->satu($xpath, '//dialog[@data-dialog-distributor]'));
    }

    // ------------------------------------------------------------------
    // Tambah distributor (browser)
    // ------------------------------------------------------------------

    public function test_tambah_distributor_dari_browser_menyimpan_dan_redirect_ke_detail(): void
    {
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $l = $this->varian($produk, 'TOTE-L-HITAM', 'L');

        $this->actingAs($this->adminScm())
            ->post('/admin/distributor', [
                '_form' => 'distributor-baru',
                'variant_ids_present' => '1',
                'nama_toko' => 'CV Kain Nusantara',
                'no_hp' => '081234567890',
                'variant_ids' => [$m->id, $l->id],
            ])
            ->assertSessionHasNoErrors();

        $distributor = Distributor::with('variants')->sole();
        $this->assertSame('CV Kain Nusantara', $distributor->nama_toko);
        $this->assertSame('081234567890', $distributor->no_hp);
        $this->assertSame(
            [$m->id, $l->id],
            $distributor->variants->pluck('id')->sort()->values()->all()
        );

        $res = $this->actingAs($this->adminScm())
            ->post('/admin/distributor', [
                '_form' => 'distributor-baru',
                'variant_ids_present' => '1',
                'nama_toko' => 'Toko Bahan Jaya',
                'no_hp' => '082111222333',
            ]);

        $baru = Distributor::where('nama_toko', 'Toko Bahan Jaya')->sole();
        $res->assertRedirect(route('admin.distributor.detail', $baru->id))
            ->assertSessionHas('success', 'Distributor berhasil ditambahkan');
    }

    public function test_validasi_tambah_distributor_di_browser_membuka_kembali_dialog_dengan_galat(): void
    {
        $produk = $this->produk();
        $varian = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $admin = $this->adminScm();
        $payload = [
            '_form' => 'distributor-baru',
            'variant_ids_present' => '1',
            'nama_toko' => 'CV Lama',
            'no_hp' => '',
            'variant_ids' => [999999],
        ];

        $this->actingAs($admin)
            ->from('/admin/distributor')
            ->post('/admin/distributor', $payload)
            ->assertRedirect('/admin/distributor')
            ->assertSessionHasErrors([
                'no_hp' => 'Nomor WhatsApp wajib diisi',
                'variant_ids.0' => 'Varian tidak ditemukan',
            ]);

        $this->assertSame(0, Distributor::count());

        $response = $this->actingAs($admin)
            ->from('/admin/distributor')
            ->followingRedirects()
            ->post('/admin/distributor', $payload)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $dialog = $this->satu($xpath, '//dialog[@data-dialog-distributor]');
        $this->assertNotNull($dialog);
        $this->assertTrue($dialog->hasAttribute('open'));
        $this->assertSame('true', $dialog->getAttribute('data-terbuka'));

        $tombol = $this->satu($xpath, '//button[@data-distributor-buka]');
        $this->assertSame('true', $tombol?->getAttribute('aria-expanded'));

        $form = $this->satu($xpath, './/form[@data-form-distributor]', $dialog);
        $this->assertNotNull($form);
        $this->assertSame('CV Lama', $this->satu($xpath, './/input[@name="nama_toko"]', $form)?->getAttribute('value'));

        $galatHp = $this->satu($xpath, './/*[@data-galat-distributor="no_hp"]', $form);
        $this->assertNotNull($galatHp);
        $this->assertFalse($galatHp->hasAttribute('hidden'));
        $this->assertStringContainsString('Nomor WhatsApp wajib diisi', $this->teks($galatHp));
        $this->assertSame('true', $this->satu($xpath, './/input[@name="no_hp"]', $form)?->getAttribute('aria-invalid'));

        $galatVarian = $this->satu($xpath, './/*[@data-galat-distributor="variant_ids"]', $form);
        $this->assertNotNull($galatVarian);
        $this->assertFalse($galatVarian->hasAttribute('hidden'));
        $this->assertStringContainsString('Varian tidak ditemukan', $this->teks($galatVarian));

        // Galat nama_toko tidak ikut tampil karena isiannya valid.
        $galatNama = $this->satu($xpath, './/*[@data-galat-distributor="nama_toko"]', $form);
        $this->assertNotNull($galatNama);
        $this->assertNotNull($galatNama->getAttribute('hidden'));

        // Checkbox varian pilihan lama tidak ikut dicentang saat validasi gagal.
        $this->assertFalse(
            $this->satu($xpath, ".//input[@name=\"variant_ids[]\" and @value=\"{$varian->id}\"]", $form)
                ->hasAttribute('checked')
        );
    }

    // ------------------------------------------------------------------
    // Detail distributor
    // ------------------------------------------------------------------

    public function test_detail_distributor_menampilkan_kontak_varian_dan_riwayat_po(): void
    {
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $l = $this->varian($produk, 'TOTE-L-HITAM', 'L');

        $distributor = $this->distributor('CV Kain Nusantara', '081234567890');
        $distributor->variants()->sync([$m->id, $l->id]);

        $lama = $this->po($distributor, 'PO-20260105-LAMA0001', 'dikirim', 125000);
        $lama->forceFill(['created_at' => Carbon::parse('2026-01-05 09:00:00', 'Asia/Jakarta')])->saveQuietly();

        $baru = $this->po($distributor, 'PO-20260106-BARU0001', 'selesai', 200000);
        $baru->forceFill(['created_at' => Carbon::parse('2026-01-06 14:30:00', 'Asia/Jakarta')])->saveQuietly();

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/distributor/'.$distributor->id)
            ->assertOk()
            ->assertViewIs('scm.distributor.show')
            ->assertSee('data-halaman-detail-distributor', false);

        $xpath = $this->xpath($response->getContent());

        $kembali = $this->satu($xpath, '//a[@data-kembali-distributor]');
        $this->assertNotNull($kembali);
        $this->assertSame(route('admin.distributor.index'), $kembali->getAttribute('href'));
        $this->assertStringContainsString('Kembali ke Data Distributor', $this->teks($kembali));
        $this->assertStringContainsString('min-h-[44px]', $kembali->getAttribute('class'));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertSame('CV Kain Nusantara', $this->teks($h1));
        $this->assertStringContainsString('081234567890', $this->teks($this->satu($xpath, '//*[@data-kontak-distributor]')));

        $ubah = $this->satu($xpath, '//a[@data-ubah-distributor]');
        $this->assertNotNull($ubah);
        $this->assertSame(route('admin.distributor.edit', $distributor->id), $ubah->getAttribute('href'));
        $this->assertStringContainsString('Ubah Distributor', $this->teks($ubah));

        $daftarVarian = $this->satu($xpath, '//*[@data-varian-distributor]');
        $this->assertNotNull($daftarVarian);
        $teksVarian = $this->teks($daftarVarian);
        $this->assertStringContainsString('Tote Bag', $teksVarian);
        $this->assertStringContainsString('TOTE-M-HITAM', $teksVarian);
        $this->assertStringContainsString('TOTE-L-HITAM', $teksVarian);
        $this->assertStringContainsString('M / Hitam', $teksVarian);
        $this->assertStringContainsString('L / Hitam', $teksVarian);

        $tabel = $this->satu($xpath, '//table[@data-tabel-riwayat-po]');
        $this->assertNotNull($tabel);
        $this->assertSame(
            'Tabel riwayat PO distributor',
            $this->satu($xpath, '//*[@aria-label="Tabel riwayat PO distributor"]')?->getAttribute('aria-label')
        );

        $kolom = [];
        foreach ($xpath->query('.//thead//th', $tabel) as $th) {
            $kolom[] = $this->teks($th);
        }
        $this->assertSame(['Nomor PO', 'Total', 'Status', 'Tanggal', 'Aksi'], $kolom);

        $urutan = [];
        foreach ($xpath->query('//tr[@data-baris-riwayat-po]') as $baris) {
            $urutan[] = $baris->getAttribute('data-baris-riwayat-po');
        }
        $this->assertSame([(string) $baru->id, (string) $lama->id], $urutan);

        $barisBaru = $this->satu($xpath, ".//tr[@data-baris-riwayat-po=\"{$baru->id}\"]", $tabel);
        $this->assertNotNull($barisBaru);
        $teksBaru = $this->teks($barisBaru);
        $this->assertStringContainsString('PO-20260106-BARU0001', $teksBaru);
        $this->assertStringContainsString('Rp200.000', $teksBaru);
        $this->assertStringContainsString('06/01/2026 14:30 WIB', $teksBaru);
        $this->assertStringContainsString('Selesai', $teksBaru);

        $chip = $this->satu($xpath, './/*[@data-status-chip]', $barisBaru);
        $this->assertNotNull($chip);
        $this->assertSame('po', $chip->getAttribute('data-domain'));
        $this->assertSame('selesai', $chip->getAttribute('data-status'));

        $detailPo = $this->satu($xpath, ".//a[@data-detail-po=\"{$baru->id}\"]", $barisBaru);
        $this->assertNotNull($detailPo);
        $this->assertSame(route('admin.purchase-order.detail', $baru->id), $detailPo->getAttribute('href'));
        $this->assertSame('Lihat detail PO PO-20260106-BARU0001', $detailPo->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $detailPo->getAttribute('class'));
    }

    public function test_detail_distributor_tanpa_varian_dan_po_menampilkan_empty_state(): void
    {
        $distributor = $this->distributor();

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/distributor/'.$distributor->id)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $kosongVarian = $this->satu($xpath, '//*[@data-varian-kosong]');
        $this->assertNotNull($kosongVarian);
        $this->assertStringContainsString('Belum ada varian yang disuplai', $this->teks($kosongVarian));

        $kosongPo = $this->satu($xpath, '//*[@data-riwayat-po-kosong]');
        $this->assertNotNull($kosongPo);
        $this->assertStringContainsString('Belum ada Purchase Order', $this->teks($kosongPo));
        $this->assertNull($this->satu($xpath, '//table[@data-tabel-riwayat-po]'));
    }

    public function test_detail_dan_ubah_distributor_404_untuk_browser(): void
    {
        $this->actingAs($this->adminScm())
            ->get('/admin/distributor/999999')
            ->assertNotFound();

        $this->actingAs($this->adminScm())
            ->get('/admin/distributor/999999/ubah')
            ->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Ubah distributor (browser)
    // ------------------------------------------------------------------

    public function test_halaman_ubah_distributor_menampilkan_form_terisi_dan_menyimpan_perubahan(): void
    {
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $l = $this->varian($produk, 'TOTE-L-HITAM', 'L');

        $distributor = $this->distributor('Lama', '0811');
        $distributor->variants()->sync([$m->id]);

        $response = $this->actingAs($this->adminScm())
            ->get('/admin/distributor/'.$distributor->id.'/ubah')
            ->assertOk()
            ->assertViewIs('scm.distributor.edit')
            ->assertSee('data-halaman-distributor-ubah', false);

        $xpath = $this->xpath($response->getContent());

        $h1 = $this->satu($xpath, '//h1');
        $this->assertSame('Ubah Distributor', $this->teks($h1));

        $form = $this->satu($xpath, '//form[@data-form-distributor]');
        $this->assertNotNull($form);
        $this->assertSame(route('admin.distributor.ubah', $distributor->id), $form->getAttribute('action'));
        $this->assertSame('PUT', $this->satu($xpath, './/input[@name="_method"]', $form)?->getAttribute('value'));
        $this->assertSame('Lama', $this->satu($xpath, './/input[@name="nama_toko"]', $form)?->getAttribute('value'));
        $this->assertSame('0811', $this->satu($xpath, './/input[@name="no_hp"]', $form)?->getAttribute('value'));

        $cbM = $this->satu($xpath, ".//input[@name=\"variant_ids[]\" and @value=\"{$m->id}\"]", $form);
        $cbL = $this->satu($xpath, ".//input[@name=\"variant_ids[]\" and @value=\"{$l->id}\"]", $form);
        $this->assertTrue($cbM?->hasAttribute('checked'));
        $this->assertFalse($cbL?->hasAttribute('checked'));

        $res = $this->actingAs($this->adminScm())
            ->put('/admin/distributor/'.$distributor->id, [
                '_form' => 'distributor-ubah',
                'variant_ids_present' => '1',
                'nama_toko' => 'CV Kain Baru',
                'no_hp' => '082233445566',
                'variant_ids' => [$l->id],
            ]);

        $res->assertRedirect(route('admin.distributor.detail', $distributor->id))
            ->assertSessionHas('success', 'Distributor berhasil diperbarui');

        $distributor->refresh();
        $this->assertSame('CV Kain Baru', $distributor->nama_toko);
        $this->assertSame('082233445566', $distributor->no_hp);
        $this->assertSame([$l->id], $distributor->variants()->pluck('variants.id')->all());

        // Form browser tanpa centang varian mengosongkan daftar varian.
        $this->actingAs($this->adminScm())
            ->put('/admin/distributor/'.$distributor->id, [
                '_form' => 'distributor-ubah',
                'variant_ids_present' => '1',
                'nama_toko' => 'CV Kain Baru',
                'no_hp' => '082233445566',
            ])
            ->assertRedirect(route('admin.distributor.detail', $distributor->id));

        $this->assertSame(0, $distributor->variants()->count());
    }

    public function test_validasi_ubah_distributor_di_browser_menampilkan_galat_dan_isian_lama(): void
    {
        $produk = $this->produk();
        $m = $this->varian($produk, 'TOTE-M-HITAM', 'M');
        $distributor = $this->distributor('Lama', '0811');
        $distributor->variants()->sync([$m->id]);

        $editUrl = route('admin.distributor.edit', $distributor->id);
        $admin = $this->adminScm();
        $payload = [
            '_form' => 'distributor-ubah',
            'variant_ids_present' => '1',
            'nama_toko' => '',
            'no_hp' => '0899',
            'variant_ids' => [$m->id],
        ];

        $this->actingAs($admin)
            ->from($editUrl)
            ->put('/admin/distributor/'.$distributor->id, $payload)
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors(['nama_toko' => 'Nama toko wajib diisi']);

        $response = $this->actingAs($admin)
            ->from($editUrl)
            ->followingRedirects()
            ->put('/admin/distributor/'.$distributor->id, $payload)
            ->assertOk();

        $xpath = $this->xpath($response->getContent());
        $form = $this->satu($xpath, '//form[@data-form-distributor]');
        $this->assertNotNull($form);

        $galat = $this->satu($xpath, './/*[@data-galat-distributor="nama_toko"]', $form);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Nama toko wajib diisi', $this->teks($galat));
        $this->assertSame('true', $this->satu($xpath, './/input[@name="nama_toko"]', $form)?->getAttribute('aria-invalid'));

        $this->assertSame('0899', $this->satu($xpath, './/input[@name="no_hp"]', $form)?->getAttribute('value'));
        $this->assertTrue(
            $this->satu($xpath, ".//input[@name=\"variant_ids[]\" and @value=\"{$m->id}\"]", $form)
                ?->hasAttribute('checked')
        );

        // Data di database tidak berubah.
        $distributor->refresh();
        $this->assertSame('Lama', $distributor->nama_toko);
        $this->assertSame('0811', $distributor->no_hp);
    }

    // ------------------------------------------------------------------
    // Hak akses
    // ------------------------------------------------------------------

    public function test_halaman_distributor_hanya_admin_scm(): void
    {
        $distributor = $this->distributor();

        $this->get('/admin/distributor')->assertRedirect(route('login'));

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/distributor')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/distributor/'.$distributor->id)
            ->assertForbidden();

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/distributor/'.$distributor->id.'/ubah')
            ->assertForbidden();

        $this->actingAs($this->adminScm())
            ->get('/admin/distributor')
            ->assertOk();
    }
}
