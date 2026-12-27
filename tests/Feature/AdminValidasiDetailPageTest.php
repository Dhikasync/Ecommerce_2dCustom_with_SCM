<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-ADM-E-03 (2/6): halaman detail validasi desain custom.
 * FR-CDSN-05 #2/#3/#5: Admin Ecommerce melihat render final dengan zoom,
 * info produk/varian/jumlah/User/waktu submit/putaran revisi, panel keputusan
 * Setujui / Minta Revisi, dan riwayat validasi. Endpoint JSON lama tetap utuh.
 */
class AdminValidasiDetailPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function adminEcommerce(string $nama = 'Admin Validator'): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce', 'name' => $nama]);
    }

    private function user(string $nama = 'Siti Aminah'): User
    {
        return User::factory()->create(['role' => 'user', 'name' => $nama]);
    }

    private function produkCustom(string $nama = 'Tas Rotan Custom'): Product
    {
        return Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $nama,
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
            'sku' => 'TAS-C-001',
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
     * @param  array<string, mixed>  $ganti
     */
    private function desain(
        User $user,
        Template $template,
        ?Variant $varian = null,
        array $ganti = [],
    ): Design {
        return Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'variant_id' => $varian?->id,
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
            'preview_gambar' => 'desain/preview/1.png',
            'status' => 'menunggu_validasi',
            'versi' => 2,
            'diajukan_pada' => Carbon::parse('2026-12-08 14:30'),
        ], $ganti));
    }

    private function pesananDenganItem(Design $desain, Variant $varian, int $jumlah = 3): Order
    {
        $pesanan = Order::create([
            'user_id' => $desain->user_id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_validasi',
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
            'sku' => 'TAS-C-001',
            'quantity' => $jumlah,
            'harga_satuan' => 175000,
            'sla_hari' => 7,
        ]);

        return $pesanan;
    }

    private function revisi(
        Design $desain,
        User $admin,
        array $ganti = [],
    ): DesignRevision {
        $revisi = DesignRevision::create(array_merge([
            'design_id' => $desain->id,
            'versi' => 1,
            'data_desain' => $desain->data_desain,
            'preview_gambar' => 'desain/preview/lama.png',
            'status' => 'perlu_revisi',
            'catatan_revisi' => 'Logo terlalu kecil',
            'divalidasi_oleh' => $admin->id,
        ], $ganti));

        $revisi->created_at = Carbon::parse('2026-12-07 10:00');
        $revisi->save();

        return $revisi;
    }

    public function test_halaman_detail_validasi_merender_layout_admin_sidebar_aktif_dan_tautan_kembali(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertViewIs('admin.validasi.show')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-halaman-detail-validasi', false)
            ->assertSee('Detail Validasi Desain')
            ->assertSee('Kembali ke Antrean Validasi')
            ->assertSee('href="'.route('validasi.index').'"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_detail_menampilkan_viewer_desain_dengan_kontrol_zoom_dan_skeleton(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-validasi-viewer', false)
            ->assertSee('aria-label="Viewer desain custom"', false)
            ->assertSee('data-validasi-viewer-skeleton', false)
            ->assertSee('data-skeleton-viewer', false)
            ->assertSee('data-validasi-kanvas', false)
            ->assertSee('data-validasi-data', false)
            ->assertSee('Nichibag')
            ->assertSee('data-validasi-preview', false)
            ->assertSee(Storage::disk('public')->url('desain/preview/1.png'))
            ->assertSee('data-zoom-in', false)
            ->assertSee('data-zoom-out', false)
            ->assertSee('data-lucide="zoom-in"', false)
            ->assertSee('data-lucide="zoom-out"', false)
            ->assertSee('aria-label="Perbesar desain"', false)
            ->assertSee('aria-label="Perkecil desain"', false)
            ->assertSee('100%');
    }

    public function test_detail_menampilkan_info_produk_varian_jumlah_user_waktu_submit_dan_putaran_revisi(): void
    {
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($this->user('Siti Aminah'), $template, $varian);
        $this->pesananDenganItem($desain, $varian, 3);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('Tas Rotan Custom')
            ->assertSee('30x40 / Hitam / 2 mm')
            ->assertSee('TAS-C-001')
            ->assertSee('3 pcs')
            ->assertSee('Siti Aminah')
            ->assertSee('08/12/2026 14:30 WIB')
            ->assertSee('Putaran ke-2')
            ->assertSee('data-status-chip', false)
            ->assertSee('data-domain="desain"', false)
            ->assertSee('data-status="menunggu_validasi"', false)
            ->assertSee('Menunggu Validasi');
    }

    public function test_detail_menampilkan_panel_keputusan_setujui_dan_minta_revisi_dengan_catatan_wajib(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-panel-keputusan', false)
            ->assertSee('data-form-setujui', false)
            ->assertSee('action="'.route('validasi.setujui', $desain->id).'"', false)
            ->assertSee('action="'.route('validasi.revisi', $desain->id).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('data-buka-dialog-revisi', false)
            ->assertSee('data-dialog-revisi', false)
            ->assertSee('aria-labelledby="judul-dialog-revisi"', false)
            ->assertSee('data-lucide="circle-check"', false)
            ->assertSee('data-lucide="message-circle"', false)
            ->assertSee('Setujui')
            ->assertSee('Minta Revisi')
            ->assertSee('Catatan Revisi')
            ->assertSee('name="catatan_revisi"', false)
            ->assertSee('required', false)
            ->assertSee('aria-required="true"', false);
    }

    public function test_detail_menampilkan_riwayat_validasi_lengkap(): void
    {
        $template = $this->template($this->produkCustom());
        $admin = $this->adminEcommerce('Admin Validator');
        $desain = $this->desain($this->user(), $template);
        $this->revisi($desain, $admin);

        $this->actingAs($admin)
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-riwayat-validasi', false)
            ->assertSeeInOrder(['Tanggal', 'Versi', 'Status', 'Catatan Revisi'])
            ->assertSee('07/12/2026 10:00 WIB')
            ->assertSee('Versi 1')
            ->assertSee('Perlu Revisi')
            ->assertSee('Logo terlalu kecil')
            ->assertSee('Admin Validator');
    }

    public function test_detail_tanpa_riwayat_menampilkan_state_kosong_riwayat(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-riwayat-validasi', false)
            ->assertSee('Belum ada riwayat validasi');
    }

    public function test_panel_keputusan_tidak_menampilkan_aksi_validasi_bila_desain_tidak_menunggu_validasi(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template, ganti: [
            'status' => 'disetujui',
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertSee('data-panel-keputusan', false)
            ->assertSee('Disetujui')
            ->assertSee('Desain ini tidak sedang menunggu validasi.')
            ->assertDontSee('data-form-setujui', false)
            ->assertDontSee('data-buka-dialog-revisi', false)
            ->assertDontSee('data-dialog-revisi', false);
    }

    public function test_halaman_detail_validasi_tidak_ditemukan_dijawab_404_untuk_browser(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain/999999')
            ->assertNotFound();
    }

    public function test_halaman_detail_validasi_hanya_bisa_dibuka_admin_ecommerce(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);

        foreach (['user', 'admin_scm'] as $role) {
            $akun = User::factory()->create(['role' => $role]);

            $this->actingAs($akun)
                ->get('/admin/validasi-desain/'.$desain->id)
                ->assertForbidden();
        }
    }

    public function test_guest_tidak_bisa_membuka_halaman_detail_validasi(): void
    {
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($this->user(), $template);

        $this->get('/admin/validasi-desain/'.$desain->id)
            ->assertRedirect(route('login'));
    }

    public function test_detail_validasi_json_tetap_dikembalikan_saat_diminta_json(): void
    {
        $template = $this->template($this->produkCustom());
        $admin = $this->adminEcommerce();
        $desain = $this->desain($this->user(), $template);
        $this->revisi($desain, $admin);

        $this->actingAs($admin)
            ->getJson('/admin/validasi-desain/'.$desain->id)
            ->assertOk()
            ->assertJsonPath('data.id', $desain->id)
            ->assertJsonPath('data.status', 'menunggu_validasi')
            ->assertJsonPath('data.versi', 2)
            ->assertJsonPath('data.data_desain.elemen.0.isi', 'Nichibag')
            ->assertJsonPath('data.riwayat.0.versi', 1)
            ->assertJsonPath('data.riwayat.0.status', 'perlu_revisi')
            ->assertJsonPath('data.riwayat.0.catatan_revisi', 'Logo terlalu kecil')
            ->assertJsonPath('data.riwayat.0.divalidasi_oleh.name', $admin->name);
    }
}
