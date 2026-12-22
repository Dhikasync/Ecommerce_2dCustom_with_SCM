<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Order;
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
 * S-ORDR-01 langkah 1: halaman Riwayat Pesanan ("/pesanan") untuk browser.
 * - JSON tetap utuh; browser mendapat Blade `storefront.pesanan.index`.
 * - Filter hanya status pesanan (tanpa tab "Perlu Revisi").
 * - Kartu pesanan: nomor, tanggal WIB, thumbnail/placeholder, total, 3 chip.
 * - Desain Perlu Revisi tampil sebagai badge + tautan "Revisi Desain".
 * - Riwayat kosong memakai CMP-10 "Belum ada pesanan" + "Jelajahi Katalog".
 */
class PesananRiwayatTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_riwayat_menampilkan_kartu_tiga_chip_filter_dan_tautan_detail(): void
    {
        $varian = $this->varian('produk/tote.jpg');

        $jadi = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-JADI-001',
            'status' => 'menunggu_pembayaran',
            'total' => 48000,
        ]);
        $jadi->forceFill(['created_at' => Carbon::create(2026, 10, 28, 15, 52, 0, 'Asia/Jakarta')])->save();

        $custom = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-CUSTOM-002',
            'status' => 'menunggu_revisi_desain',
            'total' => 75000,
        ], 'perlu_revisi');

        $html = $this->actingAs($this->user)
            ->get('/pesanan')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.index')
            ->getContent();

        $xpath = $this->xpath($html);

        $this->assertNotNull($xpath->query('//*[@data-storefront-header]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-storefront-footer]')->item(0));
        $this->assertNotNull($xpath->query('//a[@href="#konten-utama"]')->item(0));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertStringContainsString('Pesanan Saya', $xpath->query('//h1')->item(0)->textContent);

        $akar = $xpath->query('//*[@data-halaman-pesanan]')->item(0);
        $this->assertNotNull($akar);

        $filter = $xpath->query('.//*[@data-filter-status]', $akar)->item(0);
        $this->assertNotNull($filter);
        $tautanFilter = $xpath->query('.//a', $filter);
        $this->assertSame(10, $tautanFilter->length);

        $labelFilter = [];
        foreach ($tautanFilter as $tautan) {
            $labelFilter[] = trim(preg_replace('/\s+/', ' ', $tautan->textContent));
        }

        $this->assertContains('Semua', $labelFilter);
        foreach ([
            'Menunggu Validasi',
            'Menunggu Revisi Desain',
            'Menunggu Pembayaran',
            'Diproses',
            'Sedang Dicetak',
            'Siap Kirim',
            'Dikirim',
            'Selesai',
            'Dibatalkan',
        ] as $label) {
            $this->assertContains($label, $labelFilter);
        }
        $this->assertNotContains('Perlu Revisi', $labelFilter);

        $aktif = $xpath->query('.//a[@aria-current="page"]', $filter)->item(0);
        $this->assertNotNull($aktif);
        $this->assertStringContainsString('Semua', $aktif->textContent);

        $kartu = $xpath->query('.//*[@data-kartu-pesanan]', $akar);
        $this->assertSame(2, $kartu->length);

        // Urutan terbaru di atas: custom dibuat setelah jadi.
        $this->assertStringContainsString('INV-CUSTOM-002', $kartu->item(0)->textContent);
        $this->assertStringContainsString('INV-JADI-001', $kartu->item(1)->textContent);

        $kartuJadi = $kartu->item(1);
        $this->assertStringContainsString('Rp 48.000', $kartuJadi->textContent);
        $this->assertStringContainsString('28 Oktober 2026, 15:52 WIB', $kartuJadi->textContent);

        $tautanDetail = $xpath->query('.//a[@href="'.route('pesanan.show', 'INV-JADI-001').'"]', $kartuJadi)->item(0);
        $this->assertNotNull($tautanDetail);

        $gambar = $xpath->query('.//img', $kartuJadi)->item(0);
        $this->assertNotNull($gambar);
        $this->assertSame(GambarPublik::url('produk/tote.jpg'), $gambar->getAttribute('src'));

        $chipJadi = $xpath->query('.//*[@data-status-chip]', $kartuJadi);
        $this->assertSame(3, $chipJadi->length);
        $this->assertSame(
            ['pesanan', 'pembayaran', 'desain'],
            [
                $chipJadi->item(0)->getAttribute('data-domain'),
                $chipJadi->item(1)->getAttribute('data-domain'),
                $chipJadi->item(2)->getAttribute('data-domain'),
            ]
        );
        $this->assertStringContainsString('Menunggu Pembayaran', $chipJadi->item(0)->textContent);
        $this->assertStringContainsString('Belum Dibayar', $chipJadi->item(1)->textContent);
        $this->assertStringContainsString('Tidak Ada', $chipJadi->item(2)->textContent);
        foreach ($chipJadi as $chip) {
            $this->assertNotNull($xpath->query('.//i[@data-lucide]', $chip)->item(0));
        }

        $kartuCustom = $kartu->item(0);
        $chipCustom = $xpath->query('.//*[@data-status-chip]', $kartuCustom);
        $this->assertSame(3, $chipCustom->length);
        $this->assertStringContainsString('Menunggu Revisi Desain', $chipCustom->item(0)->textContent);
        $this->assertStringContainsString('Perlu Revisi', $chipCustom->item(2)->textContent);

        $revisi = $xpath->query('.//a[contains(normalize-space(.), "Revisi Desain")]', $kartuCustom)->item(0);
        $this->assertNotNull($revisi);

        // Thumbnail kosong memakai placeholder CMP-18.
        $gambarKosong = $xpath->query('.//*[@data-gambar-kosong]', $kartuCustom)->item(0);
        $this->assertNotNull($gambarKosong);
        $this->assertSame('img', $gambarKosong->getAttribute('role'));
        $this->assertSame('Gambar produk tidak tersedia', $gambarKosong->getAttribute('aria-label'));
        $this->assertSame(0, $xpath->query('.//img', $kartuCustom)->length);
    }

    public function test_filter_status_menyaring_daftar_dan_json_tetap_utuh(): void
    {
        $varian = $this->varian('produk/tote.jpg');
        $menunggu = $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-MENUNGGU',
            'status' => 'menunggu_pembayaran',
        ]);
        $this->pesanan($varian, [
            'nomor_pesanan' => 'INV-DIPROSES',
            'status' => 'diproses',
        ]);

        $html = $this->actingAs($this->user)
            ->get('/pesanan?status=menunggu_pembayaran')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.index')
            ->getContent();

        $xpath = $this->xpath($html);
        $kartu = $xpath->query('//*[@data-kartu-pesanan]');
        $this->assertSame(1, $kartu->length);
        $this->assertStringContainsString('INV-MENUNGGU', $kartu->item(0)->textContent);
        $this->assertStringNotContainsString('INV-DIPROSES', $html);

        $filter = $xpath->query('//*[@data-filter-status]')->item(0);
        $aktif = $xpath->query('.//a[@aria-current="page"]', $filter)->item(0);
        $this->assertNotNull($aktif);
        $this->assertStringContainsString('Menunggu Pembayaran', $aktif->textContent);
        $this->assertSame(
            route('pesanan.index', ['status' => 'menunggu_pembayaran']),
            $aktif->getAttribute('href')
        );

        $this->actingAs($this->user)
            ->getJson('/pesanan')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nomor_pesanan', 'INV-DIPROSES')
            ->assertJsonPath('data.1.nomor_pesanan', 'INV-MENUNGGU')
            ->assertJsonPath('data.1.thumbnail', GambarPublik::url('produk/tote.jpg'));

        $this->actingAs($this->user)
            ->getJson('/pesanan?status=menunggu_pembayaran')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomor_pesanan', $menunggu->nomor_pesanan);

        $this->actingAs($this->user)
            ->getJson('/pesanan?status=perlu_revisi')
            ->assertStatus(422);
    }

    public function test_riwayat_kosong_menampilkan_empty_state_dan_tombol_jelajahi_katalog(): void
    {
        $html = $this->actingAs($this->user)
            ->get('/pesanan')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.index')
            ->getContent();

        $xpath = $this->xpath($html);
        $kosong = $xpath->query('//*[@data-pesanan-kosong]')->item(0);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada pesanan', $kosong->textContent);

        $katalog = $xpath->query('.//a[@data-jelajahi-katalog]', $kosong)->item(0);
        $this->assertNotNull($katalog);
        $this->assertSame(route('home'), $katalog->getAttribute('href'));
        $this->assertStringContainsString('Jelajahi Katalog', $katalog->textContent);
        $this->assertSame(0, $xpath->query('//*[@data-kartu-pesanan]')->length);
    }

    public function test_filter_tanpa_hasil_memberi_pesan_dan_tautan_kembali_ke_semua(): void
    {
        $varian = $this->varian('produk/tote.jpg');
        $this->pesanan($varian, ['nomor_pesanan' => 'INV-DIPROSES', 'status' => 'diproses']);

        $html = $this->actingAs($this->user)
            ->get('/pesanan?status=selesai')
            ->assertOk()
            ->assertViewIs('storefront.pesanan.index')
            ->getContent();

        $xpath = $this->xpath($html);
        $kosong = $xpath->query('//*[@data-filter-kosong]')->item(0);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Tidak ada pesanan dengan status ini', $kosong->textContent);

        $semua = $xpath->query('.//a[@href="'.route('pesanan.index').'"]', $kosong)->item(0);
        $this->assertNotNull($semua);
        $this->assertStringContainsString('Lihat Semua Pesanan', $semua->textContent);
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/pesanan')->assertRedirect(route('login'));
    }

    private function varian(?string $gambar): Variant
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tote Bag',
            'deskripsi' => 'Tas kanvas',
            'tipe' => 'jadi',
            'harga_dasar' => 20000,
            'gambar' => $gambar,
            'is_aktif' => true,
        ]);

        return $produk->variants()->create([
            'sku' => 'TOTE-'.strtoupper((string) Str::ulid()),
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function pesanan(Variant $varian, array $ganti = [], ?string $statusDesain = null): Order
    {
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

        $desain = $statusDesain === null ? null : Design::create([
            'user_id' => $this->user->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => []],
            'preview_gambar' => null,
            'status' => $statusDesain,
        ]);

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'design_id' => $desain?->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'TOTE-1',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 20000,
        ]);

        if (($ganti['status'] ?? null) === 'diproses') {
            Payment::create([
                'order_id' => $pesanan->id,
                'snap_token' => 'token-snap-uji',
                'jumlah' => $pesanan->total,
                'status' => 'lunas',
                'kadaluwarsa_pada' => $pesanan->kadaluwarsa_pada,
            ]);
        }

        return $pesanan;
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
