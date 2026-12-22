<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;

/**
 * FR-ORDR-01 #1/#2, Lampiran B: tiga domain status yang dipisah dokumen —
 * status pesanan, status pembayaran, status desain. Turunannya ditulis di satu
 * tempat supaya daftar, detail, dan respons checkout tidak mungkin berbeda.
 */
class RingkasanPesanan
{
    /**
     * Lampiran A: "Belum Dibayar" selama belum ada pembayaran. Baris `payments`
     * baru lahir saat transaksi gateway dimulai (FR-PAYM-01 #1).
     */
    public static function statusPembayaran(Order $pesanan): string
    {
        return $pesanan->latestPayment?->status ?? 'belum_dibayar';
    }

    /** FR-ORDR-01 #2: pesanan produk jadi tidak punya status desain. */
    public static function statusDesain(Order $pesanan): string
    {
        return $pesanan->orderItems->pluck('design')->filter()->first()?->status ?? 'tidak_ada';
    }

    /**
     * Thumbnail kartu riwayat (S-ORDR-01): item custom memakai preview desain,
     * produk jadi memakai gambar produk. Null berarti CMP-18 placeholder.
     */
    public static function thumbnail(Order $pesanan): ?string
    {
        $pertama = $pesanan->orderItems->first();

        if ($pertama === null) {
            return null;
        }

        $path = $pertama->design !== null
            ? $pertama->design->preview_gambar
            : $pertama->variant?->product?->gambar;

        return GambarPublik::url($path);
    }

    /**
     * Satu baris daftar "Pesanan Saya" (FR-ORDR-01 #1, srs.md:584).
     *
     * @return array<string, mixed>
     */
    public static function untukDaftar(Order $pesanan): array
    {
        return [
            'id' => $pesanan->id,
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'status' => $pesanan->status,
            'status_pembayaran' => self::statusPembayaran($pesanan),
            'status_desain' => self::statusDesain($pesanan),
            'total' => $pesanan->total,
            'jumlah_item' => (int) $pesanan->orderItems->sum('quantity'),
            'thumbnail' => self::thumbnail($pesanan),
            // FR-ORDR-01: nomor resi hanya terisi setelah pesanan Dikirim.
            'nomor_resi' => $pesanan->nomor_resi,
            'alasan_pembatalan' => $pesanan->alasan_pembatalan,
            'dibuat_pada' => $pesanan->created_at?->toIso8601String(),
            'kadaluwarsa_pada' => $pesanan->kadaluwarsa_pada?->toIso8601String(),
        ];
    }

    /**
     * Detail satu pesanan (FR-ORDR-01 #2, user-story.md:569). Item memakai
     * salinan nama/harga saat pesanan dibentuk (FR-PROD-01 #5), bukan harga
     * produk sekarang.
     *
     * @return array<string, mixed>
     */
    public static function untukDetail(Order $pesanan): array
    {
        return array_merge(self::untukDaftar($pesanan), [
            'subtotal_barang' => $pesanan->subtotal_barang,
            'ongkir' => $pesanan->ongkir,
            'diskon_voucher' => $pesanan->diskon_voucher,
            'item' => $pesanan->orderItems->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'nama_produk' => $item->nama_produk,
                'nama_varian' => $item->nama_varian,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'harga_satuan' => $item->harga_satuan,
                'subtotal' => $item->harga_satuan * $item->quantity,
                'is_custom' => $item->design_id !== null,
                'sla_hari' => $item->sla_hari,
                // Gambar item detail: preview desain untuk custom, gambar produk
                // untuk produk jadi. Null berarti placeholder CMP-18.
                'gambar_url' => $item->design !== null
                    ? GambarPublik::url($item->design->preview_gambar)
                    : GambarPublik::url($item->variant?->product?->gambar),
                'desain' => $item->design === null ? null : [
                    'id' => $item->design->id,
                    'status' => $item->design->status,
                    'versi' => $item->design->versi,
                    'preview' => GambarPublik::url($item->design->preview_gambar),
                    'catatan_revisi' => $item->design->catatan_revisi,
                    // FR-CDSN-05 #4: tautan S-CDSN-01 memuat varian, jumlah,
                    // dan template agar editor membuka draft perlu_revisi
                    // beserta catatan revisi Admin.
                    'tautan_revisi' => $item->design->status === 'perlu_revisi'
                        && $item->variant !== null
                        && $item->design->template_id !== null
                        ? route('desain.editor', array_filter([
                            'product' => $item->variant->product_id,
                            'variant_id' => $item->variant_id,
                            'quantity' => $item->quantity,
                            'template_id' => $item->design->template_id,
                        ], fn ($nilai) => $nilai !== null && $nilai !== ''))
                        : null,
                ],
                // FR-ORDR-05 #3: id ulasan membuka mode edit, bukan form baru.
                'ulasan' => $item->review === null ? null : [
                    'id' => $item->review->id,
                    'rating' => $item->review->rating,
                    'komentar' => $item->review->komentar,
                    'is_edited' => (bool) $item->review->is_edited,
                ],
            ])->all(),
            // Salinan alamat saat checkout: tetap terbaca walau alamat dihapus
            // (FR-CKOT-01 #2).
            'alamat' => [
                'nama_penerima' => $pesanan->nama_penerima,
                'no_hp' => $pesanan->no_hp,
                'alamat_pengiriman' => $pesanan->alamat_pengiriman,
                'label_lokasi' => $pesanan->label_lokasi,
            ],
            'kurir' => $pesanan->courier === null ? null : [
                'kode' => $pesanan->courier->kode,
                'nama' => $pesanan->courier->nama,
                'layanan' => $pesanan->courier->layanan,
            ],
            'dikirim_pada' => $pesanan->dikirim_pada?->toIso8601String(),
            // FR-PAYM-04 #1/#2: riwayat transaksi pesanan ini + status refund.
            'pembayaran' => $pesanan->payments
                ->map(fn (Payment $bayar) => [
                    'id' => $bayar->id,
                    'tanggal' => ($bayar->dibayar_pada ?? $bayar->created_at)?->toIso8601String(),
                    'metode' => $bayar->metode,
                    'nominal' => $bayar->jumlah,
                    'status' => $bayar->status,
                    'refund' => $bayar->dikembalikan_pada === null ? null : [
                        'dikembalikan_pada' => $bayar->dikembalikan_pada->toIso8601String(),
                        'jumlah_dikembalikan' => $bayar->jumlah_dikembalikan,
                    ],
                    'bisa_unduh_bukti' => $bayar->status === 'lunas',
                ])->all(),
            // FR-ORDR-04 #3: tidak ada URL dummy; tautan diisi dari sumber resmi saat tersedia.
            'tautan_lacak' => null,
            'selesai_pada' => $pesanan->selesai_pada?->toIso8601String(),
            'riwayat' => $pesanan->statusHistories
                ->sortBy('id')
                ->values()
                ->map(fn (OrderStatusHistory $baris) => [
                    'status_lama' => $baris->status_lama,
                    'status_baru' => $baris->status_baru,
                    // Perubahan oleh gateway tidak punya pelaku User/Admin.
                    'oleh' => $baris->changedBy?->name ?? 'Sistem',
                    'catatan' => $baris->catatan,
                    'waktu' => $baris->created_at?->toIso8601String(),
                ])->all(),
        ]);
    }
}
