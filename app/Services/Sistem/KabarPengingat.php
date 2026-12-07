<?php

namespace App\Services\Sistem;

use App\Mail\Sistem\PengingatMail;
use App\Models\Auth\User;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * FR-SYS-01 #3/#4/#6 + #8: satu pintu pengingat terjadwal. Notifikasi in-app
 * dan email berada dalam satu transaksi, sehingga kegagalan email membatalkan
 * baris notifikasi dan siklus berikutnya mengulang pengingat yang sama.
 */
class KabarPengingat
{
    public function kirim(User $penerima, string $judul, string $pesan, string $tipe): void
    {
        DB::transaction(function () use ($penerima, $judul, $pesan, $tipe) {
            Notification::create([
                'user_id' => $penerima->id,
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => $tipe,
            ]);

            Mail::to($penerima->email)->send(new PengingatMail($judul, $pesan));
        });
    }
}
