<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Courier;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Support\GambarPublik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ORDR-01 langkah 2: halaman Detail Pesanan ("/pesanan/{nomor}") read-only.
 * - JSON tetap utuh; browser mendapat Blade `storefront.pesanan.show`.
 * - Header nomor, tanggal WIB, 3 badge status CMP-07.
 * - Timeline CMP-12: 5 slot produk jadi, 6 slot custom, sub-teks WIB,
 *   chip hanya pada langkah berjalan bila teks status beda dari nama langkah.
 * - Item (preview desain + status untuk custom, placeholder CMP-18), alamat,
 *   kurir + resi + tautan lacak, ringkasan biaya, skeleton detail.
 */
class PesananDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_detail_jadi_menampilkan_header_tiga_badge_timeline_lima_langkah_item_alamat_dan_ringkasan(): void
    {
        $varian = $this->varian('jadi', 'produk/tote.jpg');
        $kurir = $this->kurir('jne', 'JNE', 'REG');
        $pesanan = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-JADI-DETAIL',
            'status' => 'diproses',
            'courier_id' => $kurir->id,
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'diskon_voucher' => 5000,
            'total' => 43000,
            'nama_varian' => 'M / Hitam',
            'label_lokasi' => 'SUMUR BANDUNG, BANDUNG, JAWA BARAT, 40111',
        ]);
        $pesanan->forceFill(['created_at' => $this->waktu(2026, 10, 28, 15, 52)])->save();

        $this->tagihan($pesanan, 'lunas', $this->waktu(2026, 10, 28, 16, 10));
        $this->riwayat($pesanan, null, 'menunggu_pembayaran', $this->waktu(2026, 10, 28, 15, 52));
        $this->riwayat($pesanan, 'menunggu_pembayaran', 'diproses', $this->waktu(2026, 10, 28, 16, 10));

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-JADI-DETAIL')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);

        $this->assertNotNull($xpath->query('//*[@data-storefront-header]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-storefront-footer]')->item(0));
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));

        $akar = $xpath->query('//*[@data-pesanan-detail]')->item(0);
        $this->assertNotNull($akar);
        $this->assertSame('INV-JADI-DETAIL', $akar->getAttribute('data-nomor-pesanan'));

        $skeleton = $xpath->query('.//*[@data-pesanan-skeleton]', $akar)->item(0);
        $this->assertNotNull($skeleton);
        $this->assertTrue($skeleton->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('.//*[@data-skeleton-pesanan]', $skeleton)->item(0));

        $h1 = $xpath->query('//h1')->item(0);
        $this->assertNotNull($h1);
        $this->assertStringContainsString('INV-JADI-DETAIL', $h1->textContent);
        $this->assertStringContainsString('28 Oktober 2026, 15:52 WIB', $akar->textContent);

        $kembali = $xpath->query('.//a[@href="'.route('pesanan.index').'"]', $akar)->item(0);
        $this->assertNotNull($kembali);

        $badge = $xpath->query('.//*[@data-badge-status]', $akar);
        $this->assertSame(3, $badge->length);
        $this->assertSame(
            ['pesanan', 'pembayaran', 'desain'],
            [
                $badge->item(0)->getAttribute('data-badge-status'),
                $badge->item(1)->getAttribute('data-badge-status'),
                $badge->item(2)->getAttribute('data-badge-status'),
            ]
        );
        $this->assertStringContainsString('Diproses', $badge->item(0)->textContent);
        $this->assertStringContainsString('Lunas', $badge->item(1)->textContent);
        $this->assertStringContainsString('Tidak Ada', $badge->item(2)->textContent);

        $langkah = $xpath->query('.//*[@data-timeline-pesanan]//*[@data-langkah-timeline]', $akar);
        $this->assertSame(5, $langkah->length);

        $judul = [];
        $keadaan = [];
        foreach ($langkah as $satu) {
            $judul[] = trim($xpath->query('.//h3', $satu)->item(0)->textContent);
            $keadaan[] = $satu->getAttribute('data-keadaan');
        }

        $this->assertSame(
            ['Pesanan Dibuat', 'Pembayaran', 'Produksi', 'Dikirim', 'Selesai'],
            $judul
        );
        $this->assertSame(['lewat', 'lewat', 'berjalan', 'belum', 'belum'], $keadaan);

        $produksi = $langkah->item(2);
        $this->assertSame('step', $produksi->getAttribute('aria-current'));
        $this->assertStringContainsString('Diproses', $xpath->query('.//*[@data-status-chip]', $produksi)->item(0)->textContent);
        $this->assertStringContainsString(
            '28 Oktober 2026, 16:10 WIB',
            $xpath->query('.//*[@data-subteks-timeline]', $produksi)->item(0)->textContent
        );
        $this->assertStringNotContainsString(
            'Belum berlangsung',
            $xpath->query('.//*[@data-subteks-timeline]', $produksi)->item(0)->textContent
        );

        $pembayaran = $langkah->item(1);
        $this->assertStringContainsString(
            '28 Oktober 2026, 16:10 WIB',
            $xpath->query('.//*[@data-subteks-timeline]', $pembayaran)->item(0)->textContent
        );
        $this->assertSame(0, $xpath->query('.//*[@data-status-chip]', $pembayaran)->length);

        foreach ([$langkah->item(3), $langkah->item(4)] as $belum) {
            $this->assertSame(
                'Belum berlangsung',
                trim($xpath->query('.//*[@data-subteks-timeline]', $belum)->item(0)->textContent)
            );
            $this->assertSame(0, $xpath->query('.//*[@data-status-chip]', $belum)->length);
        }
        $this->assertSame(0, $xpath->query('.//*[@data-sla-produksi]', $akar)->length);

        $item = $xpath->query('.//*[@data-item-pesanan]', $akar);
        $this->assertSame(1, $item->length);
        $this->assertStringContainsString('Tote Bag', $item->item(0)->textContent);
        $this->assertStringContainsString('M / Hitam', $item->item(0)->textContent);
        $this->assertStringContainsString('2 x Rp 20.000', $item->item(0)->textContent);
        $this->assertStringContainsString('Rp 40.000', $item->item(0)->textContent);
        $gambar = $xpath->query('.//img', $item->item(0))->item(0);
        $this->assertNotNull($gambar);
        $this->assertSame(GambarPublik::url('produk/tote.jpg'), $gambar->getAttribute('src'));

        $alamat = $xpath->query('.//*[@data-alamat-pengiriman]', $akar)->item(0);
        $this->assertNotNull($alamat);
        $this->assertStringContainsString('Andhi', $alamat->textContent);
        $this->assertStringContainsString('+628123456789', $alamat->textContent);
        $this->assertStringContainsString('Jl. Sumur Bandung No. 1', $alamat->textContent);
        $this->assertStringContainsString('SUMUR BANDUNG, BANDUNG, JAWA BARAT, 40111', $alamat->textContent);

        $kurirBagian = $xpath->query('.//*[@data-kurir-pengiriman]', $akar)->item(0);
        $this->assertNotNull($kurirBagian);
        $this->assertStringContainsString('JNE', $kurirBagian->textContent);
        $this->assertStringContainsString('REG', $kurirBagian->textContent);
        $this->assertStringNotContainsString('JP123456789', $kurirBagian->textContent);
        $this->assertNull($xpath->query('.//*[@data-tautan-lacak]', $kurirBagian)->item(0));

        $ringkasan = $xpath->query('.//*[@data-ringkasan-pesanan]', $akar)->item(0);
        $this->assertNotNull($ringkasan);
        $this->assertStringContainsString('Rp 40.000', $ringkasan->textContent);
        $this->assertStringContainsString('Rp 8.000', $ringkasan->textContent);
        $this->assertStringContainsString('Rp 5.000', $ringkasan->textContent);
        $this->assertStringContainsString('Rp 43.000', $ringkasan->textContent);
        $this->assertStringContainsString('Subtotal', $ringkasan->textContent);
        $this->assertStringContainsString('Ongkir', $ringkasan->textContent);
        $this->assertStringContainsString('Diskon', $ringkasan->textContent);
        $this->assertStringContainsString('Total', $ringkasan->textContent);

        // JSON tetap utuh.
        $this->actingAs($this->user)
            ->getJson('/pesanan/INV-JADI-DETAIL')
            ->assertOk()
            ->assertJsonPath('data.nomor_pesanan', 'INV-JADI-DETAIL')
            ->assertJsonPath('data.status', 'diproses')
            ->assertJsonPath('data.item.0.gambar_url', GambarPublik::url('produk/tote.jpg'));
    }

    public function test_detail_custom_menampilkan_timeline_enam_langkah_chip_revisi_sla_dan_preview_desain(): void
    {
        $varian = $this->varian('custom', 'produk/custom.jpg');
        $desain = Design::create([
            'user_id' => $this->user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => 'desain/preview.png',
            'status' => 'perlu_revisi',
            'catatan_revisi' => 'Perbesar logo 10%',
        ]);

        $pesanan = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-CUSTOM-DETAIL',
            'status' => 'menunggu_revisi_desain',
            'total' => 50000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'subtotal_barang' => 50000,
            'nama_varian' => 'L / Natural',
        ], 1, $desain->id, 5);
        $pesanan->forceFill(['created_at' => $this->waktu(2026, 10, 28, 10, 0)])->save();

        $this->riwayat($pesanan, null, 'menunggu_validasi', $this->waktu(2026, 10, 28, 10, 0));
        $this->riwayat($pesanan, 'menunggu_validasi', 'menunggu_revisi_desain', $this->waktu(2026, 10, 29, 9, 0));

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-CUSTOM-DETAIL')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $akar = $xpath->query('//*[@data-pesanan-detail]')->item(0);

        $badge = $xpath->query('.//*[@data-badge-status]', $akar);
        $this->assertSame(3, $badge->length);
        $this->assertStringContainsString('Menunggu Revisi Desain', $badge->item(0)->textContent);
        $this->assertStringContainsString('Belum Dibayar', $badge->item(1)->textContent);
        $this->assertStringContainsString('Perlu Revisi', $badge->item(2)->textContent);

        $langkah = $xpath->query('.//*[@data-timeline-pesanan]//*[@data-langkah-timeline]', $akar);
        $this->assertSame(6, $langkah->length);

        $judul = [];
        foreach ($langkah as $satu) {
            $judul[] = trim($xpath->query('.//h3', $satu)->item(0)->textContent);
        }
        $this->assertSame(
            ['Pesanan Dibuat', 'Validasi Desain', 'Pembayaran', 'Produksi', 'Dikirim', 'Selesai'],
            $judul
        );

        $validasi = $langkah->item(1);
        $this->assertSame('berjalan', $validasi->getAttribute('data-keadaan'));
        $this->assertSame('step', $validasi->getAttribute('aria-current'));
        $chipValidasi = $xpath->query('.//*[@data-status-chip]', $validasi)->item(0);
        $this->assertNotNull($chipValidasi);
        $this->assertStringContainsString('Perlu Revisi', $chipValidasi->textContent);
        $subteks = $xpath->query('.//*[@data-subteks-timeline]', $validasi)->item(0)->textContent;
        $this->assertStringContainsString('29 Oktober 2026, 09:00 WIB', $subteks);
        $this->assertStringNotContainsString('Belum berlangsung', $subteks);

        $produksi = $langkah->item(3);
        $this->assertSame('belum', $produksi->getAttribute('data-keadaan'));
        $sla = $xpath->query('.//*[@data-sla-produksi]', $produksi)->item(0);
        $this->assertNotNull($sla);
        $this->assertStringContainsString('SLA 5 hari kerja', $sla->textContent);

        $item = $xpath->query('.//*[@data-item-pesanan]', $akar)->item(0);
        $this->assertNotNull($item);
        $gambar = $xpath->query('.//img', $item)->item(0);
        $this->assertNotNull($gambar);
        $this->assertSame(GambarPublik::url('desain/preview.png'), $gambar->getAttribute('src'));

        $desainItem = $xpath->query('.//*[@data-desain-item]', $item)->item(0);
        $this->assertNotNull($desainItem);
        $this->assertStringContainsString('Perlu Revisi', $desainItem->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-status-chip]', $desainItem)->item(0));
    }

    public function test_detail_menunggu_pembayaran_menampilkan_batas_bayar_dan_chip_menunggu_pembayaran(): void
    {
        $varian = $this->varian('jadi', 'produk/tote.jpg');
        $pesanan = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-TAGIHAN',
            'status' => 'menunggu_pembayaran',
            'kadaluwarsa_pada' => $this->waktu(2026, 10, 29, 15, 52),
        ]);
        $pesanan->forceFill(['created_at' => $this->waktu(2026, 10, 28, 15, 52)])->save();
        $this->riwayat($pesanan, null, 'menunggu_pembayaran', $this->waktu(2026, 10, 28, 15, 52));

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-TAGIHAN')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $langkah = $xpath->query('//*[@data-langkah-timeline]');
        $this->assertSame(5, $langkah->length);

        $pembayaran = $langkah->item(1);
        $this->assertSame('berjalan', $pembayaran->getAttribute('data-keadaan'));
        $this->assertSame('step', $pembayaran->getAttribute('aria-current'));
        $chip = $xpath->query('.//*[@data-status-chip]', $pembayaran)->item(0);
        $this->assertNotNull($chip);
        $this->assertStringContainsString('Menunggu Pembayaran', $chip->textContent);
        $this->assertStringContainsString(
            'Batas bayar 29 Oktober 2026, 15:52 WIB',
            $xpath->query('.//*[@data-subteks-timeline]', $pembayaran)->item(0)->textContent
        );

        $badgePembayaran = $xpath->query('//*[@data-badge-status="pembayaran"]')->item(0);
        $this->assertNotNull($badgePembayaran);
        $this->assertStringContainsString('Belum Dibayar', $badgePembayaran->textContent);

        foreach ([$langkah->item(2), $langkah->item(3), $langkah->item(4)] as $belum) {
            $this->assertSame('belum', $belum->getAttribute('data-keadaan'));
            $this->assertSame(
                'Belum berlangsung',
                trim($xpath->query('.//*[@data-subteks-timeline]', $belum)->item(0)->textContent)
            );
            $this->assertSame(0, $xpath->query('.//*[@data-status-chip]', $belum)->length);
        }
    }

    public function test_detail_dikirim_menampilkan_resi_tautan_lacak_tanpa_chip_dan_placeholder_gambar(): void
    {
        $varian = $this->varian('jadi', null);
        $kurir = $this->kurir('sicepat', 'SiCepat', 'REG');
        $pesanan = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-DIKIRIM',
            'status' => 'dikirim',
            'courier_id' => $kurir->id,
            'nomor_resi' => 'JP123456789',
            'dikirim_pada' => $this->waktu(2026, 10, 30, 10, 0),
        ]);
        $pesanan->forceFill(['created_at' => $this->waktu(2026, 10, 28, 15, 52)])->save();
        $this->tagihan($pesanan, 'lunas', $this->waktu(2026, 10, 28, 16, 10));
        $this->riwayat($pesanan, null, 'menunggu_pembayaran', $this->waktu(2026, 10, 28, 15, 52));
        $this->riwayat($pesanan, 'menunggu_pembayaran', 'diproses', $this->waktu(2026, 10, 28, 16, 10));
        $this->riwayat($pesanan, 'diproses', 'dikirim', $this->waktu(2026, 10, 30, 10, 0));

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-DIKIRIM')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $langkah = $xpath->query('//*[@data-langkah-timeline]');
        $this->assertSame(5, $langkah->length);

        $dikirim = $langkah->item(3);
        $this->assertSame('berjalan', $dikirim->getAttribute('data-keadaan'));
        $this->assertSame('step', $dikirim->getAttribute('aria-current'));
        $this->assertSame(0, $xpath->query('.//*[@data-status-chip]', $dikirim)->length);
        $this->assertStringContainsString(
            '30 Oktober 2026, 10:00 WIB',
            $xpath->query('.//*[@data-subteks-timeline]', $dikirim)->item(0)->textContent
        );
        $this->assertSame('belum', $langkah->item(4)->getAttribute('data-keadaan'));

        $kurirBagian = $xpath->query('//*[@data-kurir-pengiriman]')->item(0);
        $this->assertNotNull($kurirBagian);
        $this->assertStringContainsString('SiCepat', $kurirBagian->textContent);
        $this->assertStringContainsString('JP123456789', $kurirBagian->textContent);
        $this->assertStringContainsString('tracking tidak tersedia untuk kurir ini', $kurirBagian->textContent);

        $tautan = $xpath->query('.//a[@data-tautan-lacak]', $kurirBagian)->item(0);
        $this->assertNotNull($tautan);
        $this->assertSame('https://www.sicepat.com/', $tautan->getAttribute('href'));
        $this->assertSame('_blank', $tautan->getAttribute('target'));
        $this->assertStringContainsString('noopener', $tautan->getAttribute('rel'));
        $this->assertNotNull($xpath->query('.//i[@data-lucide="external-link"]', $tautan)->item(0));

        $item = $xpath->query('//*[@data-item-pesanan]')->item(0);
        $this->assertNotNull($item);
        $this->assertSame(0, $xpath->query('.//img', $item)->length);
        $kosong = $xpath->query('.//*[@data-gambar-kosong]', $item)->item(0);
        $this->assertNotNull($kosong);
        $this->assertSame('img', $kosong->getAttribute('role'));
        $this->assertSame('Gambar produk tidak tersedia', $kosong->getAttribute('aria-label'));
    }

    public function test_detail_dibatalkan_menampilkan_alasan_dan_chip_dibatalkan_di_timeline(): void
    {
        $varian = $this->varian('jadi', 'produk/tote.jpg');
        $pesanan = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-BATAL',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Batas pembayaran 24 jam terlewat',
        ]);
        $pesanan->forceFill(['created_at' => $this->waktu(2026, 10, 28, 15, 52)])->save();
        $this->riwayat($pesanan, null, 'menunggu_pembayaran', $this->waktu(2026, 10, 28, 15, 52));
        $this->riwayat($pesanan, 'menunggu_pembayaran', 'dibatalkan', $this->waktu(2026, 10, 29, 15, 52));

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-BATAL')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $alasan = $xpath->query('//*[@data-alasan-pembatalan]')->item(0);
        $this->assertNotNull($alasan);
        $this->assertStringContainsString('Batas pembayaran 24 jam terlewat', $alasan->textContent);

        $langkah = $xpath->query('//*[@data-langkah-timeline]');
        $pembayaran = $langkah->item(1);
        $this->assertSame('berjalan', $pembayaran->getAttribute('data-keadaan'));
        $chip = $xpath->query('.//*[@data-status-chip]', $pembayaran)->item(0);
        $this->assertNotNull($chip);
        $this->assertStringContainsString('Dibatalkan', $chip->textContent);
        $this->assertStringContainsString(
            '29 Oktober 2026, 15:52 WIB',
            $xpath->query('.//*[@data-subteks-timeline]', $pembayaran)->item(0)->textContent
        );
        $this->assertSame('belum', $langkah->item(2)->getAttribute('data-keadaan'));
    }

    public function test_detail_tidak_ditemukan_atau_milik_user_lain_diarahkan_ke_riwayat_dengan_pesan(): void
    {
        $pesananOrangLain = $this->pesanan($this->varian('jadi', 'produk/tote.jpg'), [
            'nomor_pesanan' => 'INV-MILIK-ORANG',
        ], 1, null, null, User::factory()->create(['role' => 'user']));

        $this->actingAs($this->user)
            ->get('/pesanan/INV-MILIK-ORANG')
            ->assertRedirect(route('pesanan.index'))
            ->assertSessionHas('error', 'Pesanan tidak ditemukan');

        $this->actingAs($this->user)
            ->get('/pesanan/INV-TIDAK-ADA')
            ->assertRedirect(route('pesanan.index'))
            ->assertSessionHas('error', 'Pesanan tidak ditemukan');

        $halaman = $this->actingAs($this->user)
            ->followingRedirects()
            ->get('/pesanan/INV-MILIK-ORANG');
        $halaman->assertOk()->assertViewIs('storefront.pesanan.index');

        $xpath = $this->xpath($halaman->getContent());
        $flash = $xpath->query('//*[@data-flash-error]')->item(0);
        $this->assertNotNull($flash);
        $this->assertSame('alert', $flash->getAttribute('role'));
        $this->assertStringContainsString('Pesanan tidak ditemukan', $flash->textContent);

        $this->assertNotSame($this->user->id, $pesananOrangLain->user_id);

        $this->actingAs($this->user)
            ->getJson('/pesanan/INV-MILIK-ORANG')
            ->assertStatus(404)
            ->assertJson(['message' => 'Pesanan tidak ditemukan']);
    }

    private function varian(string $tipe, ?string $gambar): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $tipe === 'custom' ? 'Tote Bag Custom' : 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => $tipe,
            'harga_dasar' => 20000,
            'sla_hari' => $tipe === 'custom' ? 5 : null,
            'gambar' => $gambar,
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
    private function pesanan(
        Variant $varian,
        array $ganti = [],
        int $jumlah = 2,
        ?int $designId = null,
        ?int $slaHari = null,
        ?User $pemilik = null,
    ): Order {
        $pemilik ??= $this->user;

        $pesanan = Order::create(array_merge([
            'user_id' => $pemilik->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_pembayaran',
            'subtotal_barang' => $varian->harga * $jumlah,
            'ongkir' => 8000,
            'diskon_voucher' => 0,
            'total' => ($varian->harga * $jumlah) + 8000,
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
            'quantity' => $jumlah,
            'harga_satuan' => $varian->harga,
            'sla_hari' => $slaHari,
        ]);

        return $pesanan;
    }

    private function tagihan(Order $pesanan, string $status, Carbon $dibayarPada): Payment
    {
        return Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-snap-uji',
            'jumlah' => $pesanan->total,
            'status' => $status,
            'kadaluwarsa_pada' => $pesanan->kadaluwarsa_pada,
            'dibayar_pada' => $dibayarPada,
        ]);
    }

    private function riwayat(Order $pesanan, ?string $lama, string $baru, Carbon $waktu): OrderStatusHistory
    {
        $baris = OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => $lama,
            'status_baru' => $baru,
            'diubah_oleh' => $this->user->id,
        ]);

        $baris->forceFill(['created_at' => $waktu])->save();

        return $baris;
    }

    private function waktu(int $tahun, int $bulan, int $hari, int $jam, int $menit): Carbon
    {
        return Carbon::create($tahun, $bulan, $hari, $jam, $menit, 0, 'Asia/Jakarta');
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
