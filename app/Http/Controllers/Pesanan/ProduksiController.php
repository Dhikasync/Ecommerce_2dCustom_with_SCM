<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\Pesanan\KabarStatusPesanan;
use App\Services\Pesanan\PembatalanPesanan;
use App\Support\GambarPublik;
use App\Support\LabelStatus;
use App\Support\RingkasanPesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * FR-ORDR-03 #5/#7, UC-38: Admin Ecommerce memulai produksi cetak untuk
 * pesanan custom yang sudah Diproses (desain Disetujui dan pembayaran Lunas).
 */
class ProduksiController extends Controller
{
    private const PESAN_TIDAK_VALID = 'Perubahan status tidak valid';

    private const PESAN_WORK_ORDER = 'Work order hanya tersedia untuk pesanan custom yang Diproses';

    public function __construct(
        private readonly KabarStatusPesanan $kabar,
        private readonly PembatalanPesanan $pembatalan,
    ) {}

    /** FR-ORDR-03 #1/#3: antrean produksi diurutkan menurut tenggat SLA. */
    public function daftar(Request $request): JsonResponse|View
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', 'string', Rule::in(Order::STATUS)],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'lewat_sla' => ['sometimes', 'boolean'],
            // Filter daftar terfilter yang ditautkan kartu ringkasan penjualan dashboard.
            'pembayaran' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(LabelStatus::PEMBAYARAN))],
            'dibayar_dari' => ['nullable', 'required_with:dibayar_sampai', 'date'],
            'dibayar_sampai' => ['nullable', 'required_with:dibayar_dari', 'date', 'after_or_equal:dibayar_dari'],
            'produk_id' => ['sometimes', 'nullable', 'integer', 'exists:products,id'],
        ]);

        $status = $data['status'] ?? null;
        $kataKunci = trim((string) ($data['q'] ?? ''));
        $hanyaLewatSla = $request->boolean('lewat_sla');
        $pembayaran = $data['pembayaran'] ?? null;
        $produkId = isset($data['produk_id']) ? (int) $data['produk_id'] : null;
        $dibayarDari = $data['dibayar_dari'] ?? null;
        $dibayarSampai = $data['dibayar_sampai'] ?? null;
        $adaFilterPenjualan = $pembayaran !== null || $dibayarDari !== null || $produkId !== null;

        $daftar = Order::query()
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            // Tanpa filter apa pun (menu antrean produksi) tetap hanya status produksi;
            // filter penjualan menampilkan semua status pesanan yang cocok.
            ->when(
                $status === null && ! $adaFilterPenjualan,
                fn ($query) => $query->whereIn('status', ['diproses', 'sedang_dicetak', 'siap_kirim']),
            )
            ->when($kataKunci !== '', function ($query) use ($kataKunci): void {
                $pola = '%'.mb_strtolower($kataKunci).'%';

                $query->where(function ($sub) use ($pola): void {
                    $sub->whereRaw('lower(nomor_pesanan) like ?', [$pola])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw('lower(name) like ?', [$pola]));
                });
            })
            ->with(['user:id,name', 'orderItems.design', 'orderItems.variant:id,product_id', 'latestPayment'])
            ->get();

        if ($hanyaLewatSla) {
            $daftar = $daftar
                ->filter(fn (Order $pesanan): bool => $pesanan->melewatiSla())
                ->values();
        }

        if ($pembayaran !== null || $dibayarDari !== null || $dibayarSampai !== null) {
            $dari = $dibayarDari === null ? null : Carbon::parse($dibayarDari)->startOfDay();
            $sampai = $dibayarSampai === null ? null : Carbon::parse($dibayarSampai)->endOfDay();

            $daftar = $daftar
                ->filter(function (Order $pesanan) use ($pembayaran, $dari, $sampai): bool {
                    if ($pembayaran !== null && RingkasanPesanan::statusPembayaran($pesanan) !== $pembayaran) {
                        return false;
                    }

                    if ($dari !== null && $sampai !== null) {
                        $dibayar = $pesanan->latestPayment?->dibayar_pada;

                        return $dibayar !== null && $dibayar->betweenIncluded($dari, $sampai);
                    }

                    return true;
                })
                ->values();
        }

        if ($produkId !== null) {
            $daftar = $daftar
                ->filter(fn (Order $pesanan): bool => $pesanan->orderItems->contains(
                    fn ($item): bool => (int) $item->variant?->product_id === $produkId,
                ))
                ->values();
        }

        $daftar = $daftar
            ->sortBy(fn (Order $pesanan): string => sprintf(
                '%020d-%020d',
                $this->estimasiSelesai($pesanan)?->getTimestamp() ?? PHP_INT_MAX,
                $pesanan->id,
            ))
            ->values();

        if ($request->expectsJson()) {
            $data = $daftar->map(function (Order $pesanan) {
                $sla = $pesanan->orderItems->pluck('sla_hari')->filter()->max();
                $estimasi = $this->estimasiSelesai($pesanan);

                return [
                    'id' => $pesanan->id,
                    'nomor_pesanan' => $pesanan->nomor_pesanan,
                    'status' => $pesanan->status,
                    'status_pembayaran' => RingkasanPesanan::statusPembayaran($pesanan),
                    'status_desain' => RingkasanPesanan::statusDesain($pesanan),
                    'alamat' => [
                        'nama_penerima' => $pesanan->nama_penerima,
                        'no_hp' => $pesanan->no_hp,
                        'alamat_pengiriman' => $pesanan->alamat_pengiriman,
                        'label_lokasi' => $pesanan->label_lokasi,
                    ],
                    'item' => $pesanan->orderItems->map(fn ($item) => [
                        'nama_produk' => $item->nama_produk,
                        'nama_varian' => $item->nama_varian,
                        'sku' => $item->sku,
                        'quantity' => $item->quantity,
                        'harga_satuan' => $item->harga_satuan,
                        'subtotal' => $item->quantity * $item->harga_satuan,
                        'preview' => $item->design?->preview_gambar === null
                            ? null
                            : GambarPublik::url($item->design->preview_gambar),
                        'sla_hari' => $item->sla_hari,
                    ]),
                    'sla_hari' => $sla,
                    'lewat_sla' => $estimasi !== null && $estimasi->isPast(),
                    'estimasi_selesai' => $estimasi?->toIso8601String(),
                    'dibuat_pada' => $pesanan->created_at?->toIso8601String(),
                ];
            });

            return response()->json(['data' => $data]);
        }

        $daftar = $daftar->map(function (Order $pesanan): array {
            $sla = $pesanan->orderItems->pluck('sla_hari')->filter()->max();
            $estimasi = $this->estimasiSelesai($pesanan);

            return [
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'user_nama' => $pesanan->user?->name ?? '-',
                'total' => (int) $pesanan->total,
                'total_format' => 'Rp '.number_format((int) $pesanan->total, 0, ',', '.'),
                'status' => $pesanan->status,
                'tanggal' => $pesanan->created_at
                    ? $pesanan->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
                    : '-',
                'item' => $pesanan->orderItems->map(fn ($item) => [
                    'nama_produk' => $item->nama_produk,
                    'nama_varian' => $item->nama_varian,
                    'sku' => $item->sku,
                    'quantity' => $item->quantity,
                    'preview' => $item->design?->preview_gambar === null
                        ? null
                        : GambarPublik::url($item->design->preview_gambar),
                    'is_custom' => $item->design_id !== null,
                ]),
                'alamat' => [
                    'nama_penerima' => $pesanan->nama_penerima,
                    'no_hp' => $pesanan->no_hp,
                    'alamat_pengiriman' => $pesanan->alamat_pengiriman,
                    'label_lokasi' => $pesanan->label_lokasi,
                ],
                'sla_hari' => $sla,
                'lewat_sla' => $estimasi !== null && $estimasi->isPast(),
                'estimasi_selesai_label' => $estimasi
                    ? $estimasi->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : null,
            ];
        });

        return view('admin.pesanan.index', [
            'daftar' => $daftar,
            'filter' => [
                'status' => $status ?? '',
                'q' => $kataKunci,
                'lewat_sla' => $hanyaLewatSla,
                'pembayaran' => $pembayaran ?? '',
                'dibayar_dari' => $dibayarDari ?? '',
                'dibayar_sampai' => $dibayarSampai ?? '',
                'produk_id' => $produkId !== null ? (string) $produkId : '',
            ],
        ]);
    }

    /**
     * S-ADM-E-04 2/7 + FR-ORDR-03 #1/#4: detail pesanan Admin Ecommerce.
     * Konten browser berupa dua kolom (info pesanan + panel aksi); permintaan
     * JSON mengembalikan RingkasanPesanan::untukDetail yang sama dengan detail
     * pesanan storefront.
     */
    public function tampil(Request $request, string $nomor): JsonResponse|View
    {
        $pesanan = Order::query()
            ->where('nomor_pesanan', $nomor)
            ->with([
                'user:id,name',
                'courier',
                'orderItems' => fn ($query) => $query->orderBy('id'),
                'orderItems.design',
                'orderItems.variant.product',
                'latestPayment',
                'payments' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
                'statusHistories' => fn ($query) => $query->orderBy('id'),
                'statusHistories.changedBy',
            ])
            ->first();

        if ($pesanan === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
            }

            abort(404, 'Pesanan tidak ditemukan');
        }

        $data = RingkasanPesanan::untukDetail($pesanan);

        if ($request->expectsJson()) {
            return response()->json(['data' => $data]);
        }

        $slaHari = $pesanan->orderItems
            ->filter(fn ($item): bool => $item->design_id !== null && $item->sla_hari !== null)
            ->pluck('sla_hari')
            ->max();
        $estimasi = $pesanan->estimasiSelesaiSla();
        $itemDesain = $pesanan->orderItems->first(
            fn ($item): bool => $item->design_id !== null,
        );

        $isCustom = $itemDesain !== null;
        $semuaDesainDisetujui = $isCustom && $pesanan->orderItems
            ->filter(fn ($item): bool => $item->design_id !== null)
            ->every(fn ($item): bool => $item->design?->status === 'disetujui');
        $permohonanMenunggu = $this->pembatalan->adaPermohonanMenunggu($pesanan);
        $bisaMulaiCetak = $pesanan->status === 'diproses' && $semuaDesainDisetujui;
        $bisaSiapKirim = $isCustom
            ? $pesanan->status === 'sedang_dicetak' && $semuaDesainDisetujui
            : $pesanan->status === 'diproses';

        return view('admin.pesanan.show', [
            'pesanan' => $data,
            'userNama' => $pesanan->user?->name ?? '-',
            'slaHari' => $slaHari,
            'estimasiSelesaiLabel' => $estimasi?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
            'lewatSla' => $pesanan->melewatiSla(),
            'desainEditId' => $itemDesain?->design !== null && $pesanan->desainBisaDiubah()
                ? $itemDesain->design->id
                : null,
            'workOrderTersedia' => $pesanan->status === 'diproses'
                && $itemDesain?->design?->status === 'disetujui',
            'bisaMulaiCetak' => $bisaMulaiCetak,
            'bisaSiapKirim' => $bisaSiapKirim,
            'bisaKirim' => $pesanan->status === 'siap_kirim',
            'siapKirimDitahan' => $bisaSiapKirim && $permohonanMenunggu,
            'permohonanMenunggu' => $permohonanMenunggu
                && in_array($pesanan->status, ['diproses', 'sedang_dicetak', 'siap_kirim'], true),
        ]);
    }

    private function estimasiSelesai(Order $pesanan): ?Carbon
    {
        $dibayar = $pesanan->latestPayment?->dibayar_pada;
        $sla = $pesanan->orderItems->pluck('sla_hari')->filter()->max();

        if ($dibayar === null || $sla === null) {
            return null;
        }

        return $dibayar->copy()->addWeekdays((int) $sla);
    }

    /**
     * FR-ORDR-03 #2: spesifikasi, render final, quantity, dan tenggat SLA.
     * Permintaan JSON mempertahankan kontrak lama; browser membuka lembar
     * kerja siap cetak yang dapat disimpan sebagai PDF lewat dialog cetak.
     */
    public function workOrder(Request $request, string $nomor): JsonResponse|View
    {
        $pesanan = Order::query()
            ->where('nomor_pesanan', $nomor)
            ->with(['orderItems.design', 'orderItems.variant', 'latestPayment'])
            ->first();

        if ($pesanan === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
            }

            abort(404, 'Pesanan tidak ditemukan');
        }

        $item = $pesanan->orderItems->first(fn ($baris) => $baris->design_id !== null);

        if ($pesanan->status !== 'diproses' || $item === null || $item->design?->status !== 'disetujui') {
            if ($request->expectsJson()) {
                return response()->json(['message' => self::PESAN_WORK_ORDER], 422);
            }

            abort(422, self::PESAN_WORK_ORDER);
        }

        $preview = $item->design->preview_gambar;
        $dibayar = $pesanan->latestPayment?->dibayar_pada;
        $estimasi = $dibayar === null
            ? null
            : $dibayar->copy()->addWeekdays((int) $item->sla_hari);

        $data = [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'status' => $pesanan->status,
            'item' => [
                'nama_produk' => $item->nama_produk,
                'nama_varian' => $item->nama_varian,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'preview' => $preview === null ? null : GambarPublik::url($preview),
                'sla_hari' => $item->sla_hari,
            ],
            'estimasi_selesai' => $estimasi?->toIso8601String(),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $data]);
        }

        return view('admin.pesanan.work-order', [
            'workOrder' => $data,
            'estimasiSelesaiLabel' => $estimasi?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
        ]);
    }

    /** FR-ORDR-03 #6: custom dari Sedang Dicetak, produk jadi dari Diproses. */
    public function siapKirim(Request $request, string $nomor): JsonResponse|RedirectResponse
    {
        $pesanan = Order::query()
            ->where('nomor_pesanan', $nomor)
            ->first();

        if ($pesanan === null) {
            if (! $request->expectsJson()) {
                abort(404, 'Pesanan tidak ditemukan');
            }

            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        $custom = $pesanan->orderItems()->whereNotNull('design_id')->exists();
        $dari = $custom ? 'sedang_dicetak' : 'diproses';

        if ($pesanan->status !== $dari) {
            return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
        }

        // srs.md:729: permohonan pembatalan yang belum diputuskan menahan
        // perubahan status menjadi Siap Kirim.
        if ($this->pembatalan->adaPermohonanMenunggu($pesanan)) {
            return $this->gagalAksi($request, $nomor, PembatalanPesanan::PESAN_TAHAN_PENGIRIMAN);
        }

        if ($custom) {
            $designIds = $pesanan->orderItems()->whereNotNull('design_id')->pluck('design_id');
            $disetujui = Design::query()
                ->whereIn('id', $designIds)
                ->where('status', 'disetujui')
                ->count();

            if ($disetujui !== $designIds->count()) {
                return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
            }
        }

        $berubah = DB::transaction(function () use ($pesanan, $request, $dari) {
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== $dari) {
                return false;
            }

            OrderStatusHistory::create([
                'order_id' => $segar->id,
                'status_lama' => $dari,
                'status_baru' => 'siap_kirim',
                'diubah_oleh' => $request->user()->id,
            ]);

            $segar->update(['status' => 'siap_kirim']);

            return true;
        });

        if (! $berubah) {
            return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
        }

        $segar = $pesanan->refresh();

        $this->kabar->kirim(
            $segar,
            'Pesanan siap kirim',
            'Pesanan '.$segar->nomor_pesanan.' sudah siap dikirim.',
        );

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.pesanan.show', $segar->nomor_pesanan)
                ->with('success', 'Pesanan siap kirim');
        }

        return response()->json([
            'message' => 'Pesanan siap kirim',
            'data' => [
                'nomor_pesanan' => $segar->nomor_pesanan,
                'status' => $segar->status,
            ],
        ]);
    }

    /** FR-ORDR-03 #5/#7: Mulai Cetak hanya untuk pesanan custom yang Diproses. */
    public function mulaiCetak(Request $request, string $nomor): JsonResponse|RedirectResponse
    {
        $pesanan = Order::query()
            ->where('nomor_pesanan', $nomor)
            ->first();

        if ($pesanan === null) {
            if (! $request->expectsJson()) {
                abort(404, 'Pesanan tidak ditemukan');
            }

            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        $designIds = $pesanan->orderItems()->whereNotNull('design_id')->pluck('design_id');

        $disetujui = Design::query()
            ->whereIn('id', $designIds)
            ->where('status', 'disetujui')
            ->count();

        if ($pesanan->status !== 'diproses' || $designIds->isEmpty() || $disetujui !== $designIds->count()) {
            return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
        }

        $berubah = DB::transaction(function () use ($pesanan, $request) {
            // FR-SYS-01 #7: baca ulang di bawah kunci sebelum mengubah status.
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== 'diproses') {
                return false;
            }

            OrderStatusHistory::create([
                'order_id' => $segar->id,
                'status_lama' => 'diproses',
                'status_baru' => 'sedang_dicetak',
                'diubah_oleh' => $request->user()->id,
            ]);

            $segar->update(['status' => 'sedang_dicetak']);

            return true;
        });

        if (! $berubah) {
            return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
        }

        $segar = $pesanan->refresh();

        $this->kabar->kirim(
            $segar,
            'Pesanan sedang dicetak',
            'Pesanan '.$segar->nomor_pesanan.' memasuki tahap Sedang Dicetak.',
        );

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.pesanan.show', $segar->nomor_pesanan)
                ->with('success', 'Pesanan mulai dicetak');
        }

        return response()->json([
            'message' => 'Pesanan mulai dicetak',
            'data' => [
                'nomor_pesanan' => $segar->nomor_pesanan,
                'status' => $segar->status,
            ],
        ]);
    }

    private function gagalAksi(Request $request, string $nomor, string $pesan): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 422);
        }

        return redirect()
            ->route('admin.pesanan.show', $nomor)
            ->with('error', $pesan);
    }

    /** FR-ORDR-04 #1/#2: Admin menginput nomor resi untuk pesanan Siap Kirim. */
    public function kirim(Request $request, string $nomor): JsonResponse|RedirectResponse
    {
        $pesanan = Order::query()
            ->where('nomor_pesanan', $nomor)
            ->first();

        if ($pesanan === null) {
            if (! $request->expectsJson()) {
                abort(404, 'Pesanan tidak ditemukan');
            }

            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        if ($pesanan->status !== 'siap_kirim') {
            return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
        }

        // srs.md:729: pesanan tidak boleh berangkat selama pembatalannya
        // masih ditinjau Admin.
        if ($this->pembatalan->adaPermohonanMenunggu($pesanan)) {
            return $this->gagalAksi($request, $nomor, PembatalanPesanan::PESAN_TAHAN_PENGIRIMAN);
        }

        $validator = Validator::make($request->all(), [
            'nomor_resi' => ['required', 'string', 'max:255'],
        ], [
            'nomor_resi.required' => 'Nomor resi wajib diisi',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first('nomor_resi') ?: 'Nomor resi wajib diisi',
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            return redirect()
                ->route('admin.pesanan.show', $nomor)
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();
        $resi = trim($data['nomor_resi']);

        if ($resi === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Nomor resi wajib diisi',
                    'errors' => ['nomor_resi' => ['Nomor resi wajib diisi']],
                ], 422);
            }

            return redirect()
                ->route('admin.pesanan.show', $nomor)
                ->withErrors(['nomor_resi' => 'Nomor resi wajib diisi'])
                ->withInput();
        }

        $berubah = DB::transaction(function () use ($pesanan, $request, $resi) {
            $segar = Order::whereKey($pesanan->id)->lockForUpdate()->first();

            if ($segar === null || $segar->status !== 'siap_kirim') {
                return false;
            }

            OrderStatusHistory::create([
                'order_id' => $segar->id,
                'status_lama' => 'siap_kirim',
                'status_baru' => 'dikirim',
                'diubah_oleh' => $request->user()->id,
            ]);

            $segar->update([
                'status' => 'dikirim',
                'nomor_resi' => $resi,
                'dikirim_pada' => now(),
            ]);

            return true;
        });

        if (! $berubah) {
            return $this->gagalAksi($request, $nomor, self::PESAN_TIDAK_VALID);
        }

        $segar = $pesanan->refresh();
        $tautan = route('pesanan.show', $segar->nomor_pesanan);

        $this->kabar->kirim(
            $segar,
            'Pesanan dikirim',
            'Pesanan '.$segar->nomor_pesanan.' dikirim dengan nomor resi '.$resi.'. Lacak: '.$tautan,
        );

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.pesanan.show', $segar->nomor_pesanan)
                ->with('success', 'Pesanan dikirim');
        }

        return response()->json([
            'message' => 'Pesanan dikirim',
            'data' => [
                'nomor_pesanan' => $segar->nomor_pesanan,
                'status' => $segar->status,
                'nomor_resi' => $segar->nomor_resi,
            ],
        ]);
    }
}
