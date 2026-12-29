<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S-ADM-E-05 (3/4): halaman Kelola Voucher untuk Admin Ecommerce.
 * FR-CKOT-03 #1-#8 (user-story.md:481-497): tabel CMP-14, form tambah/ubah
 * dengan kartu pratinjau CMP-16, validasi per field, aktif/nonaktif, hapus
 * dengan konfirmasi CMP-09 (dan tawaran nonaktifkan bila sudah dipakai), serta
 * modal detail berisi sisa kuota + daftar pemakaian. Kontrak JSON lama tetap
 * utuh lewat content negotiation.
 */
class AdminVoucherPageTest extends TestCase
{
    use RefreshDatabase;

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Ecommerce']);
    }

    /** @param  array<string, mixed>  $ganti */
    private function payload(array $ganti = []): array
    {
        return array_merge([
            'kode' => 'DISKON10',
            'jenis_potongan' => 'nominal',
            'nilai_potongan' => 5000,
            'batas_maksimal_potongan' => null,
            'minimal_belanja' => 0,
            'tanggal_mulai' => '2026-01-01',
            'tanggal_berakhir' => '2026-01-31',
            'kuota_total' => 10,
            'batas_pemakaian_per_user' => 1,
        ], $ganti);
    }

    /** @param  array<string, mixed>  $ganti */
    private function voucher(array $ganti = []): Voucher
    {
        return Voucher::create(array_merge($this->payload(), ['is_aktif' => true], $ganti));
    }

    private function order(
        Voucher $voucher,
        User $pembeli,
        string $nomor = 'INV-VOUCHER-1',
        int $diskon = 5000,
    ): Order {
        return Order::create([
            'user_id' => $pembeli->id,
            'voucher_id' => $voucher->id,
            'nomor_pesanan' => $nomor,
            'status' => 'diproses',
            'subtotal_barang' => 20000,
            'ongkir' => 8000,
            'diskon_voucher' => $diskon,
            'total' => 20000 + 8000 - $diskon,
            'nama_penerima' => $pembeli->name,
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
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

    private function assertGalatTersembunyi(\DOMXPath $xpath, \DOMElement $form, string $field, string $idPrefix): void
    {
        $id = 'voucher-galat-'.$idPrefix.'-'.$field;
        $kotak = $this->satu(
            $xpath,
            './/*[@data-galat-voucher="'.$field.'"][@id="'.$id.'"][@role="alert"]',
            $form
        );

        $this->assertNotNull($kotak, "Kotak galat {$field} tidak ada.");
        $this->assertTrue($kotak->hasAttribute('hidden'), "Kotak galat {$field} seharusnya tersembunyi.");
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $kotak));
        $this->assertNotNull($this->satu($xpath, './/*[@data-teks-galat]', $kotak));
    }

    // ------------------------------------------------------------------
    // Markup halaman
    // ------------------------------------------------------------------

    public function test_halaman_voucher_merender_layout_admin_tabel_dan_pratinjau(): void
    {
        $nominal = $this->voucher(['kode' => 'HEMAT5']);
        $persen = $this->voucher([
            'kode' => 'PROMO10',
            'jenis_potongan' => 'persentase',
            'nilai_potongan' => 10,
            'batas_maksimal_potongan' => 15000,
            'minimal_belanja' => 20000,
            'kuota_total' => 5,
            'batas_pemakaian_per_user' => 2,
        ]);
        $this->order($persen, User::factory()->create(['name' => 'Siti']));
        $nonaktif = $this->voucher(['kode' => 'LIBUR', 'is_aktif' => false]);

        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/voucher')
            ->assertOk()
            ->assertViewIs('admin.voucher.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-halaman-voucher', false);

        $xpath = $this->xpath($response->getContent());

        $akar = $this->satu($xpath, '//*[@data-halaman-voucher]');
        $this->assertNotNull($akar);
        $this->assertSame(route('login'), $akar->getAttribute('data-url-login'));

        $sidebarAktif = $this->satu($xpath, '//*[@data-admin-sidebar]//a[@aria-current="page"]');
        $this->assertNotNull($sidebarAktif);
        $this->assertSame('Voucher', $sidebarAktif->getAttribute('aria-label'));

        $h1 = $this->satu($xpath, '//h1');
        $this->assertNotNull($h1);
        $this->assertSame('Kelola Voucher', $this->teks($h1));

        $tautanTambah = $this->satu($xpath, '//a[@href="#tambah-voucher"]');
        $this->assertNotNull($tautanTambah);
        $this->assertStringContainsString('Tambah Voucher', $this->teks($tautanTambah));
        $this->assertStringContainsString('min-h-[44px]', $tautanTambah->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="plus"]', $tautanTambah));

        $skeleton = $this->satu($xpath, '//*[@data-voucher-skeleton]');
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-skeleton-tabel]', $skeleton));

        $wrapper = $this->satu($xpath, '//*[@data-tabel-voucher-wrapper]');
        $this->assertNotNull($wrapper);
        $this->assertFalse($wrapper->hasAttribute('hidden'));

        $region = $this->satu($xpath, './/*[@role="region"][@aria-label="Tabel daftar voucher"]', $wrapper);
        $this->assertNotNull($region);
        $this->assertStringContainsString('relative', $region->getAttribute('class'));
        $this->assertStringContainsString('overflow-x-auto', $region->getAttribute('class'));

        $tabel = $this->satu($xpath, './/table[@data-tabel-voucher]', $wrapper);
        $this->assertNotNull($tabel);

        $headers = [];
        foreach ($xpath->query('.//thead//th', $tabel) as $th) {
            $headers[] = $this->teks($th);
        }
        $this->assertSame(['Kode', 'Tipe', 'Syarat', 'Periode', 'Kuota', 'Status', 'Aksi'], $headers);

        $this->assertSame(3, $xpath->query('.//tbody/tr[@data-baris-voucher]', $tabel)->length);

        // Baris voucher nominal aktif yang belum dipakai.
        $barisNominal = $this->satu($xpath, './/tbody/tr[@data-baris-voucher="'.$nominal->id.'"]', $tabel);
        $this->assertNotNull($barisNominal);
        $this->assertSame('aktif', $barisNominal->getAttribute('data-voucher-status'));
        $teksNominal = $this->teks($barisNominal);
        $this->assertStringContainsString('HEMAT5', $teksNominal);
        $this->assertStringContainsString('Nominal', $teksNominal);
        $this->assertStringContainsString('Potongan Rp 5.000', $teksNominal);
        $this->assertStringContainsString('Min. belanja Rp 0', $teksNominal);
        $this->assertStringContainsString('Maks. 1× per User', $teksNominal);
        $this->assertStringContainsString('01/01/2026 – 31/01/2026', $teksNominal);
        $this->assertStringContainsString('Sisa 10 dari 10', $teksNominal);

        $chipNominal = $this->satu($xpath, './/*[@data-status-voucher="aktif"]', $barisNominal);
        $this->assertNotNull($chipNominal);
        $this->assertStringContainsString('Aktif', $this->teks($chipNominal));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-check"]', $chipNominal));

        $detail = $this->satu($xpath, './/button[@data-voucher-detail="'.$nominal->id.'"]', $barisNominal);
        $this->assertNotNull($detail);
        $this->assertSame(route('voucher.show', $nominal->id), $detail->getAttribute('data-url-detail'));
        $this->assertSame('Lihat pemakaian voucher HEMAT5', $detail->getAttribute('aria-label'));
        $this->assertStringContainsString('min-h-[44px]', $detail->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="eye"]', $detail));

        $ubah = $this->satu($xpath, './/button[@data-voucher-ubah="'.$nominal->id.'"]', $barisNominal);
        $this->assertNotNull($ubah);
        $this->assertSame('ubah-voucher-'.$nominal->id, $ubah->getAttribute('aria-controls'));
        $this->assertSame('false', $ubah->getAttribute('aria-expanded'));
        $this->assertSame('Ubah voucher HEMAT5', $ubah->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="pencil"]', $ubah));

        $formStatus = $this->satu($xpath, './/form[@data-form-status-voucher]', $barisNominal);
        $this->assertNotNull($formStatus);
        $this->assertSame(route('voucher.update', $nominal->id), $formStatus->getAttribute('action'));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_method"][@value="PUT"]', $formStatus));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_aksi"][@value="status"]', $formStatus));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="is_aktif"][@value="0"]', $formStatus));
        $tombolNonaktif = $this->satu($xpath, './/button[@type="submit"]', $formStatus);
        $this->assertNotNull($tombolNonaktif);
        $this->assertSame('Nonaktifkan voucher HEMAT5', $tombolNonaktif->getAttribute('aria-label'));
        $this->assertSame('Nonaktifkan', $tombolNonaktif->getAttribute('title'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-x"]', $tombolNonaktif));

        $formHapus = $this->satu($xpath, './/form[@data-form-hapus-voucher]', $barisNominal);
        $this->assertNotNull($formHapus);
        $this->assertSame(route('voucher.destroy', $nominal->id), $formHapus->getAttribute('action'));
        $this->assertSame('HEMAT5', $formHapus->getAttribute('data-kode-voucher'));
        $this->assertSame('false', $formHapus->getAttribute('data-voucher-pernah-dipakai'));
        $this->assertSame('true', $formHapus->getAttribute('data-voucher-aktif'));
        $this->assertSame(route('voucher.update', $nominal->id), $formHapus->getAttribute('data-url-nonaktifkan'));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_method"][@value="DELETE"]', $formHapus));
        $tombolHapus = $this->satu($xpath, './/button[@type="submit"]', $formHapus);
        $this->assertNotNull($tombolHapus);
        $this->assertSame('Hapus voucher HEMAT5', $tombolHapus->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="trash-2"]', $tombolHapus));

        // Baris persentase yang sudah dipakai: sisa kuota 4 dari 5 dan penanda pernah dipakai.
        $barisPersen = $this->satu($xpath, './/tbody/tr[@data-baris-voucher="'.$persen->id.'"]', $tabel);
        $this->assertNotNull($barisPersen);
        $teksPersen = $this->teks($barisPersen);
        $this->assertStringContainsString('PROMO10', $teksPersen);
        $this->assertStringContainsString('Persentase', $teksPersen);
        $this->assertStringContainsString('Potongan 10% (maks. Rp 15.000)', $teksPersen);
        $this->assertStringContainsString('Min. belanja Rp 20.000', $teksPersen);
        $this->assertStringContainsString('Maks. 2× per User', $teksPersen);
        $this->assertStringContainsString('Sisa 4 dari 5', $teksPersen);
        $this->assertSame(
            'true',
            $this->satu($xpath, './/form[@data-form-hapus-voucher]', $barisPersen)->getAttribute('data-voucher-pernah-dipakai')
        );

        // Baris nonaktif: chip Tidak Aktif dan tombol Aktifkan.
        $barisNonaktif = $this->satu($xpath, './/tbody/tr[@data-baris-voucher="'.$nonaktif->id.'"]', $tabel);
        $this->assertNotNull($barisNonaktif);
        $this->assertSame('nonaktif', $barisNonaktif->getAttribute('data-voucher-status'));
        $chipNonaktif = $this->satu($xpath, './/*[@data-status-voucher="nonaktif"]', $barisNonaktif);
        $this->assertNotNull($chipNonaktif);
        $this->assertStringContainsString('Tidak Aktif', $this->teks($chipNonaktif));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-x"]', $chipNonaktif));
        $formStatusNonaktif = $this->satu($xpath, './/form[@data-form-status-voucher]', $barisNonaktif);
        $this->assertNotNull($formStatusNonaktif);
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="is_aktif"][@value="1"]', $formStatusNonaktif));
        $tombolAktif = $this->satu($xpath, './/button[@type="submit"]', $formStatusNonaktif);
        $this->assertNotNull($tombolAktif);
        $this->assertSame('Aktifkan voucher LIBUR', $tombolAktif->getAttribute('aria-label'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-check"]', $tombolAktif));

        // Form tambah voucher + preview CMP-16.
        $bagianTambah = $this->satu($xpath, '//section[@id="tambah-voucher"]');
        $this->assertNotNull($bagianTambah);

        $judulTambah = $this->satu($xpath, './/h2[@id="judul-tambah-voucher"]', $bagianTambah);
        $this->assertNotNull($judulTambah);
        $this->assertStringContainsString('Tambah Voucher', $this->teks($judulTambah));

        $formTambah = $this->satu($xpath, './/form[@data-form-voucher="tambah"]', $bagianTambah);
        $this->assertNotNull($formTambah);
        $this->assertSame('POST', strtoupper($formTambah->getAttribute('method')));
        $this->assertSame(route('voucher.store'), $formTambah->getAttribute('action'));
        $this->assertTrue($formTambah->hasAttribute('novalidate'));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_token"]', $formTambah));
        $this->assertNull($this->satu($xpath, './/input[@name="_voucher_id"]', $formTambah));

        $fields = [
            'kode' => ['input', 'text', true, 'Kode Voucher'],
            'jenis_potongan' => ['select', null, true, 'Jenis Potongan'],
            'nilai_potongan' => ['input', 'number', true, 'Nilai Potongan'],
            'batas_maksimal_potongan' => ['input', 'number', false, 'Batas Maksimal Potongan'],
            'minimal_belanja' => ['input', 'number', true, 'Minimal Belanja'],
            'tanggal_mulai' => ['input', 'date', true, 'Tanggal Mulai'],
            'tanggal_berakhir' => ['input', 'date', true, 'Tanggal Berakhir'],
            'kuota_total' => ['input', 'number', true, 'Kuota Total'],
            'batas_pemakaian_per_user' => ['input', 'number', true, 'Batas Pemakaian per User'],
        ];

        foreach ($fields as $name => [$tag, $type, $wajib, $label]) {
            $field = $this->satu($xpath, './/'.$tag.'[@name="'.$name.'"]', $formTambah);
            $this->assertNotNull($field, "Field {$name} tidak ada.");

            if ($type !== null) {
                $this->assertSame($type, $field->getAttribute('type'), "Tipe field {$name} salah.");
            }

            if ($wajib) {
                $this->assertTrue($field->hasAttribute('required'), "Field {$name} seharusnya wajib.");
            }

            $idField = $field->getAttribute('id');
            $this->assertSame('voucher-galat-tambah-'.$name, $field->getAttribute('aria-describedby'));

            $labelEl = $this->satu($xpath, './/label[@for="'.$idField.'"]', $formTambah);
            $this->assertNotNull($labelEl, "Label {$name} tidak ada.");
            $this->assertStringContainsString($label, $this->teks($labelEl));

            $this->assertGalatTersembunyi($xpath, $formTambah, $name, 'tambah');
        }

        $selectJenis = $this->satu($xpath, './/select[@name="jenis_potongan"]', $formTambah);
        $this->assertNotNull($selectJenis);
        $opsi = [];
        foreach ($xpath->query('.//option', $selectJenis) as $opsiEl) {
            $opsi[$opsiEl->getAttribute('value')] = $this->teks($opsiEl);
        }
        $this->assertSame(['nominal' => 'Nominal', 'persentase' => 'Persentase'], $opsi);

        $wrapperBatas = $this->satu($xpath, './/*[@data-batas-maksimal-wrapper]', $formTambah);
        $this->assertNotNull($wrapperBatas);
        $this->assertTrue($wrapperBatas->hasAttribute('hidden'));

        $kartu = $this->satu($xpath, './/*[@data-kartu-voucher]', $formTambah);
        $this->assertNotNull($kartu);
        $this->assertStringContainsString('bg-blush', $kartu->getAttribute('class'));
        $this->assertStringContainsString('rounded-card', $kartu->getAttribute('class'));

        $pratinjauKode = $this->satu($xpath, './/*[@data-pratinjau-kode]', $kartu);
        $this->assertNotNull($pratinjauKode);
        $this->assertSame('KODE VOUCHER', $this->teks($pratinjauKode));

        foreach (['data-pratinjau-diskon', 'data-pratinjau-syarat', 'data-pratinjau-kedaluwarsa'] as $penanda) {
            $this->assertNotNull($this->satu($xpath, './/*[@'.$penanda.']', $kartu), "Penanda {$penanda} tidak ada.");
        }

        $simpanTambah = $this->satu($xpath, './/button[@type="submit"][@data-simpan-voucher]', $formTambah);
        $this->assertNotNull($simpanTambah);
        $this->assertSame('Simpan', $this->teks($simpanTambah));
        $this->assertStringContainsString('min-h-[44px]', $simpanTambah->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-idle]', $simpanTambah));
        $this->assertNotNull($this->satu($xpath, './/*[@data-button-loading]', $simpanTambah));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="save"]', $simpanTambah));

        // Form ubah per baris (tersembunyi sampai tombol Ubah diklik).
        $formUbah = $this->satu($xpath, '//form[@id="ubah-voucher-'.$nominal->id.'"]');
        $this->assertNotNull($formUbah);
        $this->assertSame(route('voucher.update', $nominal->id), $formUbah->getAttribute('action'));
        $this->assertSame('POST', strtoupper($formUbah->getAttribute('method')));
        $this->assertSame('ubah', $formUbah->getAttribute('data-form-voucher'));
        $this->assertSame((string) $nominal->id, $formUbah->getAttribute('data-form-ubah-voucher'));
        $this->assertSame('false', $formUbah->getAttribute('data-terbuka'));
        $this->assertTrue($formUbah->hasAttribute('hidden'));
        $this->assertTrue($formUbah->hasAttribute('novalidate'));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_method"][@value="PUT"]', $formUbah));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_voucher_id"][@value="'.$nominal->id.'"]', $formUbah));
        $this->assertSame('HEMAT5', $this->satu($xpath, './/input[@name="kode"]', $formUbah)->getAttribute('value'));
        $this->assertSame('5000', $this->satu($xpath, './/input[@name="nilai_potongan"]', $formUbah)->getAttribute('value'));
        $this->assertSame('01/01/2026', $this->satu($xpath, './/input[@name="tanggal_mulai"]', $formUbah)->getAttribute('value'));
        $this->assertSame('31/01/2026', $this->satu($xpath, './/input[@name="tanggal_berakhir"]', $formUbah)->getAttribute('value'));

        $judulUbah = $this->satu($xpath, './/h2', $formUbah);
        $this->assertNotNull($judulUbah);
        $this->assertStringContainsString('Ubah Voucher: HEMAT5', $this->teks($judulUbah));

        $this->assertNotNull($this->satu($xpath, './/button[@data-tutup-ubah-voucher="'.$nominal->id.'"]', $formUbah));
        $this->assertNotNull($this->satu($xpath, './/button[@type="submit"][@data-simpan-voucher]', $formUbah));
        $this->assertNotNull($this->satu($xpath, './/*[@data-kartu-voucher]', $formUbah));

        $batalUbah = $xpath->query('.//button[@data-tutup-ubah-voucher="'.$nominal->id.'"]', $formUbah);
        $this->assertGreaterThanOrEqual(2, $batalUbah->length);

        foreach (['kode', 'jenis_potongan', 'nilai_potongan', 'batas_maksimal_potongan', 'minimal_belanja', 'tanggal_mulai', 'tanggal_berakhir', 'kuota_total', 'batas_pemakaian_per_user'] as $field) {
            $this->assertGalatTersembunyi($xpath, $formUbah, $field, 'ubah-'.$nominal->id);
        }

        // Dialog konfirmasi hapus + jalur voucher sudah dipakai.
        $dialogHapus = $this->satu($xpath, '//dialog[@data-dialog-hapus-voucher]');
        $this->assertNotNull($dialogHapus);
        $this->assertStringContainsString('max-w-[560px]', $dialogHapus->getAttribute('class'));
        $this->assertStringContainsString('rounded-card', $dialogHapus->getAttribute('class'));
        $this->assertNotNull($this->satu($xpath, './/*[@data-konten-konfirmasi-voucher]', $dialogHapus));
        $this->assertNotNull($this->satu($xpath, './/button[@data-konfirmasi-hapus-voucher]', $dialogHapus));
        $this->assertGreaterThanOrEqual(2, $xpath->query('.//button[@data-batal-hapus-voucher]', $dialogHapus)->length);
        $this->assertNotNull($this->satu($xpath, './/button[@data-tutup-dialog-hapus-voucher]', $dialogHapus));

        $kontenTerpakai = $this->satu($xpath, './/*[@data-konten-terpakai-voucher]', $dialogHapus);
        $this->assertNotNull($kontenTerpakai);
        $this->assertTrue($kontenTerpakai->hasAttribute('hidden'));
        $this->assertStringContainsString('Voucher sudah pernah dipakai, nonaktifkan saja', $this->teks($kontenTerpakai));

        $formNonaktif = $this->satu($xpath, './/form[@data-form-nonaktifkan-dari-hapus]', $dialogHapus);
        $this->assertNotNull($formNonaktif);
        $this->assertTrue($formNonaktif->hasAttribute('hidden'));
        $this->assertSame('POST', strtoupper($formNonaktif->getAttribute('method')));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_token"]', $formNonaktif));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_method"][@value="PUT"]', $formNonaktif));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="_aksi"][@value="status"]', $formNonaktif));
        $this->assertNotNull($this->satu($xpath, './/input[@type="hidden"][@name="is_aktif"][@value="0"]', $formNonaktif));

        $tombolNonaktifkan = $this->satu($xpath, './/button[@data-nonaktifkan-dari-hapus]', $formNonaktif);
        $this->assertNotNull($tombolNonaktifkan);
        $this->assertStringContainsString('Nonaktifkan Voucher', $this->teks($tombolNonaktifkan));

        $this->assertNotNull($this->satu($xpath, './/*[@data-isi-terpakai-nonaktif]', $dialogHapus));
        $this->assertNotNull($this->satu($xpath, './/button[@data-tutup-terpakai-voucher]', $dialogHapus));

        // Dialog detail voucher: skeleton, error, isi, tabel pemakaian.
        $dialogDetail = $this->satu($xpath, '//dialog[@data-dialog-detail-voucher]');
        $this->assertNotNull($dialogDetail);
        $this->assertStringContainsString('max-w-[720px]', $dialogDetail->getAttribute('class'));
        $this->assertStringContainsString('rounded-card', $dialogDetail->getAttribute('class'));

        $skeletonDetail = $this->satu($xpath, './/*[@data-voucher-detail-skeleton]', $dialogDetail);
        $this->assertNotNull($skeletonDetail);
        $this->assertFalse($skeletonDetail->hasAttribute('hidden'));

        $galatDetail = $this->satu($xpath, './/*[@data-galat-detail-voucher][@role="alert"]', $dialogDetail);
        $this->assertNotNull($galatDetail);
        $this->assertTrue($galatDetail->hasAttribute('hidden'));
        $this->assertNotNull($this->satu($xpath, './/i[@data-lucide="circle-alert"]', $galatDetail));
        $this->assertNotNull($this->satu($xpath, './/*[@data-teks-galat-detail]', $galatDetail));

        $isiDetail = $this->satu($xpath, './/*[@data-isi-detail-voucher]', $dialogDetail);
        $this->assertNotNull($isiDetail);
        $this->assertTrue($isiDetail->hasAttribute('hidden'));

        foreach ([
            'data-detail-kode',
            'data-detail-tipe',
            'data-detail-nilai',
            'data-detail-batas',
            'data-detail-minimal',
            'data-detail-periode',
            'data-detail-sisa-kuota',
            'data-detail-kuota-total',
            'data-detail-terpakai',
            'data-detail-batas-user',
            'data-detail-status-aktif',
            'data-detail-status-nonaktif',
        ] as $penanda) {
            $this->assertNotNull($this->satu($xpath, './/*[@'.$penanda.']', $isiDetail), "Penanda {$penanda} tidak ada.");
        }

        $tabelPemakaian = $this->satu($xpath, './/table[@data-tabel-pemakaian-voucher]', $isiDetail);
        $this->assertNotNull($tabelPemakaian);
        $headersPemakaian = [];
        foreach ($xpath->query('.//thead//th', $tabelPemakaian) as $th) {
            $headersPemakaian[] = $this->teks($th);
        }
        $this->assertSame(['Nomor Pesanan', 'User', 'Tanggal', 'Nominal Potongan'], $headersPemakaian);
        $this->assertNotNull($this->satu($xpath, './/tbody[@data-pemakaian-voucher]', $tabelPemakaian));

        $this->assertGreaterThanOrEqual(2, $xpath->query('.//*[@data-tutup-detail-voucher]', $dialogDetail)->length);
    }

    public function test_halaman_voucher_kosong_menampilkan_empty_state_dan_form_tambah(): void
    {
        $response = $this->actingAs($this->adminEcommerce())
            ->get('/admin/voucher')
            ->assertOk()
            ->assertViewIs('admin.voucher.index');

        $xpath = $this->xpath($response->getContent());

        $kosong = $this->satu($xpath, '//*[@data-voucher-kosong]');
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada voucher', $this->teks($kosong));

        $tautan = $this->satu($xpath, './/a[@href="#tambah-voucher"]', $kosong);
        $this->assertNotNull($tautan);
        $this->assertStringContainsString('Tambah Voucher', $this->teks($tautan));

        $this->assertNull($this->satu($xpath, '//*[@data-tabel-voucher-wrapper]'));
        $this->assertSame(0, $xpath->query('//tr[@data-baris-voucher]')->length);
        $this->assertNotNull($this->satu($xpath, '//form[@data-form-voucher="tambah"]'));
        $this->assertSame(0, $xpath->query('//form[@data-form-voucher="ubah"]')->length);
    }

    // ------------------------------------------------------------------
    // Aksi browser
    // ------------------------------------------------------------------

    public function test_browser_menambah_voucher_aktif_redirect_dan_flash(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->post('/admin/voucher', $this->payload(['is_aktif' => '0']))
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('success', 'Voucher berhasil ditambahkan');

        $voucher = Voucher::where('kode', 'DISKON10')->first();
        $this->assertNotNull($voucher);
        $this->assertTrue($voucher->is_aktif);

        $this->actingAs($admin)
            ->get(route('voucher.index'))
            ->assertOk()
            ->assertSee('data-admin-flash', false)
            ->assertSee('Voucher berhasil ditambahkan')
            ->assertSee('DISKON10');
    }

    public function test_browser_mengubah_voucher_redirect_dan_flash(): void
    {
        $admin = $this->adminEcommerce();
        $voucher = $this->voucher(['kode' => 'UBAH1']);

        $this->actingAs($admin)
            ->put('/admin/voucher/'.$voucher->id, $this->payload([
                'kode' => 'UBAH1',
                'nilai_potongan' => 9000,
            ]))
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('success', 'Voucher berhasil diperbarui');

        $this->assertSame(9000, $voucher->refresh()->nilai_potongan);
    }

    public function test_browser_tombol_status_menonaktifkan_dan_mengaktifkan_voucher(): void
    {
        $admin = $this->adminEcommerce();
        $voucher = $this->voucher(['kode' => 'STATUS1']);

        $this->actingAs($admin)
            ->put('/admin/voucher/'.$voucher->id, [
                '_aksi' => 'status',
                'is_aktif' => '0',
            ])
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('success', 'Voucher dinonaktifkan');

        $this->assertFalse($voucher->refresh()->is_aktif);

        $this->actingAs($admin)
            ->put('/admin/voucher/'.$voucher->id, [
                '_aksi' => 'status',
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('success', 'Voucher diaktifkan');

        $this->assertTrue($voucher->refresh()->is_aktif);
    }

    public function test_browser_menghapus_voucher_belum_dipakai_dan_menolak_yang_terpakai(): void
    {
        $admin = $this->adminEcommerce();
        $belumDipakai = $this->voucher(['kode' => 'HAPUS1']);

        $this->actingAs($admin)
            ->delete('/admin/voucher/'.$belumDipakai->id)
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('success', 'Voucher dihapus');

        $this->assertDatabaseMissing('vouchers', ['id' => $belumDipakai->id]);

        $terpakai = $this->voucher(['kode' => 'HAPUS2']);
        $this->order($terpakai, User::factory()->create());

        $this->actingAs($admin)
            ->delete('/admin/voucher/'.$terpakai->id)
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('error', 'Voucher sudah pernah dipakai, nonaktifkan saja');

        $this->assertDatabaseHas('vouchers', ['id' => $terpakai->id]);
    }

    // ------------------------------------------------------------------
    // Galat validasi FR-CKOT-03 #2/#3
    // ------------------------------------------------------------------

    public function test_browser_kode_duplikat_ditolak_dan_isian_tetap_tampil(): void
    {
        $admin = $this->adminEcommerce();
        $this->voucher(['kode' => 'DISKON10']);

        $this->actingAs($admin)
            ->from('/admin/voucher')
            ->post('/admin/voucher', $this->payload(['kode' => 'DISKON10']))
            ->assertRedirect('/admin/voucher')
            ->assertSessionHasErrors(['kode' => 'Kode voucher sudah digunakan']);

        $this->assertSame(1, Voucher::count());

        // Request ulang dengan followingRedirects agar flash galat + old input
        // melewati rantai redirect yang sama seperti browser.
        $response = $this->actingAs($admin)
            ->from('/admin/voucher')
            ->followingRedirects()
            ->post('/admin/voucher', $this->payload(['kode' => 'DISKON10']))
            ->assertOk();
        $xpath = $this->xpath($response->getContent());

        $formTambah = $this->satu($xpath, '//form[@data-form-voucher="tambah"]');
        $this->assertNotNull($formTambah);

        $galat = $this->satu($xpath, './/*[@data-galat-voucher="kode"]', $formTambah);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Kode voucher sudah digunakan', $this->teks($galat));

        $inputKode = $this->satu($xpath, './/input[@name="kode"]', $formTambah);
        $this->assertNotNull($inputKode);
        $this->assertSame('DISKON10', $inputKode->getAttribute('value'));
    }

    public function test_browser_isian_tidak_valid_ditolak_dengan_galat_per_field(): void
    {
        $admin = $this->adminEcommerce();

        $kasus = [
            'persentase di atas 100' => [
                $this->payload([
                    'jenis_potongan' => 'persentase',
                    'nilai_potongan' => 150,
                    'batas_maksimal_potongan' => 10000,
                ]),
                'nilai_potongan',
                'Persentase potongan maksimal 100',
            ],
            'persentase tanpa batas maksimal' => [
                $this->payload([
                    'jenis_potongan' => 'persentase',
                    'nilai_potongan' => 10,
                    'batas_maksimal_potongan' => null,
                ]),
                'batas_maksimal_potongan',
                'Batas maksimal potongan wajib diisi',
            ],
            'nominal nol' => [
                $this->payload(['nilai_potongan' => 0]),
                'nilai_potongan',
                'Nilai potongan harus lebih dari 0',
            ],
            'tanggal berakhir sebelum mulai' => [
                $this->payload([
                    'tanggal_mulai' => '2026-02-10',
                    'tanggal_berakhir' => '2026-02-01',
                ]),
                'tanggal_berakhir',
                'Tanggal berakhir tidak boleh sebelum tanggal mulai',
            ],
        ];

        foreach ($kasus as $nama => [$payload, $field, $pesan]) {
            $response = $this->actingAs($admin)
                ->from('/admin/voucher')
                ->post('/admin/voucher', $payload);

            $response->assertRedirect('/admin/voucher');
            $response->assertSessionHasErrors([$field => $pesan]);
            $this->assertSame(0, Voucher::count(), $nama);
        }

        // Kasus terakhir tetap menampilkan galat pada field terkait di form tambah.
        $halaman = $this->actingAs($admin)
            ->from('/admin/voucher')
            ->followingRedirects()
            ->post('/admin/voucher', $this->payload([
                'tanggal_mulai' => '2026-02-10',
                'tanggal_berakhir' => '2026-02-01',
            ]))
            ->assertOk();
        $xpath = $this->xpath($halaman->getContent());
        $formTambah = $this->satu($xpath, '//form[@data-form-voucher="tambah"]');
        $this->assertNotNull($formTambah);

        $galat = $this->satu($xpath, './/*[@data-galat-voucher="tanggal_berakhir"]', $formTambah);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Tanggal berakhir tidak boleh sebelum tanggal mulai', $this->teks($galat));
    }

    public function test_browser_galat_saat_mengubah_voucher_membuka_kembali_form_ubah(): void
    {
        $admin = $this->adminEcommerce();
        $voucher = $this->voucher(['kode' => 'EDIT1']);

        $this->actingAs($admin)
            ->from('/admin/voucher')
            ->put('/admin/voucher/'.$voucher->id, $this->payload([
                'kode' => 'EDIT1',
                'kuota_total' => 0,
                '_voucher_id' => (string) $voucher->id,
            ]))
            ->assertRedirect('/admin/voucher')
            ->assertSessionHasErrors(['kuota_total' => 'Kuota total minimal 1']);

        $this->assertSame(10, $voucher->refresh()->kuota_total);

        $response = $this->actingAs($admin)
            ->from('/admin/voucher')
            ->followingRedirects()
            ->put('/admin/voucher/'.$voucher->id, $this->payload([
                'kode' => 'EDIT1',
                'kuota_total' => 0,
                '_voucher_id' => (string) $voucher->id,
            ]))
            ->assertOk();
        $xpath = $this->xpath($response->getContent());

        $formUbah = $this->satu($xpath, '//form[@id="ubah-voucher-'.$voucher->id.'"]');
        $this->assertNotNull($formUbah);
        $this->assertFalse($formUbah->hasAttribute('hidden'));
        $this->assertSame('true', $formUbah->getAttribute('data-terbuka'));

        $galat = $this->satu($xpath, './/*[@data-galat-voucher="kuota_total"]', $formUbah);
        $this->assertNotNull($galat);
        $this->assertFalse($galat->hasAttribute('hidden'));
        $this->assertStringContainsString('Kuota total minimal 1', $this->teks($galat));

        $inputKuota = $this->satu($xpath, './/input[@name="kuota_total"]', $formUbah);
        $this->assertNotNull($inputKuota);
        $this->assertSame('0', $inputKuota->getAttribute('value'));

        $tombolUbah = $this->satu($xpath, '//button[@data-voucher-ubah="'.$voucher->id.'"]');
        $this->assertNotNull($tombolUbah);
        $this->assertSame('true', $tombolUbah->getAttribute('aria-expanded'));

        $formTambah = $this->satu($xpath, '//form[@data-form-voucher="tambah"]');
        $this->assertNotNull($formTambah);
        $galatTambah = $this->satu($xpath, './/*[@data-galat-voucher="kode"]', $formTambah);
        $this->assertNotNull($galatTambah);
        $this->assertTrue($galatTambah->hasAttribute('hidden'));
    }

    // ------------------------------------------------------------------
    // 404, kontrak JSON lama, dan otorisasi
    // ------------------------------------------------------------------

    public function test_voucher_tidak_ditemukan_diarahkan_untuk_browser_dan_tetap_404_untuk_json(): void
    {
        $admin = $this->adminEcommerce();

        $this->actingAs($admin)
            ->put('/admin/voucher/999', $this->payload())
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('error', 'Voucher tidak ditemukan');

        $this->actingAs($admin)
            ->delete('/admin/voucher/999')
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('error', 'Voucher tidak ditemukan');

        $this->actingAs($admin)
            ->get('/admin/voucher/999')
            ->assertRedirect(route('voucher.index'))
            ->assertSessionHas('error', 'Voucher tidak ditemukan');

        $this->actingAs($admin)
            ->getJson('/admin/voucher/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Voucher tidak ditemukan');
    }

    public function test_kontrak_json_lama_voucher_tetap_utuh(): void
    {
        $admin = $this->adminEcommerce();
        $voucher = $this->voucher(['kode' => 'JSON1']);
        $this->order($voucher, User::factory()->create(['name' => 'Siti']), 'INV-JSON-1', 5000);

        $daftar = $this->actingAs($admin)
            ->getJson('/admin/voucher')
            ->assertOk()
            ->assertJsonPath('data.0.kode', 'JSON1')
            ->assertJsonPath('data.0.sisa_kuota', 9)
            ->assertJsonPath('data.0.terpakai', 1);

        $this->assertArrayNotHasKey('pernah_dipakai', $daftar->json('data.0'));

        $this->actingAs($admin)
            ->getJson('/admin/voucher/'.$voucher->id)
            ->assertOk()
            ->assertJsonPath('data.pemakaian.0.nomor_pesanan', 'INV-JSON-1')
            ->assertJsonPath('data.pemakaian.0.user.name', 'Siti')
            ->assertJsonPath('data.pemakaian.0.nominal_potongan', 5000);

        // Detail versi browser diarahkan ke halaman daftar, bukan JSON mentah.
        $this->actingAs($admin)
            ->get('/admin/voucher/'.$voucher->id)
            ->assertRedirect(route('voucher.index'));
    }

    public function test_akses_halaman_dan_aksi_voucher_hanya_admin_ecommerce(): void
    {
        $payload = $this->payload();

        $this->get('/admin/voucher')->assertRedirect(route('login'));
        $this->post('/admin/voucher', $payload)->assertRedirect(route('login'));
        $this->put('/admin/voucher/1', $payload)->assertRedirect(route('login'));
        $this->delete('/admin/voucher/1')->assertRedirect(route('login'));

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)->get('/admin/voucher')->assertForbidden();
            $this->actingAs($akun)->post('/admin/voucher', $payload)->assertForbidden();
            $this->actingAs($akun)->put('/admin/voucher/1', $payload)->assertForbidden();
            $this->actingAs($akun)->delete('/admin/voucher/1')->assertForbidden();
        }
    }

    public function test_skrip_voucher_memuat_kontrak_interaksi_dan_pesan(): void
    {
        $path = resource_path('js/voucher.js');
        $this->assertFileExists($path);

        $js = file_get_contents($path);
        $app = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString("import './voucher';", $app);

        foreach ([
            'data-halaman-voucher',
            'data-url-login',
            'data-form-voucher',
            'data-galat-voucher',
            'data-teks-galat',
            'data-batas-maksimal-wrapper',
            'data-kartu-voucher',
            'data-pratinjau-kode',
            'data-pratinjau-diskon',
            'data-pratinjau-syarat',
            'data-pratinjau-kedaluwarsa',
            'data-voucher-ubah',
            'data-tutup-ubah-voucher',
            'data-form-status-voucher',
            'data-form-hapus-voucher',
            'data-dialog-hapus-voucher',
            'data-konten-konfirmasi-voucher',
            'data-konten-terpakai-voucher',
            'data-judul-hapus-voucher',
            'data-kode-hapus-voucher',
            'data-kode-terpakai-voucher',
            'data-konfirmasi-hapus-voucher',
            'data-batal-hapus-voucher',
            'data-tutup-dialog-hapus-voucher',
            'data-tutup-terpakai-voucher',
            'data-form-nonaktifkan-dari-hapus',
            'data-nonaktifkan-dari-hapus',
            'data-isi-terpakai-nonaktif',
            'data-voucher-detail',
            'data-dialog-detail-voucher',
            'data-voucher-detail-skeleton',
            'data-isi-detail-voucher',
            'data-galat-detail-voucher',
            'data-teks-galat-detail',
            'data-tutup-detail-voucher',
            'data-detail-kode',
            'data-detail-tipe',
            'data-detail-nilai',
            'data-detail-batas',
            'data-detail-minimal',
            'data-detail-periode',
            'data-detail-sisa-kuota',
            'data-detail-kuota-total',
            'data-detail-terpakai',
            'data-detail-batas-user',
            'data-detail-status-aktif',
            'data-detail-status-nonaktif',
            'data-pemakaian-voucher',
            'data-voucher-skeleton',
            'data-tabel-voucher-wrapper',
            'window.axios.get',
            'application/json',
            '=== 401',
            'Kode voucher wajib diisi',
            'Jenis potongan wajib dipilih',
            'Nilai potongan wajib diisi',
            'Nilai potongan harus berupa angka',
            'Nilai potongan harus lebih dari 0',
            'Persentase potongan maksimal 100',
            'Batas maksimal potongan wajib diisi',
            'Minimal belanja wajib diisi',
            'Tanggal mulai wajib diisi',
            'Tanggal berakhir wajib diisi',
            'Tanggal berakhir tidak boleh sebelum tanggal mulai',
            'Kuota total wajib diisi',
            'Batas pemakaian per User wajib diisi',
            'Voucher sudah pernah dipakai, nonaktifkan saja',
            'Belum ada pemakaian',
            'Gagal memuat detail voucher, silakan coba lagi',
            'KODE VOUCHER',
            'Diskon',
            'Min. belanja',
            'Berlaku s.d.',
            'Memproses...',
            'aria-busy',
            'pageshow',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di voucher.js.");
        }
    }
}
