<?php

namespace App\Services\Pesanan;

use App\Mail\Pesanan\PembayaranMail;
use App\Models\Auth\User;
use App\Models\Notification;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * FR-ORDR-01 #3 + FR-ORDR-03 #5/#6: perubahan status produksi dikabarkan lewat
 * dua kanal yang diizinkan dokumen - in-app dan email.
 */
class KabarStatusPesanan
{
    public function kirim(Order $pesanan, string $judul, string $pesan): void
    {
        Notification::create([
            'user_id' => $pesanan->user_id,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => 'pesanan',
        ]);

        try {
            Mail::to($pesanan->user->email)->send(new PembayaranMail($pesanan, $judul, $pesan));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * FR-ORDR-02 #2: "memberi tahu Admin Ecommerce" tanpa alamat email Admin
     * yang diatur dokumen, jadi kanal yang dipakai in-app seperti KabarStok.
     */
    public function kirimKeAdminEcommerce(string $judul, string $pesan, string $tipe): void
    {
        $penerima = User::query()
            ->where('role', 'admin_ecommerce')
            ->where('is_aktif', true)
            ->pluck('id');

        foreach ($penerima as $userId) {
            Notification::create([
                'user_id' => $userId,
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => $tipe,
            ]);
        }
    }
}
