<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Courier;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ORDR-01 langkah 4: aksi sesuai status di detail pesanan.
 * - Perlu Revisi: tautan `Revisi Desain` ke editor dengan catatan revisi.
 * - Dikirim: `Konfirmasi Diterima` (Primary) + `Lacak Paket`; tanpa pembatalan.
 * - Diproses/Sedang Dicetak/Siap Kirim (Lunas): `Ajukan Pembatalan` + modal
 *   alasan; banner menunggu persetujuan mengunci aksi yang bertentangan.
 * - Sebelum Lunas: `Batalkan Pesanan` (Destructive) + modal alasan.
 * - Dikirim/Selesai/Dibatalkan tidak menampilkan aksi pembatalan.
 * - Satu aksi Primary per layar.
 */
class PesananAksiStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_perlu_revisi_menampilkan_tautan_editor_dengan_catatan_revisi_dan_batalkan_pesanan(): void
    {
        $varian = $this->varian('custom');
        $template = $this->template($varian->product);
        $desain = Design::create([
            'user_id' => $this->user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'perlu_revisi',
            'catatan_revisi' => 'Perbesar logo 10%',
            'versi' => 2,
        ]);
        $pesanan = $this->pesanan([
            'nomor_pesanan' => 'INV-REVISI',
            'status' => 'menunggu_revisi_desain',
        ], $varian, $desain->id);
        $this->riwayat($pesanan, null, 'menunggu_validasi');
        $this->riwayat($pesanan, 'menunggu_validasi', 'menunggu_revisi_desain');

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-REVISI')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $akar = $xpath->query('//*[@data-pesanan-detail]')->item(0);
        $this->assertNotNull($akar);

        $this->assertSame(route('pesanan.terima', 'INV-REVISI'), $akar->getAttribute('data-url-terima'));
        $this->assertSame(route('pesanan.batalkan', 'INV-REVISI'), $akar->getAttribute('data-url-batalkan'));
        $this->assertSame(
            route('pesanan.permohonan-pembatalan', 'INV-REVISI'),
            $akar->getAttribute('data-url-ajukan-pembatalan')
        );

        $item = $xpath->query('.//*[@data-item-pesanan]', $akar)->item(0);
        $this->assertNotNull($item);
        $tautanItem = $xpath->query('.//a[@data-tautan-revisi-desain]', $item)->item(0);
        $this->assertNotNull($tautanItem);
        $this->assertStringContainsString('Revisi Desain', $tautanItem->textContent);

        $href = $tautanItem->getAttribute('href');
        $this->assertSame('/desain/editor/'.$varian->product_id, parse_url($href, PHP_URL_PATH));
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
        $this->assertSame((string) $varian->id, $query['variant_id'] ?? null);
        $this->assertSame((string) $template->id, $query['template_id'] ?? null);
        $this->assertSame('2', $query['quantity'] ?? null);

        // JSON detail tetap membawa tautan revisi sebagai field tambahan.
        $this->actingAs($this->user)
            ->getJson('/pesanan/INV-REVISI')
            ->assertOk()
            ->assertJsonPath('data.item.0.desain.tautan_revisi', $href);

        // Tautan benar-benar membuka S-CDSN-01 dengan catatan revisi Admin.
        $editor = $this->actingAs($this->user)->get($href)->assertOk();
        $xpathEditor = $this->xpath($editor->getContent());
        $catatan = $xpathEditor->query('//*[@data-editor-revisi]')->item(0);
        $this->assertNotNull($catatan);
        $this->assertStringContainsString('Perbesar logo 10%', $catatan->textContent);

        $aksi = $xpath->query('.//*[@data-aksi-pesanan]', $akar)->item(0);
        $this->assertNotNull($aksi);

        $revisi = $xpath->query('.//a[@data-aksi="revisi"]', $aksi)->item(0);
        $this->assertNotNull($revisi);
        $this->assertSame($href, $revisi->getAttribute('href'));
        $this->assertSame('primary', $revisi->getAttribute('data-varian'));
        $this->assertStringContainsString('Revisi Desain', $revisi->textContent);

        $batalkan = $xpath->query('.//button[@data-buka-pembatalan="batalkan"]', $aksi)->item(0);
        $this->assertNotNull($batalkan);
        $this->assertSame('button', $batalkan->getAttribute('type'));
        $this->assertSame('destructive', $batalkan->getAttribute('data-varian'));
        $this->assertStringContainsString('Batalkan Pesanan', $batalkan->textContent);

        $this->assertSame(1, $xpath->query('.//*[@data-varian="primary"]', $aksi)->length);
        $this->assertSame(0, $xpath->query('.//*[@data-buka-pembatalan="ajukan"]', $aksi)->length);

        $dialog = $xpath->query('.//dialog[@data-dialog-pembatalan]', $akar)->item(0);
        $this->assertNotNull($dialog);
        $this->assertSame('batalkan', $dialog->getAttribute('data-mode'));
        $this->assertStringContainsString('Batalkan Pesanan?', $dialog->textContent);
        $this->assertStringContainsString('* wajib diisi', $dialog->textContent);

        $alasan = $xpath->query('.//textarea[@data-alasan-pembatalan]', $dialog)->item(0);
        $this->assertNotNull($alasan);
        $this->assertSame('alasan', $alasan->getAttribute('name'));
        $this->assertTrue($alasan->hasAttribute('required'));
        $this->assertSame('500', $alasan->getAttribute('maxlength'));

        $galat = $xpath->query('.//*[@data-error-pembatalan]', $dialog)->item(0);
        $this->assertNotNull($galat);
        $this->assertSame('alert', $galat->getAttribute('role'));
        $this->assertTrue($galat->hasAttribute('hidden'));

        $kirim = $xpath->query('.//button[@data-kirim-pembatalan]', $dialog)->item(0);
        $this->assertNotNull($kirim);
        $this->assertSame('destructive', $kirim->getAttribute('data-varian'));
        $this->assertStringContainsString('Ya, Batalkan', $kirim->textContent);

        $tutup = $xpath->query('.//*[@data-tutup-pembatalan]', $dialog);
        $this->assertGreaterThanOrEqual(2, $tutup->length);
        $this->assertStringContainsString('Batal', $dialog->textContent);
    }

    public function test_dikirim_menampilkan_konfirmasi_diterima_dan_lacak_paket_tanpa_pembatalan(): void
    {
        $varian = $this->varian('jadi');
        $kurir = $this->kurir('sicepat', 'SiCepat', 'REG');
        $pesanan = $this->pesanan([
            'nomor_pesanan' => 'INV-TERIMA',
            'status' => 'dikirim',
            'courier_id' => $kurir->id,
            'nomor_resi' => 'JP123456789',
            'dikirim_pada' => now()->subDay(),
        ], $varian);
        $this->tagihan($pesanan, 'lunas');
        $this->riwayat($pesanan, null, 'menunggu_pembayaran');
        $this->riwayat($pesanan, 'menunggu_pembayaran', 'diproses');
        $this->riwayat($pesanan, 'diproses', 'dikirim');

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-TERIMA')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $aksi = $xpath->query('//*[@data-aksi-pesanan]')->item(0);
        $this->assertNotNull($aksi);

        $terima = $xpath->query('.//button[@data-konfirmasi-diterima]', $aksi)->item(0);
        $this->assertNotNull($terima);
        $this->assertSame('button', $terima->getAttribute('type'));
        $this->assertSame('primary', $terima->getAttribute('data-varian'));
        $this->assertStringContainsString('Konfirmasi Diterima', $terima->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-label-terima]', $terima)->item(0));

        $lacak = $xpath->query('.//a[@data-aksi="lacak"]', $aksi)->item(0);
        $this->assertNotNull($lacak);
        $this->assertSame('https://www.sicepat.com/', $lacak->getAttribute('href'));
        $this->assertSame('_blank', $lacak->getAttribute('target'));
        $this->assertStringContainsString('noopener', $lacak->getAttribute('rel'));
        $this->assertSame('secondary', $lacak->getAttribute('data-varian'));
        $this->assertStringContainsString('Lacak Paket', $lacak->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="external-link"]', $lacak)->item(0));

        $this->assertSame(1, $xpath->query('.//*[@data-varian="primary"]', $aksi)->length);
        $this->assertSame(0, $xpath->query('.//*[@data-buka-pembatalan]', $aksi)->length);
        $this->assertSame(0, $xpath->query('//*[@data-dialog-pembatalan]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-banner-permohonan]')->length);
    }

    public function test_lunas_sebelum_kirim_menampilkan_ajukan_pembatalan_dan_banner_menunggu(): void
    {
        $varian = $this->varian('jadi');
        $diproses = $this->pesanan([
            'nomor_pesanan' => 'INV-AJUKAN',
            'status' => 'diproses',
        ], $varian);
        $this->tagihan($diproses, 'lunas');
        $this->riwayat($diproses, null, 'menunggu_pembayaran');
        $this->riwayat($diproses, 'menunggu_pembayaran', 'diproses');

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-AJUKAN')
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);
        $aksi = $xpath->query('//*[@data-aksi-pesanan]')->item(0);
        $this->assertNotNull($aksi);

        $ajukan = $xpath->query('.//button[@data-buka-pembatalan="ajukan"]', $aksi)->item(0);
        $this->assertNotNull($ajukan);
        $this->assertSame('button', $ajukan->getAttribute('type'));
        $this->assertStringContainsString('Ajukan Pembatalan', $ajukan->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-buka-pembatalan="batalkan"]', $aksi)->length);
        $this->assertSame(0, $xpath->query('.//*[@data-konfirmasi-diterima]', $aksi)->length);
        $this->assertSame(0, $xpath->query('//*[@data-banner-permohonan]')->length);

        $dialog = $xpath->query('//dialog[@data-dialog-pembatalan]')->item(0);
        $this->assertNotNull($dialog);
        $this->assertSame('ajukan', $dialog->getAttribute('data-mode'));
        $this->assertStringContainsString('Ajukan Pembatalan?', $dialog->textContent);
        $kirim = $xpath->query('.//button[@data-kirim-pembatalan]', $dialog)->item(0);
        $this->assertNotNull($kirim);
        $this->assertStringContainsString('Ya, Ajukan', $kirim->textContent);

        // Permohonan yang masih menunggu mengunci aksi pembatalan dan menampilkan banner.
        $menunggu = $this->pesanan([
            'nomor_pesanan' => 'INV-MENUNGGU',
            'status' => 'diproses',
        ], $varian);
        $this->tagihan($menunggu, 'lunas');
        CancellationRequest::create([
            'order_id' => $menunggu->id,
            'user_id' => $this->user->id,
            'alasan' => 'Berubah pikiran',
            'status' => 'menunggu_persetujuan',
        ]);

        $xpathMenunggu = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/INV-MENUNGGU')->assertOk()->getContent()
        );

        $banner = $xpathMenunggu->query('//*[@data-banner-permohonan]')->item(0);
        $this->assertNotNull($banner);
        $this->assertSame('status', $banner->getAttribute('role'));
        $this->assertStringContainsString(
            'Permohonan pembatalan menunggu persetujuan Admin',
            $banner->textContent
        );
        $this->assertSame(0, $xpathMenunggu->query('//*[@data-buka-pembatalan]')->length);
        $this->assertSame(0, $xpathMenunggu->query('//*[@data-dialog-pembatalan]')->length);
        $this->assertSame(0, $xpathMenunggu->query('//*[@data-aksi-pesanan]//button')->length);
    }

    public function test_sebelum_lunas_bisa_membatalkan_dan_selesai_atau_dibatalkan_tidak_bisa(): void
    {
        $varian = $this->varian('jadi');

        foreach (['menunggu_validasi', 'menunggu_pembayaran'] as $status) {
            $pesanan = $this->pesanan([
                'nomor_pesanan' => 'INV-'.$status,
                'status' => $status,
            ], $varian);

            $xpath = $this->xpath(
                $this->actingAs($this->user)->get('/pesanan/'.$pesanan->nomor_pesanan)->assertOk()->getContent()
            );

            $batalkan = $xpath->query('//*[@data-aksi-pesanan]//button[@data-buka-pembatalan="batalkan"]')->item(0);
            $this->assertNotNull($batalkan, "Tombol Batalkan Pesanan tidak tampil untuk status {$status}.");
            $this->assertStringContainsString('Batalkan Pesanan', $batalkan->textContent);
            $this->assertSame(0, $xpath->query('//*[@data-buka-pembatalan="ajukan"]')->length);

            $dialog = $xpath->query('//dialog[@data-dialog-pembatalan]')->item(0);
            $this->assertNotNull($dialog);
            $this->assertSame('batalkan', $dialog->getAttribute('data-mode'));
        }

        foreach (['selesai', 'dibatalkan'] as $status) {
            $pesanan = $this->pesanan([
                'nomor_pesanan' => 'INV-TUTUP-'.$status,
                'status' => $status,
            ], $varian);
            $this->tagihan($pesanan, 'lunas');

            $xpath = $this->xpath(
                $this->actingAs($this->user)->get('/pesanan/'.$pesanan->nomor_pesanan)->assertOk()->getContent()
            );

            $this->assertSame(0, $xpath->query('//*[@data-buka-pembatalan]')->length, "Status {$status} tidak boleh punya aksi pembatalan.");
            $this->assertSame(0, $xpath->query('//*[@data-dialog-pembatalan]')->length);
            $this->assertSame(0, $xpath->query('//*[@data-banner-permohonan]')->length);
        }
    }

    public function test_skrip_pesanan_menangani_konfirmasi_terima_dan_modal_pembatalan(): void
    {
        $js = file_get_contents(resource_path('js/pesanan.js'));

        foreach ([
            'data-url-terima',
            'data-url-batalkan',
            'data-url-ajukan-pembatalan',
            'data-konfirmasi-diterima',
            'data-label-terima',
            'data-buka-pembatalan',
            'data-dialog-pembatalan',
            'data-alasan-pembatalan',
            'data-kirim-pembatalan',
            'data-tutup-pembatalan',
            'data-error-pembatalan',
            'data-mode',
            'showModal',
            'Alasan pembatalan wajib diisi',
            'Pesanan diterima',
            'Pesanan dibatalkan',
            'Permohonan pembatalan diajukan',
            'Memproses...',
            'window.axios.post',
            'window.location.reload',
            '=== 401',
            'aria-busy',
            'tampilkanToast',
            'pasangIkon',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di pesanan.js.");
        }
    }

    private function varian(string $tipe = 'jadi'): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $tipe === 'custom' ? 'Tote Bag Custom' : 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => $tipe,
            'harga_dasar' => 20000,
            'sla_hari' => $tipe === 'custom' ? 5 : null,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'ukuran' => $tipe === 'custom' ? 'L' : 'M',
            'warna' => $tipe === 'custom' ? 'Natural' : 'Hitam',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    private function template(Product $produk): Template
    {
        return Template::create([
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
        ]);
    }

    private function kurir(string $kode, string $nama, string $layanan): Courier
    {
        return Courier::create([
            'kode' => $kode,
            'nama' => $nama,
            'layanan' => $layanan,
            'is_aktif' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function pesanan(array $ganti = [], ?Variant $varian = null, ?int $designId = null): Order
    {
        $varian ??= $this->varian();

        $pesanan = Order::create(array_merge([
            'user_id' => $this->user->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_pembayaran',
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'diskon_voucher' => 0,
            'total' => 48000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
            'kadaluwarsa_pada' => now()->addDay(),
        ], $ganti));

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'design_id' => $designId,
            'nama_produk' => $varian->product->nama,
            'nama_varian' => $varian->ukuran.' / '.$varian->warna,
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 20000,
            'sla_hari' => $designId !== null ? 5 : null,
        ]);

        return $pesanan;
    }

    private function tagihan(Order $pesanan, string $status): Payment
    {
        return Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-snap-uji',
            'jumlah' => $pesanan->total,
            'status' => $status,
            'kadaluwarsa_pada' => $pesanan->kadaluwarsa_pada,
        ]);
    }

    private function riwayat(Order $pesanan, ?string $lama, string $baru): OrderStatusHistory
    {
        return OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => $lama,
            'status_baru' => $baru,
            'diubah_oleh' => $this->user->id,
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
