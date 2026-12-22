<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-PROF-01 langkah 7/7: Riwayat Pembayaran di profil (FR-PAYM-04 #1/#2/#3,
 * UC-34). Browser mendapat halaman Blade di dalam layout profil; permintaan
 * JSON tetap mendapat kontrak lama.
 */
class RiwayatPembayaranStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login_saat_membuka_riwayat_pembayaran(): void
    {
        $this->get('/riwayat-pembayaran')->assertRedirect(route('login'));
    }

    public function test_browser_menampilkan_riwayat_pembayaran_dengan_navigasi_profil(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $lunas = $this->pesanan($user, 'INV-1');
        $bayarLunas = $this->bayar($lunas, [
            'metode' => 'bank_transfer',
            'jumlah' => 110000,
            'status' => 'lunas',
            'dibayar_pada' => '2026-12-01 09:00:00',
        ]);

        $this->travelTo(Carbon::parse('2026-12-02 10:30:00'));

        $belum = $this->pesanan($user, 'INV-2', 'menunggu_pembayaran');
        $bayarBelum = $this->bayar($belum, [
            'metode' => 'qris',
            'jumlah' => 55000,
            'status' => 'belum_dibayar',
            'dibayar_pada' => null,
        ]);

        // Pembayaran milik orang lain tidak boleh tampil.
        $lain = User::factory()->create();
        $this->bayar($this->pesanan($lain, 'INV-3'));

        $this->travelBack();

        $response = $this->actingAs($user)
            ->get('/riwayat-pembayaran')
            ->assertOk()
            ->assertViewIs('storefront.profil.riwayat-pembayaran')
            ->assertHeader('Cache-Control', 'no-store, private');

        $html = $response->getContent();
        $xpath = $this->xpath($html);

        $this->assertNotNull($xpath->query('//*[@data-halaman-pembayaran]')->item(0));

        // CMP-11: skeleton tersembunyi untuk state memuat.
        $this->assertNotNull($xpath->query('//*[@data-pembayaran-skeleton][@hidden]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-skeleton-pembayaran]')->item(0));

        // CMP-13: tab Riwayat Pembayaran aktif di navigasi profil.
        $nav = $xpath->query('//*[@data-nav-profil]')->item(0);
        $this->assertNotNull($nav);
        $this->assertSame(5, $xpath->query('.//a[@data-tab-profil]', $nav)->length);

        $tabAktif = $xpath->query('.//a[@data-tab-profil="pembayaran"]', $nav)->item(0);
        $this->assertNotNull($tabAktif);
        $this->assertSame('page', $tabAktif->getAttribute('aria-current'));
        $this->assertSame(route('riwayat-pembayaran.index'), $tabAktif->getAttribute('href'));

        foreach (['profil', 'alamat', 'pesanan', 'draft'] as $kunci) {
            $tab = $xpath->query('.//a[@data-tab-profil="'.$kunci.'"]', $nav)->item(0);
            $this->assertNotNull($tab);
            $this->assertFalse($tab->hasAttribute('aria-current'));
        }

        $this->assertStringContainsString(
            'Riwayat Pembayaran',
            $xpath->query('//h1')->item(0)->textContent
        );

        $items = $xpath->query('//*[@data-pembayaran-item]');
        $this->assertSame(2, $items->length);

        // Terbaru dulu: INV-2 (belum dibayar) lalu INV-1 (lunas).
        $pertama = $items->item(0);
        $this->assertSame((string) $bayarBelum->getKey(), $pertama->getAttribute('data-id'));
        $this->assertStringContainsString('INV-2', $pertama->textContent);
        $this->assertStringContainsString('2 Desember 2026, 10:30 WIB', $pertama->textContent);
        $this->assertStringContainsString('QRIS', $pertama->textContent);
        $this->assertStringContainsString('Rp 55.000', $pertama->textContent);
        $this->assertStringContainsString('Belum Dibayar', $pertama->textContent);

        $tautanPesanan = $xpath->query('.//a[@data-tautan-pesanan]', $pertama)->item(0);
        $this->assertNotNull($tautanPesanan);
        $this->assertSame(route('pesanan.show', 'INV-2'), $tautanPesanan->getAttribute('href'));

        $chipBelum = $xpath->query(
            './/*[@data-status-chip][@data-domain="pembayaran"][@data-status="belum_dibayar"]',
            $pertama
        )->item(0);
        $this->assertNotNull($chipBelum);
        $this->assertStringContainsString('Belum Dibayar', $chipBelum->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-unduh-bukti]', $pertama)->length);

        $kedua = $items->item(1);
        $this->assertSame((string) $bayarLunas->getKey(), $kedua->getAttribute('data-id'));
        $this->assertStringContainsString('INV-1', $kedua->textContent);
        $this->assertStringContainsString('1 Desember 2026, 09:00 WIB', $kedua->textContent);
        $this->assertStringContainsString('Transfer Bank', $kedua->textContent);
        $this->assertStringContainsString('Rp 110.000', $kedua->textContent);
        $this->assertStringContainsString('Lunas', $kedua->textContent);

        $chipLunas = $xpath->query(
            './/*[@data-status-chip][@data-domain="pembayaran"][@data-status="lunas"]',
            $kedua
        )->item(0);
        $this->assertNotNull($chipLunas);
        $this->assertStringContainsString('Lunas', $chipLunas->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-status-refund]', $kedua)->length);

        $unduh = $xpath->query('.//a[@data-unduh-bukti]', $kedua)->item(0);
        $this->assertNotNull($unduh);
        $this->assertSame(
            route('riwayat-pembayaran.bukti', $bayarLunas->getKey()),
            $unduh->getAttribute('href')
        );
        $this->assertStringContainsString('Unduh Bukti Bayar', $unduh->textContent);

        $this->assertStringNotContainsString('INV-3', $html);

        // Halaman ini tidak punya aksi Primary.
        $this->assertSame(0, $xpath->query('//*[@data-varian="primary"]')->length);
    }

    public function test_riwayat_pembayaran_menampilkan_status_refund(): void
    {
        $user = User::factory()->create();

        $pesanan = $this->pesanan($user, 'INV-1', 'dibatalkan');
        $this->bayar($pesanan, [
            'metode' => 'bank_transfer',
            'jumlah' => 110000,
            'status' => 'dikembalikan',
            'dibayar_pada' => '2026-12-01 09:00:00',
            'dikembalikan_pada' => '2026-12-20 10:00:00',
            'jumlah_dikembalikan' => 110000,
        ]);

        $response = $this->actingAs($user)
            ->get('/riwayat-pembayaran')
            ->assertOk()
            ->assertViewIs('storefront.profil.riwayat-pembayaran');

        $xpath = $this->xpath($response->getContent());
        $item = $xpath->query('//*[@data-pembayaran-item]')->item(0);
        $this->assertNotNull($item);

        $chip = $xpath->query(
            './/*[@data-status-chip][@data-domain="pembayaran"][@data-status="dikembalikan"]',
            $item
        )->item(0);
        $this->assertNotNull($chip);
        $this->assertStringContainsString('Dikembalikan', $chip->textContent);

        $refund = $xpath->query('.//*[@data-status-refund]', $item)->item(0);
        $this->assertNotNull($refund);
        $this->assertStringContainsString('Dana dikembalikan Rp 110.000', $refund->textContent);
        $this->assertStringContainsString('20 Desember 2026, 10:00 WIB', $refund->textContent);

        // Transaksi yang sudah dikembalikan tidak punya bukti bayar.
        $this->assertSame(0, $xpath->query('.//*[@data-unduh-bukti]', $item)->length);
    }

    public function test_riwayat_pembayaran_kosong_menampilkan_empty_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/riwayat-pembayaran')
            ->assertOk()
            ->assertViewIs('storefront.profil.riwayat-pembayaran');

        $xpath = $this->xpath($response->getContent());

        $kosong = $xpath->query('//*[@data-pembayaran-kosong]')->item(0);
        $this->assertNotNull($kosong);
        $this->assertStringContainsString('Belum ada riwayat pembayaran', $kosong->textContent);
        $this->assertNotNull($xpath->query('.//*[@data-empty-state-illustration]', $kosong)->item(0));
        $this->assertSame(0, $xpath->query('//*[@data-pembayaran-item]')->length);

        $tabAktif = $xpath->query('//a[@data-tab-profil="pembayaran"]')->item(0);
        $this->assertNotNull($tabAktif);
        $this->assertSame('page', $tabAktif->getAttribute('aria-current'));
    }

    public function test_respons_json_riwayat_pembayaran_tidak_berubah(): void
    {
        $user = User::factory()->create();

        $pesanan = $this->pesanan($user, 'INV-1');
        $this->bayar($pesanan, [
            'metode' => 'bank_transfer',
            'jumlah' => 110000,
            'status' => 'lunas',
            'dibayar_pada' => '2026-12-01 09:00:00',
        ]);

        $this->actingAs($user)
            ->getJson('/riwayat-pembayaran')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'nomor_pesanan',
                    'tanggal',
                    'metode',
                    'nominal',
                    'status',
                    'refund',
                    'bisa_unduh_bukti',
                ]],
            ])
            ->assertJsonPath('data.0.nomor_pesanan', 'INV-1')
            ->assertJsonPath('data.0.metode', 'bank_transfer')
            ->assertJsonPath('data.0.nominal', 110000)
            ->assertJsonPath('data.0.status', 'lunas')
            ->assertJsonPath('data.0.refund', null)
            ->assertJsonPath('data.0.bisa_unduh_bukti', true);
    }

    private function pesanan(User $user, string $nomor, string $status = 'selesai'): Order
    {
        return Order::create([
            'user_id' => $user->getKey(),
            'nomor_pesanan' => $nomor,
            'status' => $status,
            'subtotal_barang' => 100000,
            'ongkir' => 10000,
            'diskon_voucher' => 0,
            'total' => 110000,
            'nama_penerima' => 'Budi Santoso',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Airlangga No. 10',
        ]);
    }

    /** @param array<string, mixed> $ganti */
    private function bayar(Order $pesanan, array $ganti = []): Payment
    {
        return Payment::create(array_merge([
            'order_id' => $pesanan->getKey(),
            'snap_token' => 'token-snap-uji',
            'jumlah' => 110000,
            'metode' => 'bank_transfer',
            'status' => 'lunas',
            'dibayar_pada' => '2026-12-01 09:00:00',
        ], $ganti));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dokumen = new \DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dokumen);
    }
}
