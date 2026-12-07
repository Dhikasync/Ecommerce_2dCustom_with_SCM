<?php

namespace App\Services\Pesanan;

use App\Models\Auth\User;
use App\Models\CancellationRequest;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\Audit\JejakAudit;
use App\Services\Pembayaran\RefundPembayaran;
use App\Services\Pembayaran\SinkronPembayaran;
use Illuminate\Support\Facades\DB;

/**
 * FR-ORDR-06 #2-#4 (user-story.md:641-646), srs.md:731-732, UC-42:
 * keputusan Admin Ecommerce atas permohonan pembatalan pesanan yang sudah Lunas.
 *
 * Refund dijalankan lebih dulu di dalam transaksi keputusan. Bila gateway
 * menolak, tidak ada satu pun yang berubah: permohonan tetap Menunggu
 * Persetujuan, pesanan tetap berjalan, stok tidak bergerak. Admin dapat
 * mencoba lagi setelah gateway pulih.
 */
class KeputusanPembatalan
{
    public const PESAN_SUDAH_DIPUTUSKAN = 'Permohonan pembatalan sudah diputuskan';

    public const PESAN_REFUND_GAGAL = 'Refund belum dapat diproses, silakan coba lagi';

    public const PESAN_TIDAK_BISA = 'Pesanan tidak dapat dibatalkan pada tahap ini';

    /** AC #2: pesanan yang sudah diserahkan ke kurir tidak bisa dibatalkan lagi. */
    private const SUDAH_DIKIRIM = ['dikirim', 'selesai'];

    /** AC #2: tahap setelah Lunas yang masih boleh dibatalkan lewat permohonan. */
    private const SEBELUM_KIRIM = ['diproses', 'sedang_dicetak', 'siap_kirim'];

    public function __construct(
        private readonly RefundPembayaran $refund,
        private readonly SinkronPembayaran $sinkron,
        private readonly KabarStatusPesanan $kabar,
        private readonly JejakAudit $jejakAudit,
    ) {}

    /**
     * AC #2: permohonan Disetujui, pesanan Dibatalkan, stok diperlakukan sesuai
     * pilihan Admin, refund penuh diproses, dan User dikabari.
     *
     * @return array{berhasil: bool, pesan: ?string, galat_gateway: bool, permohonan: ?CancellationRequest, pesanan: ?Order}
     */
    public function setujui(CancellationRequest $permohonan, User $admin, bool $stokDikembalikan): array
    {
        $hasil = DB::transaction(function () use ($permohonan, $admin, $stokDikembalikan) {
            // NFR-PRF-05 + NFR-SEC-07: baca ulang di bawah kunci supaya dua
            // Admin yang menekan Setujui bersamaan tidak memproses dua kali.
            $segar = CancellationRequest::whereKey($permohonan->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== 'menunggu_persetujuan') {
                return $this->gagal(self::PESAN_SUDAH_DIPUTUSKAN);
            }

            $pesanan = Order::whereKey($segar->order_id)->lockForUpdate()->first();

            if ($pesanan === null) {
                return $this->gagal('Pesanan tidak ditemukan');
            }

            if (in_array($pesanan->status, self::SUDAH_DIKIRIM, true)) {
                return $this->gagal(PembatalanPesanan::PESAN_SUDAH_DIKIRIM);
            }

            if ($pesanan->status === 'dibatalkan') {
                return $this->gagal('Pesanan sudah dibatalkan');
            }

            if (! in_array($pesanan->status, self::SEBELUM_KIRIM, true)) {
                return $this->gagal(self::PESAN_TIDAK_BISA);
            }

            // FR-PAYM-04 #2, AS-10: nominal yang dibayar dikembalikan penuh.
            $refund = $this->refund->proses(
                $pesanan,
                'Permohonan pembatalan disetujui: '.$segar->alasan,
            );

            if (! $refund['berhasil']) {
                // Gateway menolak sebelum ada perubahan lokal, jadi cukup
                // hentikan transaksi tanpa efek samping.
                return $this->gagal(self::PESAN_REFUND_GAGAL, galatGateway: true);
            }

            $this->sinkron->perlakukanStokSetelahPembatalan($pesanan, $stokDikembalikan);

            $statusPesananLama = $pesanan->status;
            $stokDikembalikanLama = $segar->stok_dikembalikan;

            OrderStatusHistory::create([
                'order_id' => $pesanan->id,
                'status_lama' => $pesanan->status,
                'status_baru' => 'dibatalkan',
                'diubah_oleh' => $admin->id,
                'catatan' => 'Permohonan pembatalan disetujui: '.$segar->alasan,
            ]);

            $pesanan->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => $segar->alasan,
            ]);

            $segar->update([
                'status' => 'disetujui',
                'stok_dikembalikan' => $stokDikembalikan,
                'diputuskan_oleh' => $admin->id,
            ]);

            // NFR-SEC-07: keputusan Admin atas pembatalan berjejak, termasuk
            // perlakuan stok yang dipilih.
            $this->jejakAudit->catat(
                $admin->id,
                'persetujuan_pembatalan',
                'cancellation_requests',
                $segar->id,
                [
                    'status' => 'menunggu_persetujuan',
                    'status_pesanan' => $statusPesananLama,
                    'stok_dikembalikan' => $stokDikembalikanLama,
                ],
                [
                    'status' => 'disetujui',
                    'status_pesanan' => $pesanan->status,
                    'stok_dikembalikan' => $segar->stok_dikembalikan,
                ],
            );

            return [
                'berhasil' => true,
                'pesan' => null,
                'galat_gateway' => false,
                'permohonan' => $segar,
                'pesanan' => $pesanan,
            ];
        });

        if ($hasil['berhasil']) {
            $this->kabariUserDisetujui($hasil['pesanan'], $hasil['permohonan']);
        }

        return $hasil;
    }

    /**
     * AC #3/#4: permohonan Ditolak beralasan, pesanan tetap pada tahap
     * sebelumnya, User menerima alasan.
     *
     * @return array{berhasil: bool, pesan: ?string, galat_gateway: bool, permohonan: ?CancellationRequest, pesanan: ?Order}
     */
    public function tolak(CancellationRequest $permohonan, User $admin, string $alasan): array
    {
        $hasil = DB::transaction(function () use ($permohonan, $admin, $alasan) {
            $segar = CancellationRequest::whereKey($permohonan->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== 'menunggu_persetujuan') {
                return $this->gagal(self::PESAN_SUDAH_DIPUTUSKAN);
            }

            // AC #3: pesanan sengaja tidak disentuh; hanya permohonan yang
            // berubah, sehingga tahap produksinya berlanjut seperti semula.
            $segar->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
                'diputuskan_oleh' => $admin->id,
            ]);

            // NFR-SEC-07: penolakan juga keputusan sensitif Admin.
            $this->jejakAudit->catat(
                $admin->id,
                'penolakan_pembatalan',
                'cancellation_requests',
                $segar->id,
                ['status' => 'menunggu_persetujuan'],
                [
                    'status' => 'ditolak',
                    'alasan_penolakan' => $segar->alasan_penolakan,
                ],
            );

            return [
                'berhasil' => true,
                'pesan' => null,
                'galat_gateway' => false,
                'permohonan' => $segar,
                'pesanan' => $segar->order,
            ];
        });

        if ($hasil['berhasil']) {
            $this->kabariUserDitolak($hasil['pesanan'], $alasan);
        }

        return $hasil;
    }

    private function kabariUserDisetujui(Order $pesanan, CancellationRequest $permohonan): void
    {
        $pesan = 'Pesanan '.$pesanan->nomor_pesanan.' dibatalkan sesuai permohonan Anda.';

        if ($permohonan->stok_dikembalikan) {
            $pesan .= ' Stok barang dikembalikan ke gudang.';
        }

        $this->kabar->kirim($pesanan, 'Permohonan pembatalan disetujui', $pesan);
    }

    private function kabariUserDitolak(Order $pesanan, string $alasan): void
    {
        $this->kabar->kirim(
            $pesanan,
            'Permohonan pembatalan ditolak',
            'Permohonan pembatalan pesanan '.$pesanan->nomor_pesanan.' ditolak. Alasan: '
                .$alasan.'. Pesanan tetap diproses sesuai tahap sebelumnya.',
        );
    }

    /**
     * @return array{berhasil: false, pesan: string, galat_gateway: bool, permohonan: null, pesanan: null}
     */
    private function gagal(string $pesan, bool $galatGateway = false): array
    {
        return [
            'berhasil' => false,
            'pesan' => $pesan,
            'galat_gateway' => $galatGateway,
            'permohonan' => null,
            'pesanan' => null,
        ];
    }
}
