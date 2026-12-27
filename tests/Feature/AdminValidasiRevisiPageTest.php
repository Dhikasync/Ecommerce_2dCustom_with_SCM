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
 * S-ADM-E-03 (4/6): aksi Minta Revisi lewat halaman detail validasi.
 * FR-CDSN-05 #3/#7: catatan revisi wajib, desain menjadi `perlu_revisi`,
 * pesanan menjadi `menunggu_revisi_desain`, batas 3 hari kalender, User
 * dikabari catatan + tautan editor. Kontrak JSON lama tetap utuh.
 */
class AdminValidasiRevisiPageTest extends TestCase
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

    public function test_minta_revisi_lewat_halaman_menyimpan_catatan_dan_kembali_ke_antrean_dengan_pesan_sukses(): void
    {
        $admin = $this->adminEcommerce();
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);
        $pesanan = $this->pesananMenungguValidasi($desain);
        $catatan = 'Perbesar logo dan geser ke tengah';
        $tautanEditor = route('desain.editor', $template->product_id);

        $this->actingAs($admin)
            ->post('/admin/validasi-desain/'.$desain->id.'/revisi', [
                'catatan_revisi' => '  '.$catatan.'  ',
            ])
            ->assertRedirect(route('validasi.index'))
            ->assertSessionHas('success', 'Permintaan revisi dikirim');

        $desain->refresh();
        $this->assertSame('perlu_revisi', $desain->status);
        $this->assertSame($catatan, $desain->catatan_revisi);
        $this->assertSame(now()->addDays(3)->toDateString(), $desain->batas_revisi_pada->toDateString());

        $this->assertSame('menunggu_revisi_desain', $pesanan->refresh()->status);

        $riwayat = DesignRevision::where('design_id', $desain->id)->sole();
        $this->assertSame('perlu_revisi', $riwayat->status);
        $this->assertSame($catatan, $riwayat->catatan_revisi);
        $this->assertSame($admin->id, $riwayat->divalidasi_oleh);

        $kabar = Notification::where('user_id', $desain->user_id)->sole();
        $this->assertStringContainsString($catatan, $kabar->pesan);
        $this->assertStringContainsString($tautanEditor, $kabar->pesan);
        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => str_contains($mail->pesan, $catatan)
            && str_contains($mail->pesan, $tautanEditor));
    }

    public function test_minta_revisi_lewat_halaman_catatan_kosong_kembali_ke_detail_dengan_galat_dan_dialog_terbuka(): void
    {
        $admin = $this->adminEcommerce();
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        $this->actingAs($admin)
            ->post('/admin/validasi-desain/'.$desain->id.'/revisi', [
                'catatan_revisi' => '   ',
            ])
            ->assertRedirect(route('validasi.show', $desain->id))
            ->assertSessionHasErrors(['catatan_revisi' => 'Catatan revisi wajib diisi']);

        $this->assertSame('menunggu_validasi', $desain->refresh()->status);
        $this->assertNull($desain->catatan_revisi);
        $this->assertNull($desain->batas_revisi_pada);
        $this->assertSame(0, DesignRevision::count());
        $this->assertSame(0, Notification::count());

        $this->actingAs($admin)
            ->withCookie(config('session.cookie'), session()->getId())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-buka-otomatis', false)
            ->assertSee('Catatan revisi wajib diisi')
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_minta_revisi_lewat_halaman_catatan_terlalu_panjang_ditolak(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        $this->actingAs($this->adminEcommerce())
            ->post('/admin/validasi-desain/'.$desain->id.'/revisi', [
                'catatan_revisi' => str_repeat('a', 2001),
            ])
            ->assertRedirect(route('validasi.show', $desain->id))
            ->assertSessionHasErrors(['catatan_revisi' => 'Catatan revisi terlalu panjang']);

        $this->assertSame('menunggu_validasi', $desain->refresh()->status);
        $this->assertSame(0, DesignRevision::count());
    }

    public function test_minta_revisi_lewat_halaman_desain_bukan_antrean_kembali_ke_detail_dengan_pesan_galat(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()), [
            'status' => 'disetujui',
        ]);

        $this->actingAs($this->adminEcommerce())
            ->post('/admin/validasi-desain/'.$desain->id.'/revisi', [
                'catatan_revisi' => 'Ulangi desain',
            ])
            ->assertRedirect(route('validasi.show', $desain->id))
            ->assertSessionHas('error', self::PESAN_BUKAN_ANTREAN);

        $this->assertSame('disetujui', $desain->refresh()->status);
        $this->assertSame(0, DesignRevision::count());
    }

    public function test_minta_revisi_lewat_halaman_desain_tidak_ditemukan_dijawab_404(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->post('/admin/validasi-desain/999999/revisi', [
                'catatan_revisi' => 'Perbesar logo',
            ])
            ->assertNotFound();
    }

    public function test_minta_revisi_lewat_halaman_hanya_admin_ecommerce(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->post('/admin/validasi-desain/'.$desain->id.'/revisi', [
                    'catatan_revisi' => 'Perbesar logo',
                ])
                ->assertForbidden();
        }

        $this->assertSame('menunggu_validasi', $desain->refresh()->status);
    }

    public function test_guest_tidak_bisa_mengirim_aksi_minta_revisi(): void
    {
        $desain = $this->desain($this->user(), $this->template($this->produkCustom()));

        $this->post('/admin/validasi-desain/'.$desain->id.'/revisi', [
            'catatan_revisi' => 'Perbesar logo',
        ])->assertRedirect(route('login'));

        $this->assertSame('menunggu_validasi', $desain->refresh()->status);
    }

    public function test_minta_revisi_json_tetap_memakai_kontrak_json_lama(): void
    {
        $admin = $this->adminEcommerce();
        $template = $this->template($this->produkCustom());
        $kosong = $this->desain($this->user(), $template);
        $valid = $this->desain($this->user(), $template);

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/'.$kosong->id.'/revisi', ['catatan_revisi' => '   '])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Catatan revisi wajib diisi')
            ->assertJsonPath('errors.catatan_revisi.0', 'Catatan revisi wajib diisi');

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/'.$valid->id.'/revisi', ['catatan_revisi' => 'Perbesar logo'])
            ->assertOk()
            ->assertJsonPath('message', 'Permintaan revisi dikirim')
            ->assertJsonPath('data.status', 'perlu_revisi')
            ->assertJsonPath('data.catatan_revisi', 'Perbesar logo');

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/'.$valid->id.'/revisi', ['catatan_revisi' => 'Ulangi lagi'])
            ->assertStatus(422)
            ->assertJsonPath('message', self::PESAN_BUKAN_ANTREAN);

        $this->actingAs($admin)
            ->postJson('/admin/validasi-desain/999999/revisi', ['catatan_revisi' => 'Perbesar logo'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Desain tidak ditemukan');
    }
}
