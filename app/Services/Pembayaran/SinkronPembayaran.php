<?php

namespace App\Services\Pembayaran;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Produk\Variant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * FR-PAYM-01 #2-#5, UC-33: satu tempat menerjemahkan status Midtrans.
 * Dipakai cek-status dan webhook supaya efeknya tidak berbeda.
 */
class SinkronPembayaran
{
    /** Status Midtrans yang berarti uang sudah masuk. */
    private const BERHASIL = ['settlement', 'capture'];

    /** Status Midtrans yang berarti percobaan ini gagal, pesanan masih boleh dibayar. */
    private const GAGAL = ['deny', 'cancel', 'failure'];

    /** Catatan riwayat untuk jalur gateway; scheduler punya catatannya sendiri. */
    public const CATATAN_GATEWAY = 'Disinkronkan dari status payment gateway (FR-PAYM-01 #5)';

    /**
     * @param  array{order_id: string, transaction_id: ?string, metode: ?string, jumlah: int, transaction_status: string, fraud_status: ?string}  $status
     * @return array{status_pembayaran: string, diterapkan: bool} `diterapkan` false
     *                                                            berarti notifikasi ini tidak mengubah apa pun (mis. kiriman ganda).
     */
    public function terapkan(Order $pesanan, Payment $pembayaran, array $status): array
    {
        return DB::transaction(function () use ($pesanan, $pembayaran, $status) {
            // NFR-PRF-05: baca ulang di bawah kunci, karena webhook dan tombol
            // cek bisa datang bersamaan untuk pesanan yang sama.
            $pesanan = Order::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();
            $pembayaran = Payment::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($pembayaran->status === 'lunas') {
                return ['status_pembayaran' => 'lunas', 'diterapkan' => false];
            }

            $transaksi = [
                'transaction_id' => $status['transaction_id'],
                'metode' => $status['metode'],
            ];

            if ($this->berhasil($status)) {
                return ['status_pembayaran' => $this->lunas($pesanan, $pembayaran, $transaksi), 'diterapkan' => true];
            }

            if ($status['transaction_status'] === 'expire') {
                if ($pembayaran->status === 'kedaluwarsa') {
                    return ['status_pembayaran' => 'kedaluwarsa', 'diterapkan' => false];
                }

                return ['status_pembayaran' => $this->kedaluwarsa($pesanan, $pembayaran, $transaksi), 'diterapkan' => true];
            }

            if (in_array($status['transaction_status'], self::GAGAL, true)) {
                if ($pembayaran->status === 'gagal') {
                    return ['status_pembayaran' => 'gagal', 'diterapkan' => false];
                }

                // Skenario #3: pesanan tetap Menunggu Pembayaran supaya User
                // dapat mencoba metode lain selama 24 jam belum habis.
                $pembayaran->update([...$transaksi, 'status' => 'gagal']);

                return ['status_pembayaran' => 'gagal', 'diterapkan' => true];
            }

            // `pending` dan status lain yang tidak diatur dokumen: tidak ada
            // perubahan, bukan dianggap gagal.
            return ['status_pembayaran' => $pembayaran->status, 'diterapkan' => false];
        });
    }

    /**
     * `capture` baru dianggap lunas kalau tidak ditandai mencurigakan. Status
     * `challenge` menunggu keputusan Midtrans, jadi belum boleh jadi uang.
     *
     * @param  array<string, mixed>  $status
     */
    private function berhasil(array $status): bool
    {
        if (! in_array($status['transaction_status'], self::BERHASIL, true)) {
            return false;
        }

        if ($status['transaction_status'] === 'capture') {
            return $status['fraud_status'] !== 'challenge';
        }

        return true;
    }

    /**
     * @param  array{transaction_id: ?string, metode: ?string}  $transaksi
     */
    private function lunas(Order $pesanan, Payment $pembayaran, array $transaksi): string
    {
        $pembayaran->update([
            ...$transaksi,
            'status' => 'lunas',
            'dibayar_pada' => now(),
        ]);

        // Pesanan yang sudah dibatalkan tidak dihidupkan lagi oleh notifikasi
        // yang datang terlambat; uangnya menjadi urusan refund (FR-PAYM-04).
        if ($pesanan->status === 'menunggu_pembayaran') {
            $this->ubahStatus($pesanan, 'diproses');
            $this->kurangiStok($pesanan);
        }

        return 'lunas';
    }

    /**
     * @param  array{transaction_id: ?string, metode: ?string}  $transaksi
     */
    private function kedaluwarsa(Order $pesanan, Payment $pembayaran, array $transaksi): string
    {
        $pembayaran->update([...$transaksi, 'status' => 'kedaluwarsa']);
        $this->batalkanKarenaKedaluwarsa(
            $pesanan,
            'Pembayaran kedaluwarsa di payment gateway',
            self::CATATAN_GATEWAY,
        );

        return 'kedaluwarsa';
    }

    /**
     * FR-SYS-01 #1/#7, FR-PAYM-01 #4, FR-PAYM-02 #3: scheduler membatalkan
     * pesanan yang melewati batas bayar. Memakai efek yang sama dengan `expire`
     * dari gateway, hanya pemicunya waktu, bukan notifikasi.
     *
     * @param  string  $alasan  alasan untuk User (orders.alasan_pembatalan)
     * @param  string  $catatan  catatan audit di riwayat status
     * @return bool true bila pesanan ini benar-benar dibatalkan sekarang
     */
    public function kedaluwarsakan(Order $pesanan, string $alasan, string $catatan): bool
    {
        return DB::transaction(function () use ($pesanan, $alasan, $catatan) {
            // Skenario #7: baca ulang di bawah kunci, karena User bisa saja baru
            // membayar setelah daftar kandidat dibaca scheduler.
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if (! $segar || $segar->status !== 'menunggu_pembayaran') {
                return false;
            }

            if ($segar->kadaluwarsa_pada === null || $segar->kadaluwarsa_pada->isFuture()) {
                return false;
            }

            if ($segar->payments()->where('status', 'lunas')->exists()) {
                return false;
            }

            // Lampiran B, status pembayaran: "Gagal ... menjadi Lunas atau
            // Kedaluwarsa". Percobaan yang ditolak gateway ikut ditutup di sini.
            $segar->payments()
                ->whereIn('status', ['belum_dibayar', 'gagal'])
                ->update(['status' => 'kedaluwarsa']);

            $this->batalkanKarenaKedaluwarsa($segar, $alasan, $catatan);

            return true;
        });
    }

    /** Skema Lampiran A: Stok Fisik dan Stok Direservasi sama-sama turun. */
    private function kurangiStok(Order $pesanan): void
    {
        foreach ($this->jumlahPerVarian($pesanan) as $variantId => $jumlah) {
            $varian = Variant::whereKey($variantId)->lockForUpdate()->first();

            if ($varian === null) {
                // Varian dihapus setelah checkout; identitasnya sudah tersalin
                // di order_items, jadi tidak ada stok yang bisa dikurangi.
                continue;
            }

            $varian->decrement('stok_fisik', $jumlah);
            $varian->decrement('stok_direservasi', $jumlah);

            StockMovement::create([
                'variant_id' => $varian->id,
                'tipe' => 'penjualan',
                'jumlah_masuk' => 0,
                'jumlah_keluar' => $jumlah,
                'stok_fisik_setelah' => $varian->stok_fisik,
                'stok_direservasi_setelah' => $varian->stok_direservasi,
                'alasan' => 'Pembayaran Lunas',
                'referensi' => 'pesanan:'.$pesanan->nomor_pesanan,
            ]);
        }
    }

    /** Pembatalan sebelum Lunas: reservasi dikembalikan, Stok Fisik tidak disentuh. */
    public function lepasReservasi(Order $pesanan): void
    {
        foreach ($this->jumlahPerVarian($pesanan) as $variantId => $jumlah) {
            $varian = Variant::whereKey($variantId)->lockForUpdate()->first();

            if ($varian === null) {
                continue;
            }

            $varian->decrement('stok_direservasi', $jumlah);

            StockMovement::create([
                'variant_id' => $varian->id,
                'tipe' => 'pembatalan',
                'jumlah_masuk' => 0,
                'jumlah_keluar' => 0,
                'stok_fisik_setelah' => $varian->stok_fisik,
                'stok_direservasi_setelah' => $varian->stok_direservasi,
                'alasan' => 'Pembatalan sebelum Lunas',
                'referensi' => 'pesanan:'.$pesanan->nomor_pesanan,
            ]);
        }
    }

    /**
     * FR-ORDR-06 #2, FR-SCM-01 #3/#5: pembatalan setelah Lunas. Stok Fisik
     * hanya bertambah bila Admin memilih "barang masih utuh". Apa pun
     * pilihannya, kartu stok tetap mencatat keputusan itu supaya angka gudang
     * dan riwayatnya bisa dipertanggungjawabkan.
     */
    public function perlakukanStokSetelahPembatalan(Order $pesanan, bool $dikembalikan): void
    {
        foreach ($this->jumlahPerVarian($pesanan) as $variantId => $jumlah) {
            $varian = Variant::whereKey($variantId)->lockForUpdate()->first();

            if ($varian === null) {
                continue;
            }

            if ($dikembalikan) {
                $varian->increment('stok_fisik', $jumlah);
            }

            StockMovement::create([
                'variant_id' => $varian->id,
                'tipe' => 'pembatalan',
                'jumlah_masuk' => $dikembalikan ? $jumlah : 0,
                'jumlah_keluar' => 0,
                'stok_fisik_setelah' => $varian->stok_fisik,
                'stok_direservasi_setelah' => $varian->stok_direservasi,
                'alasan' => $dikembalikan
                    ? 'Pembatalan setelah Lunas (stok dikembalikan)'
                    : 'Pembatalan setelah Lunas (stok tidak dikembalikan)',
                'referensi' => 'pesanan:'.$pesanan->nomor_pesanan,
            ]);
        }
    }

    /** @return array<int, int> variant_id => total quantity, digabung bila varian sama. */
    private function jumlahPerVarian(Order $pesanan): array
    {
        return $pesanan->orderItems()
            ->whereNotNull('variant_id')
            ->get()
            ->groupBy('variant_id')
            ->map(fn ($item) => (int) $item->sum('quantity'))
            ->all();
    }

    /** Pesanan berhenti di sini: reservasi dikembalikan, Stok Fisik tidak disentuh. */
    private function batalkanKarenaKedaluwarsa(Order $pesanan, string $alasan, string $catatan): void
    {
        if ($pesanan->status !== 'menunggu_pembayaran') {
            return;
        }

        // FR-ORDR-01 #4: alasan pembatalan dibaca User di detail pesanan, jadi
        // disimpan di pesanan sendiri, bukan hanya di catatan riwayat.
        $pesanan->update(['alasan_pembatalan' => $alasan]);

        $this->ubahStatus($pesanan, 'dibatalkan', $catatan);
        $this->lepasReservasi($pesanan);
    }

    private function ubahStatus(Order $pesanan, string $baru, string $catatan = self::CATATAN_GATEWAY): void
    {
        // FR-ORDR-01 #2: perubahan status sistem tetap masuk riwayat, dengan
        // `diubah_oleh` kosong karena bukan tindakan Admin maupun User.
        OrderStatusHistory::create([
            'order_id' => $pesanan->id,
            'status_lama' => $pesanan->status,
            'status_baru' => $baru,
            'diubah_oleh' => null,
            'catatan' => $catatan,
        ]);

        $pesanan->update(['status' => $baru]);
    }
}
