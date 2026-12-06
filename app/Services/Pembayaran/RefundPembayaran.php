<?php

namespace App\Services\Pembayaran;

use App\Exceptions\Pembayaran\MidtransException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * FR-PAYM-04 #2, AS-10: refund atas pembatalan yang disetujui, sebesar nominal
 * yang benar-benar dibayar, tanpa potongan biaya produksi.
 *
 * Kelas ini hanya mengurus uang. Perubahan status pesanan, riwayat, dan
 * perlakuan stok adalah keputusan Admin di FR-ORDR-06.
 */
class RefundPembayaran
{
    public function __construct(private readonly Midtrans $midtrans) {}

    /**
     * @return array{berhasil: bool, pesan: ?string, pembayaran: ?Payment}
     */
    public function proses(Order $pesanan, string $alasan): array
    {
        $pembayaran = $pesanan->payments()
            ->where('status', 'lunas')
            ->latest('id')
            ->first();

        if ($pembayaran === null) {
            // Refund ganda tidak boleh memanggil gateway dua kali.
            if ($pesanan->payments()->where('status', 'dikembalikan')->exists()) {
                return ['berhasil' => false, 'pesan' => 'Pembayaran sudah dikembalikan', 'pembayaran' => null];
            }

            return ['berhasil' => false, 'pesan' => 'Pembayaran Lunas tidak ditemukan', 'pembayaran' => null];
        }

        try {
            // `refund_key` tetap per pesanan, jadi permintaan berulang ke gateway
            // tidak menghasilkan pengembalian kedua.
            $this->midtrans->refund($pesanan->nomor_pesanan, $pembayaran->jumlah, $alasan);
        } catch (MidtransException $e) {
            report($e);

            return [
                'berhasil' => false,
                'pesan' => 'Refund belum dapat diproses, silakan coba lagi',
                'pembayaran' => null,
            ];
        }

        $segar = DB::transaction(function () use ($pembayaran) {
            // NFR-PRF-05: baca ulang di bawah kunci supaya dua persetujuan yang
            // datang bersamaan tidak mencatat refund dua kali.
            $segar = Payment::whereKey($pembayaran->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== 'lunas') {
                return null;
            }

            $segar->update([
                'status' => 'dikembalikan',
                'dikembalikan_pada' => now(),
                'jumlah_dikembalikan' => $segar->jumlah,
            ]);

            return $segar;
        });

        if ($segar === null) {
            return ['berhasil' => false, 'pesan' => 'Pembayaran sudah dikembalikan', 'pembayaran' => null];
        }

        return ['berhasil' => true, 'pesan' => null, 'pembayaran' => $segar];
    }
}
