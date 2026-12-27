<?php

namespace App\Http\Controllers\Desain;

use App\Http\Controllers\Controller;
use App\Models\Design;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Desain\KabarValidasiDesain;
use App\Services\Pembayaran\KabarPembayaran;
use App\Support\GambarPublik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * FR-CDSN-05 #2/#3/#5, UC-18: antrean validasi desain untuk Admin Ecommerce.
 * #2/#3/#7 sudah menyentuh pesanan; #10 kini ditandai di daftar lewat
 * `terlambat_divalidasi` (FR-SYS-01 #4).
 */
class ValidasiDesainController extends Controller
{
    public function __construct(
        private readonly KabarPembayaran $kabar,
        private readonly KabarValidasiDesain $kabarDesain,
    ) {}

    private const PESAN_TIDAK_DITEMUKAN = 'Desain tidak ditemukan';

    private const PESAN_BUKAN_ANTREAN = 'Desain ini tidak sedang menunggu validasi';

    private const STATUS_ANTREAN = 'menunggu_validasi';

    /** FR-CDSN-05 #3: batas revisi 3 hari kalender per putaran. */
    private const HARI_REVISI = 3;

    /** FR-CDSN-05 #10: "lebih dari 2 hari kerja" (Senin-Jumat, tanpa libur nasional). */
    private const BATAS_HARI_KERJA = 2;

    /** FR-CDSN-05 #1: antrean validasi, yang paling lama menunggu di atas. */
    public function daftar(Request $request): JsonResponse|View
    {
        if ($request->expectsJson()) {
            $data = Design::query()
                ->where('status', self::STATUS_ANTREAN)
                ->with(['user:id,name', 'template:id,nama'])
                ->orderByRaw('coalesce(diajukan_pada, updated_at)')
                ->orderBy('id')
                ->get()
                ->map(fn (Design $desain) => $this->ringkas($desain));

            return response()->json(['data' => $data]);
        }

        $daftar = Design::query()
            ->where('status', self::STATUS_ANTREAN)
            ->with(['user:id,name', 'template.product:id,nama', 'variant.product:id,nama'])
            ->orderByRaw('coalesce(diajukan_pada, updated_at)')
            ->orderBy('id')
            ->get()
            ->map(function (Design $desain): array {
                $diajukan = $desain->diajukan_pada ?? $desain->updated_at ?? now();
                $sekarang = now();

                return [
                    'id' => $desain->id,
                    'user_nama' => $desain->user?->name ?? '-',
                    'produk_nama' => $desain->template?->product?->nama
                        ?? $desain->variant?->product?->nama
                        ?? $desain->template?->nama
                        ?? '-',
                    'preview_gambar' => GambarPublik::url($desain->preview_gambar),
                    'waktu_submit' => $diajukan->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                    'hari_menunggu' => max(
                        0,
                        (int) $diajukan->copy()->startOfDay()->diffInDays($sekarang->copy()->startOfDay()),
                    ),
                    'terlambat' => $this->terlambatDivalidasi($desain),
                ];
            });

        return view('admin.validasi.index', compact('daftar'));
    }

    /** FR-CDSN-05 #5: detail desain beserta riwayat validasinya. */
    public function tampil(Request $request, int $id): JsonResponse|View|Response
    {
        $desain = Design::query()
            ->with([
                'user:id,name',
                'template.product:id,nama',
                'variant.product:id,nama',
                'orderItems' => fn ($query) => $query->orderBy('id'),
                'orderItems.order:id,status,nomor_pesanan',
                'revisions.validator:id,name',
            ])
            ->find($id);

        if ($desain === null) {
            if (! $request->expectsJson()) {
                abort(404, self::PESAN_TIDAK_DITEMUKAN);
            }

            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->ringkas($desain, denganData: true, denganRiwayat: true)]);
        }

        return view('admin.validasi.show', $this->dataDetail($desain));
    }

    /** FR-CDSN-05 #2: "Setujui" — desain boleh lanjut ke pembayaran. */
    public function setujui(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $desain = Design::find($id);

        if ($desain === null) {
            if (! $request->expectsJson()) {
                abort(404, self::PESAN_TIDAK_DITEMUKAN);
            }

            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        if ($desain->status !== self::STATUS_ANTREAN) {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('validasi.show', $desain->id)
                    ->with('error', self::PESAN_BUKAN_ANTREAN);
            }

            return response()->json(['message' => self::PESAN_BUKAN_ANTREAN], 422);
        }

        $orderId = OrderItem::orderIdUntukDesain($desain->id);

        DB::transaction(function () use ($desain, $request, $orderId) {
            // Catatan dan batas revisi lama tidak berlaku lagi setelah disetujui,
            // tetapi tetap tersimpan di riwayat.
            $desain->update([
                'status' => 'disetujui',
                'catatan_revisi' => null,
                'batas_revisi_pada' => null,
            ]);

            $this->catatRiwayat($desain, 'disetujui', null, $request->user()->id);

            // FR-CDSN-05 #2 + srs.md:822: order custom terbuka 24 jam sejak disetujui.
            if ($orderId !== null) {
                Order::query()
                    ->whereKey($orderId)
                    ->where('status', 'menunggu_validasi')
                    ->update([
                        'status' => 'menunggu_pembayaran',
                        'kadaluwarsa_pada' => now()->addDay(),
                    ]);
            }
        });

        // FR-PAYM-02 #1: kabar dikirim setelah commit, hanya bila order benar
        // dibuka pada giliran ini.
        if ($orderId !== null) {
            $pesanan = Order::find($orderId);

            if ($pesanan !== null && $pesanan->status === 'menunggu_pembayaran') {
                $this->kabar->kirimLinkPembayaran($pesanan);
            }
        }

        if (! $request->expectsJson()) {
            return redirect()
                ->route('validasi.index')
                ->with('success', 'Desain disetujui');
        }

        return response()->json([
            'message' => 'Desain disetujui',
            'data' => $this->ringkas($desain->fresh(['user:id,name', 'template'])),
        ]);
    }

    /** FR-CDSN-05 #3: "Minta Revisi" — catatan wajib, batas 3 hari kalender. */
    public function revisi(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $desain = Design::find($id);

        if ($desain === null) {
            if (! $request->expectsJson()) {
                abort(404, self::PESAN_TIDAK_DITEMUKAN);
            }

            return response()->json(['message' => self::PESAN_TIDAK_DITEMUKAN], 404);
        }

        if ($desain->status !== self::STATUS_ANTREAN) {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('validasi.show', $desain->id)
                    ->with('error', self::PESAN_BUKAN_ANTREAN);
            }

            return response()->json(['message' => self::PESAN_BUKAN_ANTREAN], 422);
        }

        $aturan = ['catatan_revisi' => ['required', 'string', 'max:2000']];
        $pesan = [
            'catatan_revisi.required' => 'Catatan revisi wajib diisi',
            'catatan_revisi.max' => 'Catatan revisi terlalu panjang',
        ];

        if ($request->expectsJson()) {
            $data = $request->validate($aturan, $pesan);
        } else {
            $validator = Validator::make($request->all(), $aturan, $pesan);

            if ($validator->fails()) {
                return redirect()
                    ->route('validasi.show', $desain->id)
                    ->withErrors($validator)
                    ->withInput();
            }

            $data = $validator->validated();
        }

        $catatan = trim($data['catatan_revisi']);

        if ($catatan === '') {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('validasi.show', $desain->id)
                    ->withErrors(['catatan_revisi' => 'Catatan revisi wajib diisi'])
                    ->withInput();
            }

            return response()->json([
                'message' => 'Catatan revisi wajib diisi',
                'errors' => ['catatan_revisi' => ['Catatan revisi wajib diisi']],
            ], 422);
        }

        DB::transaction(function () use ($desain, $request, $catatan) {
            $desain->update([
                'status' => 'perlu_revisi',
                'catatan_revisi' => $catatan,
                'batas_revisi_pada' => now()->addDays(self::HARI_REVISI),
                'pengingat_revisi_pada' => null,
            ]);

            $this->catatRiwayat($desain, 'perlu_revisi', $catatan, $request->user()->id);

            // FR-CDSN-05 #3: pesanan ikut masuk antrean revisi, tanpa batas bayar.
            $orderId = OrderItem::orderIdUntukDesain($desain->id);

            if ($orderId !== null) {
                Order::query()
                    ->whereKey($orderId)
                    ->where('status', 'menunggu_validasi')
                    ->update(['status' => 'menunggu_revisi_desain']);
            }
        });

        // FR-CDSN-05 #7: kabar dikirim setelah revisi tersimpan.
        $this->kabarDesain->kirimRevisi($desain, $catatan);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('validasi.index')
                ->with('success', 'Permintaan revisi dikirim');
        }

        return response()->json([
            'message' => 'Permintaan revisi dikirim',
            'data' => $this->ringkas($desain->fresh(['user:id,name', 'template'])),
        ]);
    }

    /**
     * FR-CDSN-05 #5: satu baris per keputusan, berisi versi dan salinan desain
     * yang dinilai Admin supaya riwayat tetap terbaca walau desain berubah.
     */
    private function catatRiwayat(Design $desain, string $status, ?string $catatan, int $adminId): void
    {
        DesignRevision::create([
            'design_id' => $desain->id,
            'versi' => $desain->versi,
            'data_desain' => $desain->data_desain,
            'preview_gambar' => $desain->preview_gambar,
            'status' => $status,
            'catatan_revisi' => $catatan,
            'divalidasi_oleh' => $adminId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkas(Design $desain, bool $denganData = false, bool $denganRiwayat = false): array
    {
        $ringkas = [
            'id' => $desain->id,
            'status' => $desain->status,
            'versi' => $desain->versi,
            'catatan_revisi' => $desain->catatan_revisi,
            'batas_revisi_pada' => $desain->batas_revisi_pada?->toIso8601String(),
            'diajukan_pada' => ($desain->diajukan_pada ?? $desain->updated_at)?->toIso8601String(),
            // FR-CDSN-05 #10 + FR-SYS-01 #4: penanda, bukan status Lampiran A.
            'terlambat_divalidasi' => $this->terlambatDivalidasi($desain),
            'preview_gambar' => $desain->preview_gambar === null
                ? null
                : GambarPublik::url($desain->preview_gambar),
            'user' => $desain->user === null ? null : [
                'id' => $desain->user->id,
                'name' => $desain->user->name,
            ],
            'template' => $desain->template === null ? null : [
                'id' => $desain->template->id,
                'nama' => $desain->template->nama,
            ],
        ];

        if ($denganData) {
            $data = $desain->data_desain;

            if (is_array($data) && isset($data['elemen'])) {
                foreach ($data['elemen'] as $indeks => $item) {
                    if (($item['tipe'] ?? null) === 'gambar' && isset($item['berkas'])) {
                        $data['elemen'][$indeks]['url'] = GambarPublik::url($item['berkas']);
                    }
                }
            }

            $ringkas['data_desain'] = $data;
        }

        if ($denganRiwayat) {
            $ringkas['riwayat'] = $this->riwayat($desain);
        }

        return $ringkas;
    }

    /**
     * Data tampilan halaman detail validasi (S-ADM-E-03 2/6).
     *
     * @return array<string, mixed>
     */
    private function dataDetail(Design $desain): array
    {
        $variasi = collect([
            $desain->variant?->ukuran,
            $desain->variant?->warna,
            $desain->variant?->ketebalan,
        ])->filter(fn ($nilai) => filled($nilai))->implode(' / ');

        $template = $desain->template;
        $produk = $template?->product ?? $desain->variant?->product;
        $diajukan = $desain->diajukan_pada ?? $desain->updated_at;
        $itemPesanan = $desain->orderItems->first();

        $riwayat = $desain->revisions
            ->sortBy('id')
            ->map(fn (DesignRevision $revisi) => [
                'id' => $revisi->id,
                'tanggal' => $revisi->created_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                'versi' => $revisi->versi,
                'status' => $revisi->status,
                'catatan_revisi' => $revisi->catatan_revisi,
                'admin_nama' => $revisi->validator?->name ?? '-',
            ])
            ->values();

        return [
            'detail' => [
                'id' => $desain->id,
                'status' => $desain->status,
                'terlambat' => $this->terlambatDivalidasi($desain),
                'produk_nama' => $produk?->nama ?? $template?->nama ?? '-',
                'varian_label' => $variasi !== '' ? $variasi : ($desain->variant?->sku ?? '-'),
                'varian_sku' => $desain->variant?->sku,
                'jumlah' => $itemPesanan?->quantity,
                'user_nama' => $desain->user?->name ?? '-',
                'waktu_submit' => $diajukan?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                'versi' => $desain->versi,
                'bisa_memutuskan' => $desain->status === self::STATUS_ANTREAN,
                // S-ADM-E-03 + FR-ORDR-03 #4: editor Admin hanya sebelum Sedang Dicetak.
                'bisa_edit' => $itemPesanan?->order?->desainBisaDiubah() ?? false,
            ],
            'riwayat' => $riwayat,
            'viewer' => [
                'kanvas' => [
                    'lebar' => max(1, (int) ($template?->lebar_kanvas ?? 800)),
                    'tinggi' => max(1, (int) ($template?->tinggi_kanvas ?? 600)),
                ],
                'template' => $template === null ? null : [
                    'nama' => $template->nama,
                    'file_url' => GambarPublik::url($template->file),
                ],
                'elemen' => $this->elemenUntukViewer($desain),
                'preview_gambar' => $desain->preview_gambar === null
                    ? null
                    : GambarPublik::url($desain->preview_gambar),
            ],
        ];
    }

    /**
     * Elemen diurutkan menurut `z` dan URL gambar dilengkapi untuk viewer admin.
     *
     * @return array<int, array<string, mixed>>
     */
    private function elemenUntukViewer(Design $desain): array
    {
        $elemen = $desain->data_desain['elemen'] ?? [];

        if (! is_array($elemen)) {
            return [];
        }

        usort($elemen, fn (array $a, array $b) => ($a['z'] ?? 0) <=> ($b['z'] ?? 0));

        foreach ($elemen as $indeks => $item) {
            if (($item['tipe'] ?? null) === 'gambar' && isset($item['berkas'])) {
                $elemen[$indeks]['url'] = GambarPublik::url($item['berkas']);
            }
        }

        return $elemen;
    }

    /**
     * FR-CDSN-05 #10: dihitung dari `diajukan_pada`, bukan `updated_at`, supaya
     * penulisan penanda pengingat tidak menghapus status terlambatnya.
     */
    private function terlambatDivalidasi(Design $desain): bool
    {
        if ($desain->status !== self::STATUS_ANTREAN || $desain->diajukan_pada === null) {
            return false;
        }

        return now()->gt($desain->diajukan_pada->copy()->addWeekdays(self::BATAS_HARI_KERJA));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function riwayat(Design $desain): array
    {
        return $desain->revisions
            ->sortBy('id')
            ->map(fn (DesignRevision $revisi) => [
                'id' => $revisi->id,
                'versi' => $revisi->versi,
                'status' => $revisi->status,
                'catatan_revisi' => $revisi->catatan_revisi,
                'tanggal' => $revisi->created_at?->toIso8601String(),
                'divalidasi_oleh' => $revisi->validator === null ? null : [
                    'id' => $revisi->validator->id,
                    'name' => $revisi->validator->name,
                ],
            ])
            ->values()
            ->all();
    }
}
