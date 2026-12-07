<?php

namespace App\Console\Commands;

use App\Models\Auth\User;
use App\Models\Produk\Variant;
use App\Services\Scm\KabarStok;
use App\Services\Sistem\KabarPengingat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * FR-SYS-01 #6 + FR-SCM-02 #4: pengingat stok menipis berulang setiap 24 jam,
 * dilewati bila sudah ada PO aktif untuk varian tersebut.
 */
class PengingatStokMenipis extends Command
{
    protected $signature = 'stok:pengingat-menipis';

    protected $description = 'Mengingatkan Admin SCM bahwa stok varian masih menipis';

    /** Durasi pengingat berulang; dokumen hanya menyebut "durasi tertentu". */
    private const JEDA_JAM = 24;

    public function handle(KabarStok $status, KabarPengingat $kabar): int
    {
        $jumlah = 0;

        $penerima = User::query()
            ->where('role', 'admin_scm')
            ->where('is_aktif', true)
            ->get();

        Variant::query()
            ->with('product')
            ->orderBy('id')
            ->chunkById(100, function ($daftar) use ($status, $kabar, $penerima, &$jumlah) {
                foreach ($daftar as $varian) {
                    $kondisi = $status->status($varian->stok_tersedia, $varian->stok_minimum);

                    if ($kondisi === KabarStok::AMAN || $status->adaPoAktif($varian)) {
                        continue;
                    }

                    if ($varian->pengingat_stok_pada !== null
                        && $varian->pengingat_stok_pada->gt(now()->subHours(self::JEDA_JAM))) {
                        continue;
                    }

                    try {
                        $this->kirim($varian, $kondisi, $status->label($varian), $kabar, $penerima);
                        $jumlah++;
                    } catch (Throwable $e) {
                        // FR-SYS-01 #8: penanda belum ditulis, siklus berikutnya mengulang.
                        Log::error('Gagal mengirim pengingat stok menipis', [
                            'variant_id' => $varian->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("{$jumlah} pengingat stok menipis dikirim.");

        return self::SUCCESS;
    }

    private function kirim(Variant $varian, string $kondisi, string $label, KabarPengingat $kabar, $penerima): void
    {
        $habis = $kondisi === KabarStok::HABIS;
        $judul = $habis ? 'Pengingat stok habis' : 'Pengingat stok menipis';
        $pesan = 'Stok '.$label.' '.($habis ? 'habis' : 'menipis')
            .' (sisa '.$varian->stok_tersedia.')';

        foreach ($penerima as $admin) {
            $kabar->kirim($admin, $judul, $pesan, $habis ? 'pengingat_stok_habis' : 'pengingat_stok_menipis');
        }

        $varian->forceFill(['pengingat_stok_pada' => now()])->save();
    }
}
