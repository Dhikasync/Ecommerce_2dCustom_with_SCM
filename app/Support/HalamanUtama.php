<?php

namespace App\Support;

use App\Models\Auth\User;

/**
 * S-AUTH-01 / FR-AUTH-01 #5: halaman utama per role. Dipakai saat login
 * berhasil dan saat akun yang sudah login membuka halaman guest
 * (login/register). Dashboard Ecommerce sudah tersedia; Dashboard SCM belum.
 */
class HalamanUtama
{
    public static function untuk(?User $user): string
    {
        return match ($user?->role) {
            'admin_ecommerce' => route('dashboard.index'),
            'admin_scm' => route('admin.stok.index'),
            default => route('home'),
        };
    }
}
