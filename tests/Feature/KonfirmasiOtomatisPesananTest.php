<?php

namespace Tests\Feature;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\Auth\User;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FR-SYS-01 #5 + FR-ORDR-04 #4: pesanan "Dikirim" yang lewat 3 hari kalender
 * tanpa konfirmasi User diselesaikan scheduler, User dikabari, dan pesanan
 * menjadi eligible untuk ulasan (FR-ORDR-05).
 */
class KonfirmasiOtomatisPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->user = User::factory()->create();
    }

    /** @return array{pesanan: Order, varian: Variant} */
    private function pesananTerkirim(array $ganti = []): array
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

        $varian = $produk->variants()->create([
            'sku' => 'TOTE-OTOMATIS',
            'harga' => 20000,
            'berat' => 250,
            'moq' => 1,
            'stok_fisik' => 10,
        ]);

        $pesanan = Order::create(array_merge([
            'user_id' => $this->user->id,
            'nomor_pesanan' => 'INV-OTOMATIS-'.strtoupper((string) Str::ulid()),
            'status' => 'dikirim',
            'subtotal_barang' => 40000,
            'ongkir' => 8000,
            'total' => 48000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
            'nomor_resi' => 'JP987654321',
            'dikirim_pada' => now()->subDays(3),
        ], $ganti));

        $pesanan->orderItems()->create([
            'variant_id' => $varian->id,
            'nama_produk' => 'Tote Bag',
            'nama_varian' => 'Reguler',
            'sku' => $varian->sku,
            'quantity' => 2,
            'harga_satuan' => 20000,
        ]);

        return compact('pesanan', 'varian');
    }

    private function jalankan(): void
    {
        $this->artisan('orders:selesai-otomatis')->assertSuccessful();
    }

    public function test_pesanan_dikirim_tiga_hari_kalender_selesai_otomatis(): void
    {
        $pesanan = $this->pesananTerkirim()['pesanan'];

        $this->jalankan();

        $pesanan->refresh();
        $this->assertSame('selesai', $pesanan->status);
        $this->assertNotNull($pesanan->selesai_pada);

        $riwayat = OrderStatusHistory::where('order_id', $pesanan->id)->sole();
        $this->assertSame('dikirim', $riwayat->status_lama);
        $this->assertSame('selesai', $riwayat->status_baru);
        // Scheduler bukan User, jadi tidak ada pelaku yang dicatat.
        $this->assertNull($riwayat->diubah_oleh);
        $this->assertStringContainsString('FR-SYS-01 #5', (string) $riwayat->catatan);

        $kabar = Notification::where('user_id', $this->user->id)->sole();
        $this->assertStringContainsString('telah selesai', $kabar->pesan);
        Mail::assertSent(PembayaranMail::class, 1);
    }

    public function test_pesanan_belum_tiga_hari_kalender_belum_selesai(): void
    {
        $pesanan = $this->pesananTerkirim([
            'dikirim_pada' => now()->subDays(3)->addMinute(),
        ])['pesanan'];

        $this->jalankan();

        $this->assertSame('dikirim', $pesanan->refresh()->status);
        $this->assertNull($pesanan->selesai_pada);
        $this->assertSame(0, OrderStatusHistory::count());
        $this->assertSame(0, Notification::count());
        Mail::assertNothingSent();
    }

    public function test_command_berjalan_dua_kali_tidak_mengubah_ganda(): void
    {
        $pesanan = $this->pesananTerkirim()['pesanan'];

        $this->jalankan();
        $this->jalankan();

        $this->assertSame('selesai', $pesanan->refresh()->status);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $pesanan->id)->count());
        $this->assertSame(1, Notification::where('user_id', $this->user->id)->count());
        Mail::assertSent(PembayaranMail::class, 1);
    }

    public function test_pesanan_bisa_diulas_setelah_selesai_otomatis(): void
    {
        $pesanan = $this->pesananTerkirim()['pesanan'];
        $item = $pesanan->orderItems()->sole();

        $this->jalankan();

        $this->actingAs($this->user)
            ->postJson('/pesanan/'.$pesanan->nomor_pesanan.'/ulasan', [
                'order_item_id' => $item->id,
                'rating' => 5,
                'komentar' => 'Barang cepat sampai dan rapi.',
            ])
            ->assertCreated();
    }
}
