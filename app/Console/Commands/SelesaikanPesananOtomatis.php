<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\Pesanan\KabarStatusPesanan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * FR-SYS-01 #5 + FR-ORDR-04 #4: pesanan "Dikirim" yang lewat 3 hari kalender
 * sejak `dikirim_pada` tanpa konfirmasi User diselesaikan otomatis, lalu
 * menjadi eligible untuk ulasan (FR-ORDR-05).
 */
class SelesaikanPesananOtomatis extends Command
{
    protected $signature = 'orders:selesai-otomatis';

    protected $description = 'Menyelesaikan pesanan yang tiga hari kalender sejak pengiriman tanpa konfirmasi User';

    public function handle(KabarStatusPesanan $kabar): int
    {
        $jumlah = 0;

        Order::query()
            ->where('status', 'dikirim')
            ->whereNotNull('dikirim_pada')
            ->where('dikirim_pada', '<=', now()->subDays(3))
            ->orderBy('id')
            ->chunkById(100, function ($daftar) use ($kabar, &$jumlah) {
                foreach ($daftar as $pesanan) {
                    // FR-SYS-01 #8: kegagalan satu pesanan dicatat dan dilewati.
                    try {
                        if (! $this->selesaikan($pesanan)) {
                            continue;
                        }

                        $jumlah++;

                        // Kabar dikirim setelah transaksi commit, dan hanya untuk
                        // pesanan yang benar-benar berubah pada giliran ini.
                        $kabar->kirim(
                            $pesanan->refresh(),
                            'Pesanan selesai',
                            'Pesanan '.$pesanan->nomor_pesanan.' telah selesai. Terima kasih sudah berbelanja.',
                        );
                    } catch (Throwable $e) {
                        Log::error('Gagal menyelesaikan pesanan otomatis', [
                            'order_id' => $pesanan->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("{$jumlah} pesanan diselesaikan otomatis setelah 3 hari kalender.");

        return self::SUCCESS;
    }

    /**
     * FR-SYS-01 #7: status dibaca ulang di dalam transaksi. Bila User sudah
     * menekan "Pesanan Diterima" lebih dulu, baris ini tidak mengubah apa pun.
     */
    private function selesaikan(Order $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan) {
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== 'dikirim') {
                return false;
            }

            OrderStatusHistory::create([
                'order_id' => $segar->id,
                'status_lama' => 'dikirim',
                'status_baru' => 'selesai',
                'diubah_oleh' => null,
                'catatan' => 'Konfirmasi otomatis setelah 3 hari kalender (FR-SYS-01 #5)',
            ]);

            $segar->update([
                'status' => 'selesai',
                'selesai_pada' => now(),
            ]);

            return true;
        });
    }
}
