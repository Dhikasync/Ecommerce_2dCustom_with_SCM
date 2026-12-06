<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Notification as Notifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Sisi terima notifikasi in-app: banyak AC WAJIB berbunyi "User/Admin menerima
 * notifikasi", sedangkan baris `notifications` sudah tersimpan sejak lama.
 * Tidak ada AC yang meminta hapus/arsip, jadi hanya daftar, jumlah, dan tanda baca.
 */
class NotifikasiInAppTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function catat(User $user, string $judul, ?string $tipe, bool $dibaca = false, string $waktu = '2026-12-06 10:00:00'): Notifikasi
    {
        $this->travelTo(Carbon::parse($waktu));

        return Notifikasi::create([
            'user_id' => $user->id,
            'judul' => $judul,
            'pesan' => 'Isi pesan '.$judul,
            'tipe' => $tipe,
            'is_dibaca' => $dibaca,
        ]);
    }

    public function test_user_hanya_melihat_notifikasi_miliknya_terbaru_dulu(): void
    {
        $saya = $this->user();
        $lain = $this->user();

        $lama = $this->catat($saya, 'Lama', 'pesanan', waktu: '2026-12-01 08:00:00');
        $baru = $this->catat($saya, 'Baru', 'pesanan', waktu: '2026-12-05 08:00:00');
        $this->catat($lain, 'Milik orang lain', 'pesanan', waktu: '2026-12-06 08:00:00');

        $res = $this->actingAs($saya)
            ->getJson('/notifikasi')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $baru->id)
            ->assertJsonPath('data.1.id', $lama->id)
            ->assertJsonPath('jumlah_belum_dibaca', 2);

        $this->assertNotContains(
            'Milik orang lain',
            collect($res->json('data'))->pluck('judul')->all(),
        );
    }

    public function test_daftar_bisa_disaring_yang_belum_dibaca(): void
    {
        $saya = $this->user();
        $this->catat($saya, 'Sudah dibaca', 'pesanan', true, '2026-12-05 08:00:00');
        $belum = $this->catat($saya, 'Belum dibaca', 'pesanan', false, '2026-12-06 08:00:00');

        $this->actingAs($saya)
            ->getJson('/notifikasi?belum_dibaca=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $belum->id)
            ->assertJsonPath('jumlah_belum_dibaca', 1);
    }

    public function test_daftar_bisa_disaring_tipe(): void
    {
        $saya = $this->user();
        $this->catat($saya, 'Pesanan dikirim', 'pesanan', waktu: '2026-12-05 08:00:00');
        $habis = $this->catat($saya, 'Stok habis', 'stok_habis', waktu: '2026-12-06 08:00:00');

        $this->actingAs($saya)
            ->getJson('/notifikasi?tipe=stok_habis')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $habis->id);
    }

    public function test_per_page_membatasi_daftar_tanpa_mengubah_jumlah_belum_dibaca(): void
    {
        $saya = $this->user();
        $this->catat($saya, 'Satu', 'pesanan', waktu: '2026-12-04 08:00:00');
        $this->catat($saya, 'Dua', 'pesanan', waktu: '2026-12-05 08:00:00');
        $this->catat($saya, 'Tiga', 'pesanan', waktu: '2026-12-06 08:00:00');

        $this->actingAs($saya)
            ->getJson('/notifikasi?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Tiga')
            ->assertJsonPath('jumlah_belum_dibaca', 3);
    }

    public function test_jumlah_belum_dibaca_hanya_menghitung_milik_sendiri(): void
    {
        $saya = $this->user();
        $this->catat($saya, 'Satu', 'pesanan', waktu: '2026-12-05 08:00:00');
        $this->catat($saya, 'Sudah', 'pesanan', true, '2026-12-05 09:00:00');
        $this->catat($this->user(), 'Orang lain', 'pesanan', waktu: '2026-12-05 10:00:00');

        $this->actingAs($saya)
            ->getJson('/notifikasi/jumlah')
            ->assertOk()
            ->assertJsonPath('data.belum_dibaca', 1);
    }

    public function test_menandai_satu_notifikasi_dibaca(): void
    {
        $saya = $this->user();
        $notif = $this->catat($saya, 'Pesanan dikirim', 'pesanan');

        $this->actingAs($saya)
            ->putJson('/notifikasi/'.$notif->id.'/baca')
            ->assertOk()
            ->assertJsonPath('data.id', $notif->id)
            ->assertJsonPath('data.is_dibaca', true);

        $this->assertTrue($notif->refresh()->is_dibaca);

        $this->actingAs($saya)
            ->getJson('/notifikasi/jumlah')
            ->assertJsonPath('data.belum_dibaca', 0);
    }

    public function test_tidak_bisa_menandai_notifikasi_milik_orang_lain(): void
    {
        $saya = $this->user();
        $notif = $this->catat($this->user(), 'Milik orang lain', 'pesanan');

        $this->actingAs($saya)
            ->putJson('/notifikasi/'.$notif->id.'/baca')
            ->assertNotFound()
            ->assertJsonPath('message', 'Notifikasi tidak ditemukan');

        $this->assertFalse($notif->refresh()->is_dibaca);
    }

    public function test_notifikasi_yang_tidak_ada_dijawab_404(): void
    {
        $this->actingAs($this->user())
            ->putJson('/notifikasi/999999/baca')
            ->assertNotFound()
            ->assertJsonPath('message', 'Notifikasi tidak ditemukan');
    }

    public function test_baca_semua_hanya_menyentuh_milik_sendiri(): void
    {
        $saya = $this->user();
        $lain = $this->user();
        $this->catat($saya, 'Satu', 'pesanan', waktu: '2026-12-05 08:00:00');
        $this->catat($saya, 'Dua', 'pesanan', waktu: '2026-12-05 09:00:00');
        $this->catat($saya, 'Sudah', 'pesanan', true, '2026-12-05 10:00:00');
        $tetangga = $this->catat($lain, 'Orang lain', 'pesanan', waktu: '2026-12-05 11:00:00');

        $this->actingAs($saya)
            ->putJson('/notifikasi/baca-semua')
            ->assertOk()
            ->assertJsonPath('data.diubah', 2)
            ->assertJsonPath('data.belum_dibaca', 0);

        $this->assertSame(0, Notifikasi::query()->where('user_id', $saya->id)->where('is_dibaca', false)->count());
        $this->assertFalse($tetangga->refresh()->is_dibaca);
    }

    public function test_admin_scm_melihat_notifikasi_stok_miliknya(): void
    {
        $admin = User::factory()->create(['role' => 'admin_scm']);
        $notif = $this->catat($admin, 'Stok Tote Bag habis', 'stok_habis');

        $this->actingAs($admin)
            ->getJson('/notifikasi?tipe=stok_habis')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $notif->id)
            ->assertJsonPath('data.0.tipe', 'stok_habis');
    }

    public function test_tamu_ditolak_di_semua_endpoint(): void
    {
        $this->getJson('/notifikasi')->assertUnauthorized();
        $this->getJson('/notifikasi/jumlah')->assertUnauthorized();
        $this->putJson('/notifikasi/1/baca')->assertUnauthorized();
        $this->putJson('/notifikasi/baca-semua')->assertUnauthorized();
    }

    public function test_parameter_saringan_divalidasi(): void
    {
        $saya = $this->user();

        $this->actingAs($saya)
            ->getJson('/notifikasi?belum_dibaca=bukan-boolean')
            ->assertStatus(422)
            ->assertJsonValidationErrors('belum_dibaca');

        $this->actingAs($saya)
            ->getJson('/notifikasi?tipe='.str_repeat('a', 51))
            ->assertStatus(422)
            ->assertJsonValidationErrors('tipe');

        $this->actingAs($saya)
            ->getJson('/notifikasi?per_page=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors('per_page');

        $this->actingAs($saya)
            ->getJson('/notifikasi?per_page=101')
            ->assertStatus(422)
            ->assertJsonValidationErrors('per_page');
    }
}
