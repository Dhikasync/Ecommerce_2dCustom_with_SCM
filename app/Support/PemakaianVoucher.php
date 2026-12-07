<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * FR-CKOT-02 #3/#4/#5 (user-story.md:477-479): satu tempat untuk menghitung
 * pemakaian voucher, yaitu pesanan yang benar-benar memakai kuota.
 *
 * Pesanan yang dibatalkan sebelum Lunas tidak dihitung lagi, sehingga pemakaian
 * voucher "kembali" tanpa langkah terpisah yang bisa gagal di tengah jalan.
 * Pesanan Lunas yang kemudian dibatalkan lewat FR-ORDR-06 tetap dihitung, karena
 * AC #4 hanya mengembalikan voucher untuk pembatalan sebelum pembayaran Lunas.
 */
final class PemakaianVoucher
{
    public static function query(int $voucherId): Builder
    {
        return Order::query()
            ->where('voucher_id', $voucherId)
            ->where(function (Builder $query) {
                $query->where('status', '!=', 'dibatalkan')
                    ->orWhereHas('payments', fn (Builder $bayar) => $bayar
                        ->whereIn('status', ['lunas', 'dikembalikan']));
            });
    }

    public static function jumlah(int $voucherId, ?int $userId = null): int
    {
        return self::query($voucherId)
            ->when($userId !== null, fn (Builder $query) => $query->where('user_id', $userId))
            ->count();
    }
}
