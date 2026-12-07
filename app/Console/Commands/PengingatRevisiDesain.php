<?php

namespace App\Console\Commands;

use App\Models\Design;
use App\Services\Sistem\KabarPengingat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * FR-SYS-01 #3 + FR-CDSN-05 #9: pesanan "Menunggu Revisi Desain" yang tersisa
 * satu hari kalender dikirimi pengingat berisi sisa waktu dan tautan editor.
 */
class PengingatRevisiDesain extends Command
{
    protected $signature = 'desain:pengingat-revisi';

    protected $description = 'Mengingatkan User bahwa masa revisi desain tinggal satu hari kalender';

    public function handle(KabarPengingat $kabar): int
    {
        $jumlah = 0;

        Design::query()
            ->where('status', 'perlu_revisi')
            ->whereNotNull('batas_revisi_pada')
            ->where('batas_revisi_pada', '>', now())
            ->where('batas_revisi_pada', '<=', now()->addDay())
            ->whereNull('pengingat_revisi_pada')
            ->whereHas('orderItems.order', fn ($query) => $query->where('status', 'menunggu_revisi_desain'))
            ->with(['template', 'user', 'orderItems.order'])
            ->orderBy('id')
            ->chunkById(100, function ($daftar) use ($kabar, &$jumlah) {
                foreach ($daftar as $desain) {
                    try {
                        $this->kirim($desain, $kabar);
                        $jumlah++;
                    } catch (Throwable $e) {
                        // FR-SYS-01 #8: penanda belum ditulis, jadi siklus
                        // berikutnya mencoba lagi tanpa status ganda.
                        Log::error('Gagal mengirim pengingat revisi desain', [
                            'design_id' => $desain->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("{$jumlah} pengingat masa revisi desain dikirim.");

        return self::SUCCESS;
    }

    private function kirim(Design $desain, KabarPengingat $kabar): void
    {
        $pesanan = $desain->orderItems->first()?->order;

        if ($pesanan === null || $desain->user === null) {
            return;
        }

        $sisaJam = max(1, (int) ceil(now()->diffInMinutes($desain->batas_revisi_pada) / 60));

        $pesan = 'Masa revisi desain untuk pesanan '.$pesanan->nomor_pesanan
            .' tersisa '.$sisaJam.' jam.';

        $produkId = $desain->template?->product_id;

        if ($produkId !== null) {
            $pesan .= ' Buka editor untuk mengirim ulang: '.route('desain.editor', $produkId);
        }

        $kabar->kirim($desain->user, 'Pengingat masa revisi desain', $pesan, 'pengingat_revisi_desain');

        $desain->forceFill(['pengingat_revisi_pada' => now()])->save();
    }
}
