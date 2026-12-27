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
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-03 (5/6): tombol "Buka & Edit di Editor" dan penyimpanan perubahan
 * Admin lewat editor 2D yang sama (S-CDSN-01).
 *
 * S-ADM-E-03: tombol hanya tampil sebelum pesanan Sedang Dicetak; setiap edit
 * membuat versi desain baru, mencatat versi lama di riwayat, dan memberi
 * notifikasi ke User. FR-ORDR-03 #4: perubahan Admin tersimpan ke pesanan.
 */
class AdminValidasiEditDesainPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Mail::fake();
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => 'Admin Editor']);
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'name' => 'Siti Aminah']);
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

    private function varian(Product $produk): Variant
    {
        return $produk->variants()->create([
            'sku' => 'TAS-EDIT-'.strtoupper(substr((string) Str::ulid(), -8)),
            'ukuran' => '30x40',
            'warna' => 'Hitam',
            'ketebalan' => '2 mm',
            'harga' => 175000,
            'berat' => 500,
            'moq' => 1,
            'stok_fisik' => 10,
            'stok_direservasi' => 3,
        ]);
    }

    /**
     * @param  array<string, mixed>  $gantiDesain
     * @return array{admin: User, user: User, produk: Product, template: Template, varian: Variant, desain: Design, pesanan: Order}
     */
    private function siap(
        string $statusPesanan = 'menunggu_validasi',
        string $statusDesain = 'menunggu_validasi',
        array $gantiDesain = [],
    ): array {
        $admin = $this->adminEcommerce();
        $user = $this->user();
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);

        $desain = Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian->id,
            'data_desain' => ['elemen' => [[
                'tipe' => 'teks',
                'isi' => 'Teks Awal',
                'x' => 60,
                'y' => 50,
                'lebar' => 120,
                'tinggi' => 30,
                'rotasi' => 0,
                'z' => 1,
            ]]],
            'status' => $statusDesain,
            'versi' => 2,
            'diajukan_pada' => Carbon::parse('2026-12-08 14:30'),
        ], $gantiDesain));

        $pesanan = Order::create([
            'user_id' => $user->id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => $statusPesanan,
            'subtotal_barang' => 525000,
            'ongkir' => 0,
            'total' => 525000,
            'nama_penerima' => 'Siti Aminah',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        OrderItem::create([
            'order_id' => $pesanan->id,
            'variant_id' => $varian->id,
            'design_id' => $desain->id,
            'nama_produk' => 'Tas Rotan Custom',
            'nama_varian' => '30x40 / Hitam / 2 mm',
            'sku' => $varian->sku,
            'quantity' => 3,
            'harga_satuan' => 175000,
            'sla_hari' => 7,
        ]);

        return compact('admin', 'user', 'produk', 'template', 'varian', 'desain', 'pesanan');
    }

    public function test_detail_menampilkan_tombol_buka_edit_di_editor_sebelum_sedang_dicetak(): void
    {
        ['admin' => $admin, 'desain' => $desain] = $this->siap();

        $this->actingAs($admin)
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-buka-editor-admin', false)
            ->assertSee('Buka & Edit di Editor')
            ->assertSee('data-lucide="pencil"', false)
            ->assertSee('href="'.route('validasi.editor', $desain->id).'"', false);
    }

    public function test_detail_tidak_menampilkan_tombol_edit_setelah_sedang_dicetak(): void
    {
        foreach (['sedang_dicetak', 'siap_kirim', 'dikirim', 'selesai'] as $status) {
            ['admin' => $admin, 'desain' => $desain] = $this->siap($status);

            $this->actingAs($admin)
                ->get('/admin/validasi-desain/'.$desain->id)
                ->assertOk()
                ->assertDontSee('data-buka-editor-admin', false)
                ->assertDontSee('Buka & Edit di Editor');
        }
    }

    public function test_editor_admin_memuat_desain_pesanan_dan_mengarahkan_simpan_ke_endpoint_admin(): void
    {
        ['admin' => $admin, 'desain' => $desain, 'pesanan' => $pesanan, 'template' => $template] = $this->siap();

        $this->actingAs($admin)
            ->get(route('validasi.editor', $desain->id))
            ->assertOk()
            ->assertViewIs('storefront.desain.editor')
            ->assertSee('data-editor-desain', false)
            ->assertSee('data-mode="admin"', false)
            ->assertSee('data-draft-id="'.$desain->id.'"', false)
            ->assertSee('data-url-ubah="'.route('admin.pesanan.desain.update', $pesanan->nomor_pesanan).'"', false)
            ->assertSee('data-url-simpan="'.route('admin.pesanan.desain.update', $pesanan->nomor_pesanan).'"', false)
            ->assertSee('Teks Awal')
            ->assertSee('Kembali ke Detail Validasi')
            ->assertSee('href="'.route('validasi.show', $desain->id).'"', false)
            ->assertSee('Simpan Perubahan')
            ->assertDontSee('Preview Desain')
            ->assertSee($template->file, false);
    }

    public function test_editor_admin_ditolak_saat_pesanan_sudah_dicetak_atau_setelahnya(): void
    {
        ['admin' => $admin, 'desain' => $desain] = $this->siap('sedang_dicetak');

        $this->actingAs($admin)
            ->get(route('validasi.editor', $desain->id))
            ->assertRedirect(route('validasi.show', $desain->id))
            ->assertSessionHas('error', 'Desain tidak dapat diubah karena pesanan sedang dalam proses cetak');

        ['admin' => $admin, 'desain' => $desain] = $this->siap('siap_kirim');

        $this->actingAs($admin)
            ->get(route('validasi.editor', $desain->id))
            ->assertRedirect(route('validasi.show', $desain->id))
            ->assertSessionHas('error', 'Desain ini tidak dapat diubah lagi');
    }

    public function test_editor_admin_tidak_ditemukan_dijawab_404(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/999999/editor')
            ->assertNotFound();
    }

    public function test_editor_admin_hanya_bisa_dibuka_admin_ecommerce(): void
    {
        ['desain' => $desain] = $this->siap();

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get(route('validasi.editor', $desain->id))
                ->assertForbidden();
        }

        auth()->logout();

        $this->get(route('validasi.editor', $desain->id))
            ->assertRedirect(route('login'));
    }

    public function test_simpan_edit_admin_membuat_versi_baru_riwayat_dan_notifikasi_user(): void
    {
        ['admin' => $admin, 'user' => $user, 'desain' => $desain, 'pesanan' => $pesanan] = $this->siap();

        $this->actingAs($admin)
            ->putJson('/admin/pesanan/'.$pesanan->nomor_pesanan.'/desain', [
                'data_desain' => ['elemen' => [[
                    'tipe' => 'teks',
                    'isi' => 'Teks Disunting Admin',
                    'x' => 60,
                    'y' => 50,
                    'lebar' => 120,
                    'tinggi' => 30,
                    'rotasi' => 0,
                    'z' => 1,
                ]]],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Desain diperbarui Admin')
            ->assertJsonPath('data.versi', 3);

        $desain->refresh();
        $this->assertSame('Teks Disunting Admin', $desain->data_desain['elemen'][0]['isi']);
        $this->assertSame(3, $desain->versi);

        $riwayat = DesignRevision::where('design_id', $desain->id)->sole();
        $this->assertSame(2, $riwayat->versi);
        $this->assertSame('Teks Awal', $riwayat->data_desain['elemen'][0]['isi']);
        $this->assertSame($admin->id, $riwayat->divalidasi_oleh);

        $kabar = Notification::where('user_id', $user->id)->where('tipe', 'desain')->sole();
        $this->assertSame('Desain pesanan diperbarui Admin', $kabar->judul);
        $this->assertStringContainsString($pesanan->nomor_pesanan, $kabar->pesan);
        $this->assertStringContainsString('versi 3', $kabar->pesan);

        Mail::assertSent(PembayaranMail::class, fn (PembayaranMail $mail) => $mail->hasTo($user->email)
            && str_contains($mail->pesan, $pesanan->nomor_pesanan));
    }

    public function test_simpan_edit_admin_ditolak_setelah_sedang_dicetak_tanpa_notifikasi(): void
    {
        foreach (['sedang_dicetak', 'siap_kirim'] as $status) {
            ['admin' => $admin, 'desain' => $desain, 'pesanan' => $pesanan] = $this->siap($status);

            $this->actingAs($admin)
                ->putJson('/admin/pesanan/'.$pesanan->nomor_pesanan.'/desain', [
                    'data_desain' => ['elemen' => []],
                ])
                ->assertStatus(422);

            $this->assertSame('Teks Awal', $desain->refresh()->data_desain['elemen'][0]['isi']);
            $this->assertSame(2, $desain->versi);
            $this->assertSame(0, DesignRevision::where('design_id', $desain->id)->count());
            $this->assertSame(0, Notification::where('user_id', $desain->user_id)->count());
        }

        Mail::assertNothingSent();
    }
}
