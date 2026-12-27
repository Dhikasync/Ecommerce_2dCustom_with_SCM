<?php

namespace App\Models;

use App\Models\Auth\User;
use App\Models\Profil\Address;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Order extends Model
{
    /**
     * Lampiran B, status pesanan. Urutannya mengikuti alur, dan dipakai untuk
     * memvalidasi filter daftar (FR-ORDR-01 #1).
     */
    public const STATUS = [
        'menunggu_validasi',
        'menunggu_revisi_desain',
        'menunggu_pembayaran',
        'diproses',
        'sedang_dicetak',
        'siap_kirim',
        'dikirim',
        'selesai',
        'dibatalkan',
    ];

    /**
     * FR-ORDR-03 #4 + FR-PAYM-02 #4: Admin masih boleh menyesuaikan desain
     * pesanan selama status produksi belum mencapai Sedang Dicetak.
     */
    public const STATUS_BISA_EDIT_DESAIN = [
        'menunggu_validasi',
        'menunggu_revisi_desain',
        'menunggu_pembayaran',
        'diproses',
    ];

    protected $fillable = [
        'user_id',
        'address_id',
        'courier_id',
        'voucher_id',
        'nomor_pesanan',
        'status',
        'subtotal_barang',
        'ongkir',
        'diskon_voucher',
        'total',

        // Salinan alamat saat checkout: pesanan tetap utuh walau alamat dihapus.
        'nama_penerima',
        'no_hp',
        'alamat_pengiriman',
        'label_lokasi',

        'nomor_resi',
        'alasan_pembatalan',
        'kadaluwarsa_pada',
        'dikirim_pada',
        'selesai_pada',
    ];

    protected $casts = [
        'subtotal_barang' => 'integer',
        'ongkir' => 'integer',
        'diskon_voucher' => 'integer',
        'total' => 'integer',
        'kadaluwarsa_pada' => 'datetime',
        'dikirim_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function desainBisaDiubah(): bool
    {
        return in_array($this->status, self::STATUS_BISA_EDIT_DESAIN, true);
    }

    /** FR-PAYM-01 #3: satu pesanan boleh punya beberapa percobaan pembayaran. */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Percobaan terakhir yang menentukan status pembayaran pesanan. */
    public function latestPayment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /**
     * FR-CDSN-06: SLA mulai dihitung setelah pembayaran Lunas dan memakai
     * batas terpanjang di antara item custom pesanan.
     */
    public function estimasiSelesaiSla(): ?Carbon
    {
        $sla = $this->orderItems
            ->filter(fn (OrderItem $item): bool => $item->design_id !== null && $item->sla_hari !== null)
            ->max('sla_hari');
        $dibayar = $this->latestPayment?->dibayar_pada;

        if ($sla === null || $dibayar === null) {
            return null;
        }

        return $dibayar->copy()->addWeekdays((int) $sla);
    }

    /** FR-DASH-01 #2 + FR-ORDR-03 #3: pesanan custom aktif yang lewat SLA. */
    public function melewatiSla(): bool
    {
        if (! in_array($this->status, ['diproses', 'sedang_dicetak', 'siap_kirim'], true)) {
            return false;
        }

        $estimasi = $this->estimasiSelesaiSla();

        return $estimasi !== null && $estimasi->isPast();
    }

    /** FR-ORDR-01 #2, FR-ORDR-03 #5. */
    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    /** FR-ORDR-02 #2, FR-ORDR-06. */
    public function cancellationRequests()
    {
        return $this->hasMany(CancellationRequest::class);
    }
}
