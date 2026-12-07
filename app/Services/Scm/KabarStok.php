<?php

namespace App\Services\Scm;

use App\Models\Auth\User;
use App\Models\Notification;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrderItem;

/**
 * FR-SCM-02 #2/#3 (UC-48): satu aturan status stok dan satu pintu notifikasi ke
 * Admin SCM, dipanggil setiap kali Stok Tersedia bisa turun.
 */
class KabarStok
{
    public const AMAN = 'aman';

    public const MENIPIS = 'menipis';

    public const HABIS = 'habis';

    /** PO yang masih berjalan menahan notifikasi menipis (FR-SCM-02 #2/#4). */
    private const PO_AKTIF = ['dibuat', 'dikirim', 'diproses_distributor'];

    private const PERINGKAT = [self::AMAN => 0, self::MENIPIS => 1, self::HABIS => 2];

    /** `habis` diperiksa lebih dulu supaya minimum 0 tidak tertutup aturan `menipis`. */
    public function status(int $tersedia, int $minimum): string
    {
        if ($tersedia <= 0) {
            return self::HABIS;
        }

        return $tersedia <= $minimum ? self::MENIPIS : self::AMAN;
    }

    /**
     * Membandingkan status sebelum dan sesudah perubahan stok: hanya perburukan
     * yang dikabarkan, jadi satu kondisi tidak dikirim berulang.
     */
    public function periksa(Variant $varian, string $statusSebelum): void
    {
        $varian->loadMissing('product');
        $statusSesudah = $this->status($varian->stok_tersedia, $varian->stok_minimum);

        if (self::PERINGKAT[$statusSesudah] <= self::PERINGKAT[$statusSebelum]) {
            return;
        }

        if ($statusSesudah === self::MENIPIS && $this->adaPoAktif($varian)) {
            return;
        }

        $this->kirim($varian, $statusSesudah);
    }

    /** FR-SCM-02 #3: notifikasi stok habis adalah kanal prioritas tinggi. */
    private function kirim(Variant $varian, string $status): void
    {
        $tersedia = $varian->stok_tersedia;
        $label = $this->label($varian);
        $habis = $status === self::HABIS;

        $penerima = User::query()
            ->where('role', 'admin_scm')
            ->where('is_aktif', true)
            ->pluck('id');

        foreach ($penerima as $userId) {
            Notification::create([
                'user_id' => $userId,
                'judul' => $habis ? 'Stok habis' : 'Stok menipis',
                'pesan' => "Stok {$label} ".($habis ? 'habis' : 'menipis')." (sisa {$tersedia})",
                'tipe' => $habis ? 'stok_habis' : 'stok_menipis',
            ]);
        }
    }

    /** FR-SYS-01 #6: pengingat berulang memakai aturan PO aktif yang sama. */
    public function adaPoAktif(Variant $varian): bool
    {
        return PurchaseOrderItem::query()
            ->where('variant_id', $varian->id)
            ->whereHas('purchaseOrder', fn ($query) => $query->whereIn('status', self::PO_AKTIF))
            ->exists();
    }

    /** Label produk/varian dipakai notifikasi awal dan pengingat berulang. */
    public function label(Variant $varian): string
    {
        $bagian = array_filter([$varian->ukuran, $varian->warna, $varian->ketebalan]);
        $nama = $varian->product?->nama ?? $varian->sku;

        return $bagian === [] ? $nama : $nama.' ('.implode(' / ', $bagian).')';
    }
}
