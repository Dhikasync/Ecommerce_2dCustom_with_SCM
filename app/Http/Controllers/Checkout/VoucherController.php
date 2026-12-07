<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Voucher;
use App\Support\PemakaianVoucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * FR-CKOT-03, UC-30 (user-story.md:481-497): Admin Ecommerce membuat,
 * mengubah, menonaktifkan, menghapus, dan melihat pemakaian voucher.
 */
class VoucherController extends Controller
{
    private const PESAN_TIDAK_DITEMUKAN = 'Voucher tidak ditemukan';

    private const KOLOM = [
        'kode',
        'jenis_potongan',
        'nilai_potongan',
        'batas_maksimal_potongan',
        'minimal_belanja',
        'tanggal_mulai',
        'tanggal_berakhir',
        'kuota_total',
        'batas_pemakaian_per_user',
        'is_aktif',
    ];

    /** Skenario #1/#8: daftar voucher beserta sisa kuota. */
    public function daftar(): JsonResponse
    {
        $data = Voucher::query()
            ->orderByDesc('id')
            ->get()
            ->map(fn (Voucher $voucher) => $this->ringkas($voucher))
            ->all();

        return response()->json(['data' => $data]);
    }

    /** Skenario #1/#8: detail voucher beserta daftar pemakaian. */
    public function detail(int $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if ($voucher === null) {
            return $this->tidakDitemukan();
        }

        $pemakaian = $voucher->orders()
            ->with('user:id,name')
            ->orderBy('id')
            ->get()
            ->map(fn (Order $pesanan) => [
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'user' => $pesanan->user === null ? null : [
                    'id' => $pesanan->user->id,
                    'name' => $pesanan->user->name,
                ],
                'tanggal' => $pesanan->created_at?->toIso8601String(),
                'nominal_potongan' => $pesanan->diskon_voucher,
                'status' => $pesanan->status,
            ])
            ->all();

        return response()->json(['data' => $this->ringkas($voucher) + ['pemakaian' => $pemakaian]]);
    }

    /** Skenario #1-#3: voucher baru selalu lahir berstatus Aktif. */
    public function simpan(Request $request): JsonResponse
    {
        $data = $this->validasi($request, null);

        if ($data instanceof JsonResponse) {
            return $data;
        }

        // Skenario #1: voucher baru selalu berstatus Aktif, apa pun isian kiriman.
        $data['is_aktif'] = true;

        $voucher = Voucher::create($data);

        return response()->json(['data' => $this->ringkas($voucher)], 201);
    }

    /**
     * Skenario #4/#5: perubahan berlaku untuk pemakaian berikutnya. Pesanan lama
     * menyimpan `diskon_voucher` sendiri, jadi tidak ikut berubah.
     */
    public function ubah(Request $request, int $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if ($voucher === null) {
            return $this->tidakDitemukan();
        }

        $data = $this->validasi($request, $voucher);

        if ($data instanceof JsonResponse) {
            return $data;
        }

        $voucher->update($data);

        return response()->json(['data' => $this->ringkas($voucher->refresh())]);
    }

    /** Skenario #6/#7: hanya voucher yang belum pernah dipakai boleh dihapus. */
    public function hapus(int $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if ($voucher === null) {
            return $this->tidakDitemukan();
        }

        if ($voucher->orders()->exists()) {
            return response()->json([
                'message' => 'Voucher sudah pernah dipakai, nonaktifkan saja',
            ], 422);
        }

        $voucher->delete();

        return response()->json(['message' => 'Voucher dihapus']);
    }

    /**
     * Satu jalur validasi untuk buat dan ubah. Saat mengubah, isian yang tidak
     * dikirim memakai nilai lama, sehingga penonaktifan boleh mengirim `is_aktif`
     * saja (AC #5) tanpa kehilangan syarat lainnya.
     *
     * @return array<string, mixed>|JsonResponse
     */
    private function validasi(Request $request, ?Voucher $voucher): array|JsonResponse
    {
        $gabung = array_merge(
            $voucher?->only(self::KOLOM) ?? [],
            $request->only(self::KOLOM),
        );

        $gabung['is_aktif'] ??= true;

        $validator = Validator::make($gabung, [
            'kode' => ['required', 'string', 'max:50', Rule::unique('vouchers', 'kode')->ignore($voucher?->id)],
            'jenis_potongan' => ['required', Rule::in(['nominal', 'persentase'])],
            'nilai_potongan' => ['required', 'integer', 'min:1'],
            'batas_maksimal_potongan' => ['nullable', 'integer', 'min:1'],
            'minimal_belanja' => ['required', 'integer', 'min:0'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date'],
            'kuota_total' => ['required', 'integer', 'min:1'],
            'batas_pemakaian_per_user' => ['required', 'integer', 'min:1'],
            'is_aktif' => ['required', 'boolean'],
        ], [
            'kode.required' => 'Kode voucher wajib diisi',
            'kode.unique' => 'Kode voucher sudah digunakan',
            'kode.max' => 'Kode voucher maksimal 50 karakter',
            'jenis_potongan.required' => 'Jenis potongan wajib dipilih',
            'jenis_potongan.in' => 'Jenis potongan harus nominal atau persentase',
            'nilai_potongan.required' => 'Nilai potongan wajib diisi',
            'nilai_potongan.integer' => 'Nilai potongan harus berupa angka',
            'nilai_potongan.min' => 'Nilai potongan harus lebih dari 0',
            'batas_maksimal_potongan.integer' => 'Batas maksimal potongan harus berupa angka',
            'batas_maksimal_potongan.min' => 'Batas maksimal potongan harus lebih dari 0',
            'minimal_belanja.required' => 'Minimal belanja wajib diisi',
            'minimal_belanja.integer' => 'Minimal belanja harus berupa angka',
            'minimal_belanja.min' => 'Minimal belanja tidak boleh negatif',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi',
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid',
            'tanggal_berakhir.required' => 'Tanggal berakhir wajib diisi',
            'tanggal_berakhir.date' => 'Tanggal berakhir tidak valid',
            'kuota_total.required' => 'Kuota total wajib diisi',
            'kuota_total.integer' => 'Kuota total harus berupa angka',
            'kuota_total.min' => 'Kuota total minimal 1',
            'batas_pemakaian_per_user.required' => 'Batas pemakaian per User wajib diisi',
            'batas_pemakaian_per_user.integer' => 'Batas pemakaian per User harus berupa angka',
            'batas_pemakaian_per_user.min' => 'Batas pemakaian per User minimal 1',
            'is_aktif.boolean' => 'Status voucher tidak valid',
        ]);

        if ($validator->fails()) {
            return $this->galat($validator->errors()->first(), $validator->errors()->toArray());
        }

        $data = $validator->validated();

        if ($data['jenis_potongan'] === 'persentase' && $data['nilai_potongan'] > 100) {
            return $this->galat('Persentase potongan maksimal 100', [
                'nilai_potongan' => ['Persentase potongan maksimal 100'],
            ]);
        }

        if ($data['jenis_potongan'] === 'persentase' && empty($data['batas_maksimal_potongan'])) {
            return $this->galat('Batas maksimal potongan wajib diisi', [
                'batas_maksimal_potongan' => ['Batas maksimal potongan wajib diisi'],
            ]);
        }

        // Batas maksimal hanya bermakna untuk persentase; nominal disimpan tanpa batas.
        if ($data['jenis_potongan'] === 'nominal') {
            $data['batas_maksimal_potongan'] = null;
        }

        $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $berakhir = Carbon::parse($data['tanggal_berakhir'])->startOfDay();

        if ($berakhir->lt($mulai)) {
            return $this->galat('Tanggal berakhir tidak boleh sebelum tanggal mulai', [
                'tanggal_berakhir' => ['Tanggal berakhir tidak boleh sebelum tanggal mulai'],
            ]);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function ringkas(Voucher $voucher): array
    {
        $terpakai = PemakaianVoucher::jumlah($voucher->id);

        return [
            'id' => $voucher->id,
            'kode' => $voucher->kode,
            'jenis_potongan' => $voucher->jenis_potongan,
            'nilai_potongan' => $voucher->nilai_potongan,
            'batas_maksimal_potongan' => $voucher->batas_maksimal_potongan,
            'minimal_belanja' => $voucher->minimal_belanja,
            'tanggal_mulai' => $voucher->tanggal_mulai?->toDateString(),
            'tanggal_berakhir' => $voucher->tanggal_berakhir?->toDateString(),
            'kuota_total' => $voucher->kuota_total,
            'terpakai' => $terpakai,
            'sisa_kuota' => max(0, $voucher->kuota_total - $terpakai),
            'batas_pemakaian_per_user' => $voucher->batas_pemakaian_per_user,
            'is_aktif' => (bool) $voucher->is_aktif,
        ];
    }

    private function tidakDitemukan(): JsonResponse
    {
        return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
    }

    /** @param  array<string, list<string>>  $galat */
    private function galat(string $pesan, array $galat): JsonResponse
    {
        return response()->json(['message' => $pesan, 'errors' => $galat], 422);
    }
}
