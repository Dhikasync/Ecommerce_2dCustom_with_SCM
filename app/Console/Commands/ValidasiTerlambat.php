<?php

namespace App\Console\Commands;

use App\Models\Auth\User;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Sistem\KabarPengingat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * FR-SYS-01 #4 + FR-CDSN-05 #10: desain "Menunggu Validasi" lebih dari dua
 * hari kerja (Senin-Jumat, tanpa libur nasional) ditandai terlambat dan
 * dikabarkan ke Admin Ecommerce serta User, tanpa membatalkan pesanan.
 */
class ValidasiTerlambat extends Command
{
    protected $signature = 'desain:validasi-terlambat';

    protected $description = 'Mengingatkan Admin Ecommerce dan User saat validasi desain lewat dua hari kerja';

    /** Batas hari kerja sebelum validasi dianggap terlambat. */
    private const BATAS_HARI_KERJA = 2;

    public function handle(KabarPengingat $kabar): int
    {
        $jumlah = 0;

        Design::query()
            ->where('status', 'menunggu_validasi')
            ->whereNotNull('diajukan_pada')
            ->whereNull('pengingat_terlambat_pada')
            ->with('user')
            ->orderBy('id')
            ->chunkById(100, function ($daftar) use ($kabar, &$jumlah) {
                foreach ($daftar as $desain) {
                    if (! $this->terlambat($desain)) {
                        continue;
                    }

                    try {
                        $this->kirim($desain, $kabar);
                        $jumlah++;
                    } catch (Throwable $e) {
                        // FR-SYS-01 #8: penanda belum ditulis, siklus berikutnya mengulang.
                        Log::error('Gagal mengirim pengingat validasi terlambat', [
                            'design_id' => $desain->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("{$jumlah} desain terlambat divalidasi dikabarkan.");

        return self::SUCCESS;
    }

    /** "Lebih dari 2 hari kerja": akhir pekan dilewati, libur nasional tidak dihitung. */
    private function terlambat(Design $desain): bool
    {
        return now()->gt($desain->diajukan_pada->copy()->addWeekdays(self::BATAS_HARI_KERJA));
    }

    private function kirim(Design $desain, KabarPengingat $kabar): void
    {
        $orderId = OrderItem::orderIdUntukDesain($desain->id);
        $pesanan = $orderId === null ? null : Order::find($orderId);
        $label = $pesanan === null ? 'Desain #'.$desain->id : 'Pesanan '.$pesanan->nomor_pesanan;

        $admin = User::query()
            ->where('role', 'admin_ecommerce')
            ->where('is_aktif', true)
            ->get();

        foreach ($admin as $penerima) {
            $kabar->kirim(
                $penerima,
                'Validasi desain terlambat',
                $label.' sudah menunggu validasi lebih dari 2 hari kerja.',
                'validasi_terlambat',
            );
        }

        if ($desain->user !== null) {
            $kabar->kirim(
                $desain->user,
                'Desain masih ditinjau',
                'Desain Anda untuk '.$label.' masih ditinjau Admin. Anda tetap dapat membatalkan pesanan.',
                'desain_masih_ditinjau',
            );
        }

        $desain->forceFill(['pengingat_terlambat_pada' => now()])->save();
    }
}
