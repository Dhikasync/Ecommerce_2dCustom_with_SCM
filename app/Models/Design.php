<?php

namespace App\Models;

use App\Models\Auth\User;
use App\Models\Produk\Variant;
use App\Support\UnggahanDesain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Design extends Model
{
    /** FR-CDSN-03/#4: berkas editor dan preview tinggal di disk `public`. */
    private const DISK = 'public';

    /** FR-CDSN-05 #10: "lebih dari 2 hari kerja" (Senin-Jumat, tanpa libur nasional). */
    private const BATAS_HARI_KERJA = 2;

    protected $fillable = [
        'user_id',
        'template_id',
        'variant_id',
        'data_desain',
        'preview_gambar',
        'status',
        'catatan_revisi',
        'versi',
        'batas_revisi_pada',
        'diajukan_pada',
        'pengingat_revisi_pada',
        'pengingat_terlambat_pada',
    ];

    protected $casts = [
        'data_desain' => 'array',
        'versi' => 'integer',
        'batas_revisi_pada' => 'datetime',
        'diajukan_pada' => 'datetime',
        'pengingat_revisi_pada' => 'datetime',
        'pengingat_terlambat_pada' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function variant()
    {
        return $this->belongsTo(Variant::class);
    }

    /** FR-CDSN-05 #5: riwayat validasi desain per versi. */
    public function revisions()
    {
        return $this->hasMany(DesignRevision::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * FR-CDSN-05 #10: dihitung dari `diajukan_pada`, bukan `updated_at`, supaya
     * penulisan penanda pengingat tidak menghapus status terlambatnya.
     */
    public function terlambatDivalidasi(): bool
    {
        if ($this->status !== 'menunggu_validasi' || $this->diajukan_pada === null) {
            return false;
        }

        return now()->gt($this->diajukan_pada->copy()->addWeekdays(self::BATAS_HARI_KERJA));
    }

    /**
     * FR-CDSN-03 + FR-CDSN-04 #3: baris desain bisa hilang lewat cascade
     * (mis. User dihapus), tanpa controller yang sempat membersihkan berkas.
     * Preview dan gambar elemen dilepas di sini supaya disk tidak menyimpan
     * berkas tanpa pemilik.
     */
    protected static function booted(): void
    {
        static::deleting(function (Design $desain) {
            $disk = Storage::disk(self::DISK);

            if ($desain->preview_gambar !== null) {
                $disk->delete($desain->preview_gambar);
            }

            $disk->deleteDirectory(UnggahanDesain::folderDesain($desain->id));
            $disk->deleteDirectory(UnggahanDesain::folderPreview($desain->id));
        });
    }
}
