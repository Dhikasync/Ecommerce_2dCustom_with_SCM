<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Notification as Notifikasi;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * S-LINTAS-01/02/03: halaman Notifikasi lintas peran.
 * SCREEN-SPECIFICATION.md bagian 22: daftar notifikasi dengan ikon per jenis
 * (circle-check sukses, triangle-alert peringatan, info info), waktu WIB, dan
 * tautan ke layar detail yang tepat. Kontrak JSON lama tetap utuh lewat
 * content negotiation.
 */
class NotifikasiPageTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $role = 'user', string $nama = 'Siti Aminah'): User
    {
        return User::factory()->create(['role' => $role, 'name' => $nama]);
    }

    private function pesanan(User $user, string $nomor = 'INV-01JABCDEF0123456789ABCDEFG'): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'nomor_pesanan' => $nomor,
            'status' => 'diproses',
            'subtotal_barang' => 100000,
            'ongkir' => 15000,
            'diskon_voucher' => 0,
            'total' => 115000,
            'nama_penerima' => $user->name,
            'no_hp' => '08123456789',
            'alamat_pengiriman' => 'Jl. Gadel Sari Madya II No. 45',
        ]);
    }

    private function catat(
        User $user,
        string $judul,
        string $pesan,
        ?string $tipe,
        bool $dibaca = false,
        string $waktu = '2026-12-06 10:00:00',
    ): Notifikasi {
        $this->travelTo(Carbon::parse($waktu));

        return Notifikasi::create([
            'user_id' => $user->id,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'is_dibaca' => $dibaca,
        ]);
    }

    public function test_user_melihat_halaman_notifikasi_bukan_json_mentah(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->get('/notifikasi')
            ->assertOk()
            ->assertViewIs('notifikasi.index')
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertSee('data-storefront-header', false)
            ->assertSee('data-halaman-notifikasi', false)
            ->assertSee('Notifikasi')
            ->assertSee('Belum ada notifikasi');
    }

    public function test_kontrak_json_tetap_json_untuk_permintaan_json(): void
    {
        $user = $this->pengguna();
        $this->catat($user, 'Pesanan diperbarui', 'Isi pesan', 'pesanan');

        $this->actingAs($user)
            ->getJson('/notifikasi')
            ->assertOk()
            ->assertJsonPath('data.0.judul', 'Pesanan diperbarui')
            ->assertJsonPath('data.0.tipe', 'pesanan')
            ->assertJsonPath('jumlah_belum_dibaca', 1);
    }

    public function test_daftar_menampilkan_ikon_jenis_waktu_wib_urutan_dan_tautan_detail(): void
    {
        $user = $this->pengguna();
        $lain = $this->pengguna('user', 'Budi Santoso');
        $nomor = 'INV-01JABCDEF0123456789ABCDEFG';
        $this->pesanan($user, $nomor);

        $this->catat($user, 'Pesanan sedang dicetak', 'Pesanan '.$nomor.' memasuki tahap Sedang Dicetak.', 'pesanan', false, '2026-12-05 08:15:00');
        $this->catat($user, 'Pembayaran diterima', 'Pembayaran pesanan '.$nomor.' sudah kami terima.', 'pembayaran', false, '2026-12-06 09:30:00');
        $this->catat(
            $user,
            'Desain perlu revisi',
            'Desain Anda perlu revisi: perbaiki warna. Buka editor untuk memperbaikinya: '.route('desain.editor', 7),
            'desain',
            false,
            '2026-12-06 10:00:00',
        );
        $this->catat($user, 'Pesanan selesai', 'Pesanan '.$nomor.' telah selesai.', 'pesanan', true, '2026-12-04 07:00:00');
        $this->catat($lain, 'Milik orang lain', 'Tidak boleh terlihat', 'pesanan', false, '2026-12-06 11:00:00');

        $res = $this->actingAs($user)->get('/notifikasi')->assertOk();

        $res->assertDontSee('Milik orang lain')
            ->assertDontSee('Tidak boleh terlihat')
            ->assertSeeInOrder(['Desain perlu revisi', 'Pembayaran diterima', 'Pesanan sedang dicetak', 'Pesanan selesai']);

        $res->assertSee('data-ikon-notifikasi="info"', false)
            ->assertSee('data-ikon-notifikasi="circle-check"', false)
            ->assertSee('data-ikon-notifikasi="triangle-alert"', false)
            ->assertSee('data-jenis-notifikasi="sukses"', false)
            ->assertSee('data-jenis-notifikasi="peringatan"', false)
            ->assertSee('data-jenis-notifikasi="info"', false)
            ->assertSee('data-lucide="circle-check"', false)
            ->assertSee('data-lucide="triangle-alert"', false)
            ->assertSee('data-lucide="info"', false)
            ->assertSee('06/12/2026 10:00 WIB')
            ->assertSee('05/12/2026 08:15 WIB')
            ->assertSee('Belum dibaca')
            ->assertSee('Sudah dibaca')
            ->assertSee('data-tautan-notifikasi="'.e(route('desain.editor', 7)).'"', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('pesanan.show', $nomor)).'"', false);
    }

    public function test_tautan_pesanan_tidak_mengarah_ke_pesanan_milik_orang_lain(): void
    {
        $saya = $this->pengguna();
        $lain = $this->pengguna('user', 'Budi Santoso');
        $nomorLain = 'INV-01JZZZZZZ0123456789ABCDEFG';
        $this->pesanan($lain, $nomorLain);

        $this->catat(
            $saya,
            'Pesanan diperbarui',
            'Pesanan '.$nomorLain.' berubah status.',
            'pesanan',
        );

        $this->actingAs($saya)
            ->get('/notifikasi')
            ->assertOk()
            ->assertDontSee('data-tautan-notifikasi="'.e(route('pesanan.show', $nomorLain)).'"', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('pesanan.index')).'"', false);
    }

    public function test_filter_belum_dibaca_hanya_menampilkan_notifikasi_belum_dibaca(): void
    {
        $user = $this->pengguna();
        $this->catat($user, 'Sudah dibaca', 'Isi sudah dibaca', 'pesanan', true, '2026-12-05 08:00:00');
        $this->catat($user, 'Belum dibaca', 'Isi belum dibaca', 'pesanan', false, '2026-12-06 08:00:00');

        $this->actingAs($user)
            ->get('/notifikasi?belum_dibaca=1')
            ->assertOk()
            ->assertSee('Isi belum dibaca')
            ->assertDontSee('Isi sudah dibaca')
            ->assertSee('data-filter-notifikasi-aktif="belum_dibaca"', false);
    }

    public function test_empty_state_memakai_komponen_cmp_10_dengan_aksi_utama(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->get('/notifikasi')
            ->assertOk()
            ->assertSee('data-empty-state-illustration', false)
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Kabar tentang pesanan, pembayaran, dan desain Anda akan muncul di sini.')
            ->assertSee('Jelajahi Katalog');
    }

    public function test_admin_scm_melihat_halaman_admin_tautan_stok_dan_badge_topbar(): void
    {
        $admin = $this->pengguna('admin_scm', 'Admin SCM');
        $this->catat($admin, 'Stok menipis', 'Stok Tote Bag menipis (sisa 2)', 'stok_menipis', false, '2026-12-06 09:30:00');
        $this->catat($admin, 'Stok habis', 'Stok Tote Bag habis (sisa 0)', 'stok_habis', false, '2026-12-06 09:45:00');
        $this->catat(
            $admin,
            'Varian baru menunggu stok awal',
            'Varian SKU-1 pada produk Tote Bag berstok 0. Input stok awal agar varian dapat dibeli.',
            'stok_awal',
            false,
            '2026-12-06 09:50:00',
        );

        $this->actingAs($admin)
            ->get('/notifikasi')
            ->assertOk()
            ->assertViewIs('notifikasi.index')
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-admin-sidebar', false)
            ->assertSee('data-admin-topbar', false)
            ->assertDontSee('data-storefront-header', false)
            ->assertSee('data-badge-notifikasi', false)
            ->assertSee('data-jumlah-notifikasi="3"', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('admin.stok.index', ['status' => 'menipis'])).'"', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('admin.stok.index', ['status' => 'habis'])).'"', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('admin.stok.index')).'"', false);
    }

    public function test_admin_ecommerce_melihat_tautan_permohonan_pembatalan_dan_validasi(): void
    {
        $admin = $this->pengguna('admin_ecommerce', 'Admin Ecommerce');
        $this->catat(
            $admin,
            'Permohonan pembatalan baru',
            'Pesanan INV-01JABCDEF0123456789ABCDEFG diajukan pembatalan oleh Siti: berubah pikiran.',
            'permohonan_pembatalan',
        );
        $this->catat(
            $admin,
            'Validasi desain terlambat',
            'Desain #12 sudah menunggu validasi lebih dari 2 hari kerja.',
            'validasi_terlambat',
        );

        $this->actingAs($admin)
            ->get('/notifikasi')
            ->assertOk()
            ->assertSee('data-admin-layout', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('admin.permohonan-pembatalan.index')).'"', false)
            ->assertSee('data-tautan-notifikasi="'.e(route('validasi.index')).'"', false)
            ->assertSee('data-jumlah-notifikasi="2"', false);
    }

    public function test_topbar_admin_tanpa_badge_saat_tidak_ada_notifikasi_belum_dibaca(): void
    {
        $admin = $this->pengguna('admin_ecommerce', 'Admin Ecommerce');

        $this->actingAs($admin)
            ->get('/notifikasi')
            ->assertOk()
            ->assertDontSee('data-badge-notifikasi', false)
            ->assertDontSee('data-jumlah-notifikasi', false)
            ->assertSee('data-empty-state-illustration', false)
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Buka Antrian Pesanan');
    }

    public function test_tombol_tandai_dibaca_dan_baca_semua_tampil_sesuai_kondisi(): void
    {
        $user = $this->pengguna();
        $belum = $this->catat($user, 'Belum dibaca', 'Isi belum', 'pesanan', false);
        $sudah = $this->catat($user, 'Sudah dibaca', 'Isi sudah', 'pesanan', true);

        $this->actingAs($user)
            ->get('/notifikasi')
            ->assertOk()
            ->assertSee('Tandai semua dibaca')
            ->assertSee('action="'.route('notifikasi.baca-semua').'"', false)
            ->assertSee('action="'.route('notifikasi.baca', $belum->id).'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertDontSee('action="'.route('notifikasi.baca', $sudah->id).'"', false)
            ->assertSee('Tandai dibaca');

        // Setelah semua dibaca, tombol baca semua hilang dan kartu tanpa aksi baca.
        $belum->update(['is_dibaca' => true]);

        $this->actingAs($user)
            ->get('/notifikasi')
            ->assertOk()
            ->assertDontSee('Tandai semua dibaca')
            ->assertDontSee('action="'.route('notifikasi.baca', $belum->id).'"', false);
    }

    public function test_browser_menandai_satu_notifikasi_dibaca_lewat_form_lalu_redirect(): void
    {
        $user = $this->pengguna();
        $lain = $this->pengguna('user', 'Budi Santoso');
        $milikSaya = $this->catat($user, 'Milik saya', 'Isi', 'pesanan', false);
        $milikLain = $this->catat($lain, 'Milik lain', 'Isi', 'pesanan', false);

        $this->actingAs($user)
            ->put(route('notifikasi.baca', $milikSaya->id))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('success', 'Notifikasi ditandai sudah dibaca.');

        $this->assertTrue($milikSaya->refresh()->is_dibaca);
        $this->assertFalse($milikLain->refresh()->is_dibaca);
    }

    public function test_browser_menandai_semua_dibaca_lewat_form_lalu_redirect(): void
    {
        $user = $this->pengguna();
        $lain = $this->pengguna('user', 'Budi Santoso');
        $satu = $this->catat($user, 'Satu', 'Isi', 'pesanan', false);
        $dua = $this->catat($user, 'Dua', 'Isi', 'pesanan', false);
        $sudah = $this->catat($user, 'Sudah', 'Isi', 'pesanan', true);
        $milikLain = $this->catat($lain, 'Milik lain', 'Isi', 'pesanan', false);

        $this->actingAs($user)
            ->put(route('notifikasi.baca-semua'))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('success', 'Semua notifikasi ditandai sudah dibaca.');

        $this->assertTrue($satu->refresh()->is_dibaca);
        $this->assertTrue($dua->refresh()->is_dibaca);
        $this->assertTrue($sudah->refresh()->is_dibaca);
        $this->assertFalse($milikLain->refresh()->is_dibaca);
    }

    public function test_browser_tidak_bisa_menandai_notifikasi_milik_orang_lain_atau_yang_tidak_ada(): void
    {
        $user = $this->pengguna();
        $lain = $this->pengguna('user', 'Budi Santoso');
        $milikLain = $this->catat($lain, 'Milik lain', 'Isi', 'pesanan', false);

        $this->actingAs($user)
            ->put(route('notifikasi.baca', $milikLain->id))
            ->assertNotFound();

        $this->actingAs($user)
            ->put(route('notifikasi.baca', 999999))
            ->assertNotFound();

        $this->assertFalse($milikLain->refresh()->is_dibaca);
    }

    public function test_tamu_biasa_diarahkan_ke_halaman_login(): void
    {
        $this->get('/notifikasi')->assertRedirect(route('login'));
    }
}
