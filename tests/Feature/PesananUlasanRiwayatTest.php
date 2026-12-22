<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ORDR-01 langkah 5: ulasan produk (FR-ORDR-05) dan riwayat pembayaran
 * (FR-PAYM-04) di halaman detail pesanan.
 * - Pesanan Selesai: aksi `Beri Ulasan` (Primary) menuju bagian ulasan;
 *   tiap item punya form rating 1-5 + komentar (POST) atau mode edit (PUT)
 *   bila sudah diulas, dengan tanda `Diedit`.
 * - Pesanan belum Selesai tidak menampilkan form ulasan.
 * - Riwayat Pembayaran menampilkan transaksi terbaru dulu, status CMP-07,
 *   status refund bila ada, dan tautan unduh bukti untuk transaksi Lunas.
 * - Pesanan tanpa transaksi tidak menampilkan kartu riwayat pembayaran.
 */
class PesananUlasanRiwayatTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_selesai_menampilkan_beri_ulasan_form_rating_dan_mode_edit(): void
    {
        $varian = $this->varian();
        $pesanan = $this->pesanan([
            'nomor_pesanan' => 'INV-ULASAN',
            'status' => 'selesai',
        ], $varian);

        $itemPertama = $pesanan->orderItems()->first();
        $itemKedua = $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'M / Hitam',
            'sku' => $varian->sku,
            'quantity' => 1,
            'harga_satuan' => 20000,
        ]);
        $ulasan = Review::create([
            'user_id' => $this->user->id,
            'product_id' => $varian->product_id,
            'order_item_id' => $itemKedua->id,
            'rating' => 4,
            'komentar' => 'Bahan tebal dan jahitan rapi.',
            'is_edited' => true,
        ]);

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-ULASAN')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.show')
            ->getContent();

        $xpath = $this->xpath($html);
        $akar = $xpath->query('//*[@data-pesanan-detail]')->item(0);
        $this->assertNotNull($akar);

        $aksi = $xpath->query('.//*[@data-aksi-pesanan]', $akar)->item(0);
        $this->assertNotNull($aksi);

        $beriUlasan = $xpath->query('.//a[@data-aksi="ulasan"]', $aksi)->item(0);
        $this->assertNotNull($beriUlasan);
        $this->assertSame('#ulasan-pesanan', $beriUlasan->getAttribute('href'));
        $this->assertSame('primary', $beriUlasan->getAttribute('data-varian'));
        $this->assertStringContainsString('Beri Ulasan', $beriUlasan->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="star"]', $beriUlasan)->item(0));
        $this->assertSame(1, $xpath->query('.//*[@data-varian="primary"]', $aksi)->length);
        $this->assertSame(1, $xpath->query('//*[@data-varian="primary"]')->length);

        $seksi = $xpath->query('.//*[@data-ulasan-pesanan]', $akar)->item(0);
        $this->assertNotNull($seksi);
        $this->assertSame('ulasan-pesanan', $seksi->getAttribute('id'));

        $daftar = $xpath->query('.//*[@data-ulasan-produk]', $seksi);
        $this->assertSame(2, $daftar->length);

        // Item pertama belum diulas: form POST dengan radio rating 1-5.
        $barisPertama = $daftar->item(0);
        $this->assertSame((string) $itemPertama->id, $barisPertama->getAttribute('data-item-id'));

        $formBaru = $xpath->query('.//form[@data-form-ulasan]', $barisPertama)->item(0);
        $this->assertNotNull($formBaru);
        $this->assertSame(route('pesanan.ulasan.store', 'INV-ULASAN'), $formBaru->getAttribute('data-url'));
        $this->assertSame('post', $formBaru->getAttribute('data-metode'));

        $itemTersembunyi = $xpath->query('.//input[@type="hidden"][@name="order_item_id"]', $formBaru)->item(0);
        $this->assertNotNull($itemTersembunyi);
        $this->assertSame((string) $itemPertama->id, $itemTersembunyi->getAttribute('value'));

        $radio = $xpath->query('.//input[@type="radio"][@name="rating"]', $formBaru);
        $this->assertSame(5, $radio->length);
        $nilai = [];
        foreach ($radio as $satu) {
            $nilai[] = $satu->getAttribute('value');
            $this->assertTrue($satu->hasAttribute('required'));
        }
        $this->assertSame(['5', '4', '3', '2', '1'], $nilai);

        $komentar = $xpath->query('.//textarea[@name="komentar"]', $formBaru)->item(0);
        $this->assertNotNull($komentar);
        $this->assertTrue($komentar->hasAttribute('required'));
        $this->assertSame('1000', $komentar->getAttribute('maxlength'));
        $this->assertSame('', trim($komentar->textContent));

        $galat = $xpath->query('.//*[@data-error-ulasan]', $formBaru)->item(0);
        $this->assertNotNull($galat);
        $this->assertSame('alert', $galat->getAttribute('role'));
        $this->assertTrue($galat->hasAttribute('hidden'));

        $kirim = $xpath->query('.//button[@data-kirim-ulasan]', $formBaru)->item(0);
        $this->assertNotNull($kirim);
        $this->assertSame('submit', $kirim->getAttribute('type'));
        $this->assertSame('secondary', $kirim->getAttribute('data-varian'));
        $this->assertStringContainsString('Kirim Ulasan', $kirim->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-label-kirim-ulasan]', $kirim)->item(0));

        // Item kedua sudah diulas: tampil ulasan + tanda Diedit + form edit PUT.
        $barisKedua = $daftar->item(1);
        $tersimpan = $xpath->query('.//*[@data-ulasan-tersimpan]', $barisKedua)->item(0);
        $this->assertNotNull($tersimpan);
        $this->assertStringContainsString('Rating 4 dari 5', $tersimpan->textContent);
        $this->assertStringContainsString('Bahan tebal dan jahitan rapi.', $tersimpan->textContent);
        $diedit = $xpath->query('.//*[@data-ulasan-diedit]', $tersimpan)->item(0);
        $this->assertNotNull($diedit);
        $this->assertStringContainsString('Diedit', $diedit->textContent);

        $detailEdit = $xpath->query('.//details[@data-edit-ulasan]', $barisKedua)->item(0);
        $this->assertNotNull($detailEdit);
        $this->assertStringContainsString('Edit Ulasan', $xpath->query('.//summary', $detailEdit)->item(0)->textContent);

        $formEdit = $xpath->query('.//form[@data-form-ulasan]', $detailEdit)->item(0);
        $this->assertNotNull($formEdit);
        $this->assertSame(
            route('pesanan.ulasan.update', ['INV-ULASAN', $ulasan->id]),
            $formEdit->getAttribute('data-url')
        );
        $this->assertSame('put', $formEdit->getAttribute('data-metode'));
        $this->assertSame(0, $xpath->query('.//input[@name="order_item_id"]', $formEdit)->length);

        $radioTerpilih = $xpath->query('.//input[@type="radio"][@name="rating"][@checked]', $formEdit);
        $this->assertSame(1, $radioTerpilih->length);
        $this->assertSame('4', $radioTerpilih->item(0)->getAttribute('value'));

        $komentarEdit = $xpath->query('.//textarea[@name="komentar"]', $formEdit)->item(0);
        $this->assertNotNull($komentarEdit);
        $this->assertSame('Bahan tebal dan jahitan rapi.', trim($komentarEdit->textContent));

        $simpan = $xpath->query('.//button[@data-kirim-ulasan]', $formEdit)->item(0);
        $this->assertNotNull($simpan);
        $this->assertStringContainsString('Simpan Perubahan', $simpan->textContent);

        // JSON detail tetap membawa ulasan per item (field lama tetap utuh).
        $this->actingAs($this->user)
            ->getJson('/pesanan/INV-ULASAN')
            ->assertOk()
            ->assertJsonPath('data.item.0.ulasan', null)
            ->assertJsonPath('data.item.1.ulasan.id', $ulasan->id)
            ->assertJsonPath('data.item.1.ulasan.rating', 4)
            ->assertJsonPath('data.item.1.ulasan.is_edited', true);
    }

    public function test_form_ulasan_hanya_tampil_untuk_pesanan_selesai(): void
    {
        $varian = $this->varian();
        $selesai = $this->pesanan([
            'nomor_pesanan' => 'INV-SELESAI-ULASAN',
            'status' => 'selesai',
        ], $varian);

        $xpathSelesai = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/'.$selesai->nomor_pesanan)->assertOk()->getContent()
        );
        $this->assertNotNull($xpathSelesai->query('//*[@data-ulasan-pesanan]')->item(0));
        $this->assertSame(1, $xpathSelesai->query('//*[@data-form-ulasan]')->length);

        foreach (['dikirim', 'diproses'] as $status) {
            $pesanan = $this->pesanan([
                'nomor_pesanan' => 'INV-BELUM-'.$status,
                'status' => $status,
            ], $varian);

            $xpath = $this->xpath(
                $this->actingAs($this->user)->get('/pesanan/'.$pesanan->nomor_pesanan)->assertOk()->getContent()
            );

            $this->assertSame(0, $xpath->query('//*[@data-ulasan-pesanan]')->length, "Status {$status} tidak boleh punya bagian ulasan.");
            $this->assertSame(0, $xpath->query('//*[@data-form-ulasan]')->length);
            $this->assertSame(0, $xpath->query('//*[@data-aksi="ulasan"]')->length);
        }
    }

    public function test_riwayat_pembayaran_menampilkan_transaksi_status_refund_dan_bukti(): void
    {
        $varian = $this->varian();
        $pesanan = $this->pesanan([
            'nomor_pesanan' => 'INV-BAYAR-RIWAYAT',
            'status' => 'dibatalkan',
        ], $varian);

        $lunas = Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-lunas',
            'jumlah' => 48000,
            'metode' => 'bank_transfer',
            'status' => 'lunas',
            'dibayar_pada' => Carbon::create(2026, 10, 28, 16, 10, 0, 'Asia/Jakarta'),
        ]);
        $dikembalikan = Payment::create([
            'order_id' => $pesanan->id,
            'snap_token' => 'token-refund',
            'jumlah' => 48000,
            'metode' => 'qris',
            'status' => 'dikembalikan',
            'dibayar_pada' => Carbon::create(2026, 10, 28, 17, 0, 0, 'Asia/Jakarta'),
            'dikembalikan_pada' => Carbon::create(2026, 10, 29, 10, 30, 0, 'Asia/Jakarta'),
            'jumlah_dikembalikan' => 48000,
        ]);

        $html = $this->actingAs($this->user)
            ->get('/pesanan/INV-BAYAR-RIWAYAT')
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);
        $seksi = $xpath->query('//*[@data-riwayat-pembayaran]')->item(0);
        $this->assertNotNull($seksi);
        $this->assertStringContainsString('Riwayat Pembayaran', $seksi->textContent);

        $baris = $xpath->query('.//*[@data-pembayaran-item]', $seksi);
        $this->assertSame(2, $baris->length);

        // Transaksi terbaru (refund) tampil lebih dulu.
        $pertama = $baris->item(0);
        $this->assertStringContainsString('28 Oktober 2026, 17:00 WIB', $pertama->textContent);
        $this->assertStringContainsString('QRIS', $pertama->textContent);
        $this->assertStringContainsString('Rp 48.000', $pertama->textContent);

        $chipPertama = $xpath->query('.//*[@data-status-chip]', $pertama)->item(0);
        $this->assertNotNull($chipPertama);
        $this->assertSame('pembayaran', $chipPertama->getAttribute('data-domain'));
        $this->assertSame('dikembalikan', $chipPertama->getAttribute('data-status'));
        $this->assertStringContainsString('Dikembalikan', $chipPertama->textContent);

        $refund = $xpath->query('.//*[@data-status-refund]', $pertama)->item(0);
        $this->assertNotNull($refund);
        $this->assertStringContainsString('Dana dikembalikan Rp 48.000', $refund->textContent);
        $this->assertStringContainsString('29 Oktober 2026, 10:30 WIB', $refund->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-unduh-bukti]', $pertama)->length);

        $kedua = $baris->item(1);
        $this->assertStringContainsString('28 Oktober 2026, 16:10 WIB', $kedua->textContent);
        $this->assertStringContainsString('Transfer Bank', $kedua->textContent);
        $this->assertStringContainsString('Rp 48.000', $kedua->textContent);

        $chipKedua = $xpath->query('.//*[@data-status-chip]', $kedua)->item(0);
        $this->assertNotNull($chipKedua);
        $this->assertSame('lunas', $chipKedua->getAttribute('data-status'));
        $this->assertStringContainsString('Lunas', $chipKedua->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-status-refund]', $kedua)->length);

        $unduh = $xpath->query('.//a[@data-unduh-bukti]', $kedua)->item(0);
        $this->assertNotNull($unduh);
        $this->assertSame(route('riwayat-pembayaran.bukti', $lunas->id), $unduh->getAttribute('href'));
        $this->assertStringContainsString('Unduh Bukti Bayar', $unduh->textContent);
        $this->assertNotNull($xpath->query('.//i[@data-lucide="download"]', $unduh)->item(0));

        // JSON detail membawa riwayat pembayaran sebagai field tambahan.
        $this->actingAs($this->user)
            ->getJson('/pesanan/INV-BAYAR-RIWAYAT')
            ->assertOk()
            ->assertJsonCount(2, 'data.pembayaran')
            ->assertJsonPath('data.pembayaran.0.id', $dikembalikan->id)
            ->assertJsonPath('data.pembayaran.0.status', 'dikembalikan')
            ->assertJsonPath('data.pembayaran.0.metode', 'qris')
            ->assertJsonPath('data.pembayaran.0.nominal', 48000)
            ->assertJsonPath('data.pembayaran.0.bisa_unduh_bukti', false)
            ->assertJsonPath('data.pembayaran.0.refund.jumlah_dikembalikan', 48000)
            ->assertJsonPath('data.pembayaran.1.id', $lunas->id)
            ->assertJsonPath('data.pembayaran.1.status', 'lunas')
            ->assertJsonPath('data.pembayaran.1.bisa_unduh_bukti', true)
            ->assertJsonPath('data.pembayaran.1.refund', null);

        // Pesanan tanpa transaksi pembayaran tidak menampilkan kartu kosong.
        $tanpaBayar = $this->pesanan([
            'nomor_pesanan' => 'INV-TANPA-BAYAR',
            'status' => 'menunggu_validasi',
        ], $varian);

        $xpathTanpa = $this->xpath(
            $this->actingAs($this->user)->get('/pesanan/'.$tanpaBayar->nomor_pesanan)->assertOk()->getContent()
        );
        $this->assertSame(0, $xpathTanpa->query('//*[@data-riwayat-pembayaran]')->length);
    }

    public function test_skrip_pesanan_menangani_form_ulasan(): void
    {
        $js = file_get_contents(resource_path('js/pesanan.js'));

        foreach ([
            'data-form-ulasan',
            'data-kirim-ulasan',
            'data-label-kirim-ulasan',
            'data-error-ulasan',
            'data-teks-error-ulasan',
            'data-komentar-ulasan',
            'data-rating-ulasan',
            'data-pilihan-rating',
            'data-metode',
            'window.axios.put',
            'Rating wajib dipilih',
            'Ulasan wajib diisi',
            'Ulasan maksimal 1000 karakter',
            'Ulasan berhasil dikirim',
            'Ulasan diperbarui',
            'Memproses...',
            'aria-busy',
            'tampilkanToast',
            '=== 401',
            'perbaruiBintang',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di pesanan.js.");
        }
    }

    private function varian(): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'gambar' => 'produk/tote.jpg',
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function pesanan(array $ganti = [], ?Variant $varian = null): Order
    {
        $varian ??= $this->varian();

        $pesanan = Order::create(array_merge([
            'user_id' => $this->user->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'selesai',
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
            'nama_produk' => $varian->product->nama,
            'nama_varian' => 'M / Hitam',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 20000,
        ]);

        OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => null,
            'status_baru' => $pesanan->status,
            'diubah_oleh' => $this->user->id,
        ]);

        return $pesanan;
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
