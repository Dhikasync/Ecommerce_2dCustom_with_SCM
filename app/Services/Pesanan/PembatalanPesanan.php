<?php

namespace App\Services\Pesanan;

use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\Pembayaran\Midtrans;
use App\Services\Pembayaran\SinkronPembayaran;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * FR-ORDR-02 #1-#4 (user-story.md:573-585), aturan bisnis srs.md:1020.
 * Sebelum Lunas User membatalkan sendiri; setelah Lunas hanya boleh mengajukan
 * permohonan. Dikirim/Selesai tidak punya jalan pembatalan sama sekali.
 */
class PembatalanPesanan
{
    /** srs.md:729: satu pesan untuk Siap Kirim maupun Dikirim. */
    public const PESAN_TAHAN_PENGIRIMAN = 'Selesaikan permohonan pembatalan terlebih dahulu';

    public const PESAN_SUDAH_DIKIRIM = 'Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan';

    public const PESAN_SUDAH_DIBAYAR = 'Pesanan sudah dibayar, ajukan permohonan pembatalan';

    public const PESAN_BELUM_DIBAYAR = 'Pesanan belum dibayar, gunakan pembatalan pesanan';

    public const PESAN_PERMOHONAN_GANDA = 'Permohonan pembatalan Anda sedang diproses';

    public const PESAN_TIDAK_BISA = 'Pesanan tidak dapat dibatalkan pada tahap ini';

    /** AC #1: tahap sebelum Lunas, pembatalan mandiri. */
    private const SEBELUM_LUNAS = ['menunggu_validasi', 'menunggu_revisi_desain', 'menunggu_pembayaran'];

    /** AC #2: sudah Lunas tetapi belum diserahkan ke kurir, hanya permohonan. */
    private const SEBELUM_KIRIM = ['diproses', 'sedang_dicetak', 'siap_kirim'];

    private const SUDAH_DIKIRIM = ['dikirim', 'selesai'];

    public function __construct(
        private readonly SinkronPembayaran $sinkron,
        private readonly Midtrans $midtrans,
        private readonly KabarStatusPesanan $kabar,
    ) {}

    /**
     * FR-ORDR-01 #2: detail pesanan memberi tahu tombol mana yang tersedia,
     * supaya User tidak menebak dari status (AC #2 dan #4).
     *
     * @return array<string, mixed>
     */
    public function ringkasan(Order $pesanan): array
    {
        $permohonan = $pesanan->cancellationRequests()
            ->orderByDesc('id')
            ->first();

        $menunggu = $permohonan?->status === 'menunggu_persetujuan';

        return [
            'bisa_batalkan' => in_array($pesanan->status, self::SEBELUM_LUNAS, true)
                && ! $this->adaPembayaranLunas($pesanan),
            'bisa_ajukan' => in_array($pesanan->status, self::SEBELUM_KIRIM, true) && ! $menunggu,
            'permohonan' => $permohonan === null ? null : [
                'id' => $permohonan->id,
                'alasan' => $permohonan->alasan,
                'status' => $permohonan->status,
                'diajukan_pada' => $permohonan->created_at?->toIso8601String(),
            ],
        ];
    }

    /** srs.md:729: selama permohonan menunggu, pengiriman ditahan. */
    public function adaPermohonanMenunggu(Order $pesanan): bool
    {
        return $pesanan->cancellationRequests()
            ->where('status', 'menunggu_persetujuan')
            ->exists();
    }

    /**
     * AC #1/#3: status Dibatalkan, reservasi dilepas, tautan bayar ditutup.
     * Tidak ada refund karena belum ada uang masuk.
     *
     * @return array{berhasil: bool, pesan: ?string, pesanan: ?Order}
     */
    public function batalkan(Order $pesanan, User $user, string $alasan): array
    {
        if ($pesanan->status === 'dibatalkan') {
            return $this->gagal('Pesanan sudah dibatalkan');
        }

        if (in_array($pesanan->status, self::SUDAH_DIKIRIM, true)) {
            return $this->gagal(self::PESAN_SUDAH_DIKIRIM);
        }

        if (in_array($pesanan->status, self::SEBELUM_KIRIM, true)) {
            return $this->gagal(self::PESAN_SUDAH_DIBAYAR);
        }

        if (! in_array($pesanan->status, self::SEBELUM_LUNAS, true)) {
            return $this->gagal(self::PESAN_TIDAK_BISA);
        }

        $segar = DB::transaction(function () use ($pesanan, $user, $alasan) {
            // FR-SYS-01 #7: baca ulang di bawah kunci, karena webhook Lunas
            // bisa datang bersamaan dengan klik "Batalkan Pesanan".
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if ($segar === null || ! in_array($segar->status, self::SEBELUM_LUNAS, true)) {
                return null;
            }

            // Uang yang sudah masuk tidak boleh dibatalkan lewat pintu ini.
            if ($this->adaPembayaranLunas($segar)) {
                return null;
            }

            // AC #1: tautan yang masih terbuka tidak dapat dibayar lagi. Baris
            // yang belum selesai ditutup sebagai kedaluwarsa (Lampiran A).
            $segar->payments()
                ->whereIn('status', ['belum_dibayar', 'gagal'])
                ->update(['status' => 'kedaluwarsa']);

            OrderStatusHistory::create([
                'order_id' => $segar->id,
                'status_lama' => $segar->status,
                'status_baru' => 'dibatalkan',
                'diubah_oleh' => $user->id,
                'catatan' => 'Dibatalkan oleh User: '.$alasan,
            ]);

            $segar->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => $alasan,
            ]);

            // AC #3: reservasi kembali ke Stok Tersedia, Stok Fisik utuh.
            $this->sinkron->lepasReservasi($segar);

            return $segar;
        });

        if ($segar === null) {
            return $this->gagal(self::PESAN_TIDAK_BISA);
        }

        // Best-effort: kalau gateway tidak dapat dihubungi, keputusan User tetap
        // sah karena SinkronPembayaran menolak menghidupkan pesanan Dibatalkan.
        $this->tutupTautanPembayaran($segar);

        $this->kabar->kirim(
            $segar,
            'Pesanan dibatalkan',
            'Pesanan '.$segar->nomor_pesanan.' dibatalkan. Alasan: '.$alasan.'. Stok yang sempat direservasi sudah dilepas.',
        );

        return ['berhasil' => true, 'pesan' => null, 'pesanan' => $segar];
    }

    /**
     * AC #2: permohonan berstatus Menunggu Persetujuan, pesanan tetap berjalan,
     * Admin Ecommerce diberi kabar.
     *
     * @return array{berhasil: bool, pesan: ?string, permohonan: ?CancellationRequest}
     */
    public function ajukan(Order $pesanan, User $user, string $alasan): array
    {
        if (in_array($pesanan->status, self::SUDAH_DIKIRIM, true)) {
            return $this->gagalAjukan(self::PESAN_SUDAH_DIKIRIM);
        }

        if (in_array($pesanan->status, self::SEBELUM_LUNAS, true)) {
            return $this->gagalAjukan(self::PESAN_BELUM_DIBAYAR);
        }

        if (! in_array($pesanan->status, self::SEBELUM_KIRIM, true)) {
            return $this->gagalAjukan(self::PESAN_TIDAK_BISA);
        }

        $permohonan = DB::transaction(function () use ($pesanan, $user, $alasan) {
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if ($segar === null || ! in_array($segar->status, self::SEBELUM_KIRIM, true)) {
                return null;
            }

            // FR-ORDR-06 #6: satu pesanan hanya punya satu permohonan yang
            // sedang ditinjau (dijaga juga oleh index parsial di DB).
            if ($this->adaPermohonanMenunggu($segar)) {
                return null;
            }

            return CancellationRequest::create([
                'order_id' => $segar->id,
                'user_id' => $user->id,
                'alasan' => $alasan,
                'status' => 'menunggu_persetujuan',
            ]);
        });

        if ($permohonan === null) {
            return $this->gagalAjukan(self::PESAN_PERMOHONAN_GANDA);
        }

        $this->kabar->kirimKeAdminEcommerce(
            'Permohonan pembatalan baru',
            'Pesanan '.$pesanan->nomor_pesanan.' diajukan pembatalan oleh '.$user->name.': '.$alasan,
            'permohonan_pembatalan',
        );

        return ['berhasil' => true, 'pesan' => null, 'permohonan' => $permohonan];
    }

    private function adaPembayaranLunas(Order $pesanan): bool
    {
        return $pesanan->payments()->where('status', 'lunas')->exists();
    }

    private function tutupTautanPembayaran(Order $pesanan): void
    {
        if (! $pesanan->payments()->whereNotNull('snap_token')->exists()) {
            return;
        }

        try {
            $this->midtrans->kedaluwarsakan($pesanan->nomor_pesanan);
        } catch (Throwable $e) {
            // SI-03: gangguan gateway dicatat, tidak membatalkan keputusan User.
            report($e);
        }
    }

    /** @return array{berhasil: false, pesan: string, pesanan: null} */
    private function gagal(string $pesan): array
    {
        return ['berhasil' => false, 'pesan' => $pesan, 'pesanan' => null];
    }

    /** @return array{berhasil: false, pesan: string, permohonan: null} */
    private function gagalAjukan(string $pesan): array
    {
        return ['berhasil' => false, 'pesan' => $pesan, 'permohonan' => null];
    }
}
