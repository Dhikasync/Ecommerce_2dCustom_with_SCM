<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * S-ADM-E-03 (1/6): antrean validasi desain custom.
 * FR-CDSN-05 #1/#10: Admin Ecommerce melihat desain "Menunggu Validasi"
 * diurutkan dari waktu tunggu terlama, dengan penanda Terlambat Divalidasi.
 * Endpoint JSON lama tetap membalas JSON lewat content negotiation.
 */
class AdminValidasiPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function adminEcommerce(): User
    {
        return User::factory()->create(['role' => 'admin_ecommerce']);
    }

    private function user(string $nama = 'Siti Aminah'): User
    {
        return User::factory()->create(['role' => 'user', 'name' => $nama]);
    }

    private function template(string $namaProduk = 'Tas Rotan Custom'): Template
    {
        $produk = Product::create([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => $namaProduk,
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
        ]);

        return Template::create([
            'product_id' => $produk->id,
            'nama' => 'Template '.$namaProduk,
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
                'tipe' => 'teks', 'isi' => 'Nichibag',
                'x' => 60, 'y' => 50, 'lebar' => 120, 'tinggi' => 30,
                'rotasi' => 0, 'z' => 1,
            ]]],
            'status' => 'menunggu_validasi',
            'versi' => 1,
            'diajukan_pada' => now(),
        ], $ganti));
    }

    public function test_halaman_antrean_validasi_merender_layout_admin_dan_sidebar_aktif(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain')
            ->assertOk()
            ->assertViewIs('admin.validasi.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('Admin Ecommerce')
            ->assertSee('Validasi Desain Custom')
            ->assertSee('Antrean desain custom yang menunggu pemeriksaan sebelum pembayaran.')
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('validasi.index').'"', false);
    }

    public function test_antrean_menampilkan_kolom_wajib_dan_desain_terlama_di_atas(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $template = $this->template();
        $siti = $this->user('Siti Aminah');
        $budi = $this->user('Budi Santoso');

        $lama = $this->desain($siti, $template, [
            'diajukan_pada' => Carbon::parse('2026-12-07 09:00'),
            'preview_gambar' => 'desain/preview/lama.png',
        ]);
        $baru = $this->desain($budi, $template, [
            'diajukan_pada' => Carbon::parse('2026-12-08 09:00'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain')
            ->assertOk()
            ->assertSeeInOrder([
                'Preview',
                'Produk',
                'User',
                'Waktu Submit',
                'Hari Menunggu',
                'Status',
                'Aksi',
            ])
            ->assertSeeInOrder(['Siti Aminah', 'Budi Santoso'])
            ->assertSee('data-baris-validasi="'.$lama->id.'"', false)
            ->assertSee('data-baris-validasi="'.$baru->id.'"', false)
            ->assertSee('Tas Rotan Custom')
            ->assertSee('Siti Aminah')
            ->assertSee('Budi Santoso')
            ->assertSee('07/12/2026 09:00')
            ->assertSee('2 hari')
            ->assertSee('1 hari')
            ->assertSee('Menunggu Validasi')
            ->assertSee('src="'.Storage::disk('public')->url('desain/preview/lama.png').'"', false)
            ->assertSee('aria-label="Lihat detail desain Siti Aminah"', false)
            ->assertSee('href="'.route('validasi.show', $lama->id).'"', false);
    }

    public function test_antrean_hanya_menampilkan_desain_menunggu_validasi(): void
    {
        $template = $this->template();

        $this->desain($this->user(), $template, ['status' => 'menunggu_validasi']);
        $this->desain($this->user('Bukan Antrean'), $template, ['status' => 'draft']);
        $this->desain($this->user('Sudah Disetujui'), $template, ['status' => 'disetujui']);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Bukan Antrean')
            ->assertDontSee('Sudah Disetujui');
    }

    public function test_antrean_menandai_terlambat_divalidasi_dengan_ikon_dan_label(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $template = $this->template();

        $terlambat = $this->desain($this->user('Terlambat'), $template, [
            'diajukan_pada' => Carbon::parse('2026-12-04 09:00'),
        ]);
        $tepatWaktu = $this->desain($this->user('Tepat Waktu'), $template, [
            'diajukan_pada' => Carbon::parse('2026-12-08 09:00'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain')
            ->assertOk()
            ->assertSee('data-terlambat="true"', false)
            ->assertSee('Terlambat Divalidasi')
            ->assertSee('triangle-alert', false)
            ->assertSeeInOrder(['Terlambat', 'Terlambat Divalidasi'])
            ->assertDontSee('data-terlambat="true" data-baris-validasi="'.$tepatWaktu->id.'"', false)
            ->assertSee('data-baris-validasi="'.$terlambat->id.'"', false);
    }

    public function test_antrean_kosong_menampilkan_empty_state(): void
    {
        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain')
            ->assertOk()
            ->assertSee('Tidak ada desain menunggu validasi');
    }

    public function test_antrean_menyertakan_skeleton_tabel_dan_region_aksesibel(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00'));

        $template = $this->template();
        $this->desain($this->user(), $template, [
            'diajukan_pada' => Carbon::parse('2026-12-07 09:00'),
        ]);

        $this->actingAs($this->adminEcommerce())
            ->get('/admin/validasi-desain')
            ->assertOk()
            ->assertSee('data-validasi-skeleton', false)
            ->assertSee('data-skeleton-tabel', false)
            ->assertSee('data-skeleton-baris-tabel', false)
            ->assertSee('role="region"', false)
            ->assertSee('aria-label="Tabel antrean validasi desain"', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('scope="col"', false);
    }

    public function test_daftar_validasi_json_tetap_dikembalikan_saat_diminta_json(): void
    {
        $template = $this->template();
        $desain = $this->desain($this->user(), $template);

        $this->actingAs($this->adminEcommerce())
            ->getJson('/admin/validasi-desain')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $desain->id)
            ->assertJsonPath('data.0.status', 'menunggu_validasi');
    }
}
