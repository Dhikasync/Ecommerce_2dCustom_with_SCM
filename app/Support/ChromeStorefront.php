<?php

namespace App\Support;

use App\Models\Auth\User;
use App\Models\CartItem;
use App\Models\Notification as Notifikasi;

/**
 * Angka chrome header storefront (CMP-19): badge keranjang dan notifikasi.
 * Badge hanya tampil kalau angkanya lebih dari nol, jadi nol berarti kosong.
 */
final class ChromeStorefront
{
    /** Jumlah seluruh pcs di keranjang User, bukan banyaknya baris item. */
    public static function jumlahKeranjang(?User $user): int
    {
        if ($user === null) {
            return 0;
        }

        return (int) CartItem::query()
            ->whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
            ->sum('quantity');
    }

    public static function jumlahNotifikasi(?User $user): int
    {
        if ($user === null) {
            return 0;
        }

        return Notifikasi::query()
            ->where('user_id', $user->id)
            ->where('is_dibaca', false)
            ->count();
    }
}
