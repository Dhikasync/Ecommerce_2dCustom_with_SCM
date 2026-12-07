<?php

namespace App\Services\Checkout;

use App\Models\Auth\User;
use App\Models\Voucher;
use App\Support\PemakaianVoucher;

/**
 * FR-CKOT-02 #1-#3/#5 (user-story.md:475-479), UC-29: validasi kode voucher dan
 * perhitungan potongan. Dipakai endpoint "Pakai" dan pembentukan pesanan, supaya
 * angka yang ditampilkan sama dengan angka yang disimpan.
 */
class VoucherDiskon
{
    /** Pesan persis FR-CKOT-02 #2. */
    public const PESAN_TIDAK_VALID = 'Kode voucher tidak valid atau sudah kedaluwarsa';

    /** Pesan persis FR-CKOT-02 #3. */
    public const PESAN_SUDAH_DIPAKAI = 'Voucher sudah pernah digunakan';

    /** Pesan persis FR-CKOT-02 #5. */
    public const PESAN_KUOTA_HABIS = 'Kuota voucher sudah habis';

    /**
     * @return array{berhasil: bool, pesan: ?string, voucher: ?Voucher, diskon: int}
     */
    public function nilai(string $kode, int $subtotal, User $user, bool $kunci = false): array
    {
        $query = Voucher::query()->where('kode', trim($kode));

        // NFR-PRF-05: saat pesanan dibentuk, baris voucher dikunci agar dua
        // checkout bersamaan tidak memakai kuota terakhir dua kali.
        if ($kunci) {
            $query->lockForUpdate();
        }

        $voucher = $query->first();

        if ($voucher === null || ! $voucher->is_aktif) {
            return $this->gagal(self::PESAN_TIDAK_VALID);
        }

        // Periode berlaku inklusif: tanggal mulai dan tanggal berakhir ikut sah.
        $hariIni = now()->toDateString();

        if ($voucher->tanggal_mulai->toDateString() > $hariIni
            || $voucher->tanggal_berakhir->toDateString() < $hariIni) {
            return $this->gagal(self::PESAN_TIDAK_VALID);
        }

        // AC #2: "tidak memenuhi syarat" memakai pesan yang sama dengan kode salah.
        if ($subtotal < $voucher->minimal_belanja) {
            return $this->gagal(self::PESAN_TIDAK_VALID);
        }

        if (PemakaianVoucher::jumlah($voucher->id, $user->id) >= $voucher->batas_pemakaian_per_user) {
            return $this->gagal(self::PESAN_SUDAH_DIPAKAI);
        }

        if (PemakaianVoucher::jumlah($voucher->id) >= $voucher->kuota_total) {
            return $this->gagal(self::PESAN_KUOTA_HABIS);
        }

        return [
            'berhasil' => true,
            'pesan' => null,
            'voucher' => $voucher,
            'diskon' => $this->hitung($voucher, $subtotal),
        ];
    }

    /**
     * Nominal dipotong apa adanya; persentase dibatasi `batas_maksimal_potongan`.
     * Potongan tidak pernah melebihi nilai barang, sehingga total tidak negatif.
     */
    private function hitung(Voucher $voucher, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        if ($voucher->jenis_potongan === 'persentase') {
            $diskon = intdiv($subtotal * $voucher->nilai_potongan, 100);

            if ($voucher->batas_maksimal_potongan !== null) {
                $diskon = min($diskon, $voucher->batas_maksimal_potongan);
            }
        } else {
            $diskon = $voucher->nilai_potongan;
        }

        return max(0, min($diskon, $subtotal));
    }

    /**
     * @return array{berhasil: false, pesan: string, voucher: null, diskon: 0}
     */
    private function gagal(string $pesan): array
    {
        return ['berhasil' => false, 'pesan' => $pesan, 'voucher' => null, 'diskon' => 0];
    }
}
