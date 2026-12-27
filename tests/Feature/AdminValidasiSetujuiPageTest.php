<?php

namespace Tests\Feature;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\Auth\User;
use App\Models\Design;
use App\Models\DesignRevision;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-03 (3/6): aksi Setujui lewat halaman detail validasi.
 * FR-CDSN-05 #2: tombol Setujui mengubah desain menjadi `disetujui`, pesanan
 * menjadi `menunggu_pembayaran` (24 jam), User mendapat kabar tautan bayar,
 * lalu Admin dikembalikan ke antrean dengan toast sukses.
 */
class AdminValidasiSetujuiPageTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_BUKAN_ANTREAN = 'Desain ini tidak sedang menunggu validasi';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Mail::fake();
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function produkCustom(): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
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

    /**
     * @param  array<string, mixed>  $ganti
     */
    private function desain(User $user, Template $template, array $ganti = []): Design
    {
        return Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Nichibag',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
                'rotasi' => 0,
                'z' => 1,
            ]]],
            'status' => 'menunggu_validasi',
            'versi' => 1,
        ], $ganti));
    }

    private function pesananMenungguValidasi(Design $desain): Order
    {
        $pesanan = Order::create([
            'user_id' => $desain->user_id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_validasi',
            'subtotal_barang' => 150000,
            'ongkir' => 0,
            'total' => 150000,
            'nama_penerima' => 'Siti Aminah',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        OrderItem::create([
            'order_id' => $pesanan->id,
            'design_id' => $desain->id,
            'nama_produk' => 'Tas Rotan Custom',
            'quantity' => 1,
            'harga_satuan' => 150000,
            'sla_hari' => 7,
        ]);

        return $pesanan;
    }

    public function test_setujui_lewat_halaman_mengubah_status_dan_kembali_ke_antrean_dengan_pesan_sukses(): void
    {
        $admin = $this->adminEcommerce();
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));
        $pesanan = $this->pesananMenungguValidasi($desain);
        $tautanBayar = route('pesanan.show', $pesanan->nomor_pesanan);

        $this->actingAs($admin)
            ->post('/admin/validasi-desain/'.$desain->id.'/setujui')
            ->assertRedirect(route('validasi.index'))
            ->assertSessionHas('success', 'Desain disetujui');

        $this->assertSame('disetujui', $desain->refresh()->status);

        $pesanan->refresh();
        $this->assertSame('menunggu_pembayaran', $pesanan->status);
        $this->assertNotNull($pesanan->kadaluwarsa_pada);

        $riwayat = DesignRevision::where('design_id', $desain->id)->sole();
        $this->assertSame('disetujui', $riwayat->status);
        $this->assertSame($admin->id, $riwayat->divalidasi_oleh);

        $kabar = Notification::where('user_id', $desain->user_id)->sole();
        $this->assertStringContainsString($tautanBayar, $kabar->pesan);
        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => str_contains($mail->pesan, $tautanBayar));
    }

    public function test_detail_setelah_disetujui_lewat_halaman_tidak_menampilkan_aksi_validasi_lagi(): void
    {
        $admin = $this->adminEcommerce();
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        $this->actingAs($admin)
            ->post('/admin/validasi-desain/'.$desain->id.'/setujui')
            ->assertRedirect(route('validasi.index'));

        $this->actingAs($admin)
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertSee('Desain ini tidak sedang menunggu validasi.')
            ->assertDontSee('data-form-setujui', false)
            ->assertDontSee('data-buka-dialog-revisi', false);
    }

    public function test_setujui_lewat_halaman_desain_bukan_antrean_kembali_ke_detail_dengan_pesan_galat(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()), [
            'status' => 'perlu_revisi',
        ]);

        $this->actingAs($this->adminEcommerce())
            ->post('/admin/validasi-desain/'.$desain->id.'/setujui')
            ->assertRedirect(route('validasi.show', $desain->id))
            ->assertSessionHas('error', self::PESAN_BUKAN_ANTREAN);

        $this->assertSame('perlu_revisi', $desain->refresh()->status);
        $this->assertSame(0, DesignRevision::count());
    }

    public function test_setujui_lewat_halaman_desain_tidak_ditemukan_dijawab_404(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->post('/admin/validasi-desain/999999/setujui')
            ->assertNotFound();
    }

    public function test_setujui_lewat_halaman_hanya_admin_ecommerce(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->post('/admin/validasi-desain/'.$desain->id.'/setujui')
                ->assertForbidden();
        }

        $this->assertSame('menunggu_validasi', $desain->refresh()->status);
    }

    public function test_guest_tidak_bisa_mengirim_aksi_setujui(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        $this->post('/admin/validasi-desain/'.$desain->id.'/setujui')
            ->assertRedirect(route('login'));

        $this->assertSame('menunggu_validasi', $desain->refresh()->status);
    }

    public function test_setujui_json_tetap_memakai_kontrak_json_lama(): void
    {
        $admin = $this->adminEcommerce();
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/'.$desain->id.'/setujui')
            ->assertOk()
            ->assertJsonPath('message', 'Desain disetujui')
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.catatan_revisi', null);

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/'.$desain->id.'/setujui')
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_BUKAN_ANTREAN);

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/999999/setujui')
            ->assertNotFound()
            ->assertJsonPath('message', 'Desain tidak ditemukan');
    }
}
