<?php

namespace App\Http\Controllers\Scm;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\GoodsReceipt;
use App\Models\Produk\Variant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Support\LabelStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * FR-SCM-03 #1 (UC-49): PO berstatus "Dibuat" berisi item, quantity restock,
 * harga beli, total biaya, dan tanggal. Stok belum berubah di titik ini.
 */
class PurchaseOrderController extends Controller
{
    /** FR-SCM-03 #1 (UC-49): daftar PO untuk Admin SCM; kontrak JSON tetap utuh. */
    public function index(Request $request): JsonResponse|View
    {
        // FR-DASH-02 #5: kartu ringkasan PO menaut ke daftar terfilter status
        // atau PO yang melewati estimasi tanggal datang.
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(LabelStatus::PO))],
            'lewat_estimasi' => ['sometimes', 'nullable', 'boolean'],
        ], [
            'status.in' => 'Status Purchase Order tidak valid',
            'lewat_estimasi.boolean' => 'Filter melewati estimasi tidak valid',
        ]);

        $filterStatus = $data['status'] ?? null;
        $hanyaLewatEstimasi = filter_var($data['lewat_estimasi'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $hariIni = Carbon::today('Asia/Jakarta')->toDateString();

        $semua = PurchaseOrder::query()
            ->with('distributor:id,nama_toko,no_hp')
            ->withCount('purchaseOrderItems')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PurchaseOrder $po): array => [
                'id' => $po->id,
                'nomor_po' => $po->nomor_po,
                'status' => $po->status,
                'total_biaya' => $po->total_biaya,
                'estimasi_tanggal_kirim' => $po->estimasi_tanggal_kirim?->format('Y-m-d'),
                'catatan' => $po->catatan,
                'dibuat_pada' => $po->created_at?->toIso8601String(),
                'distributor' => [
                    'id' => $po->distributor->id,
                    'nama_toko' => $po->distributor->nama_toko,
                    'no_hp' => $po->distributor->no_hp,
                ],
                'jumlah_item' => $po->purchase_order_items_count,
                'lewat_estimasi' => $po->status === 'diproses_distributor'
                    && $po->estimasi_tanggal_kirim !== null
                    && $po->estimasi_tanggal_kirim->toDateString() < $hariIni,
            ]);

        $terfilter = $semua
            ->filter(fn (array $item): bool => ($filterStatus === null || $item['status'] === $filterStatus)
                && (! $hanyaLewatEstimasi || $item['lewat_estimasi']))
            ->values();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $terfilter->map(function (array $item): array {
                    unset($item['lewat_estimasi']);

                    return $item;
                })->all(),
            ]);
        }

        return view('scm.po.index', [
            'daftar' => $terfilter->all(),
            'adaPo' => $semua->isNotEmpty(),
            'filterStatus' => $filterStatus,
            'lewatEstimasi' => $hanyaLewatEstimasi,
        ]);
    }

    /** FR-SCM-03 #1 (UC-49): form Buat PO untuk Admin SCM; kontrak JSON lama tetap utuh. */
    public function buat(): View
    {
        $daftarDistributor = Distributor::query()
            ->orderBy('nama_toko')
            ->get(['id', 'nama_toko', 'no_hp'])
            ->map(fn (Distributor $distributor): array => [
                'id' => $distributor->id,
                'nama_toko' => $distributor->nama_toko,
                'no_hp' => $distributor->no_hp,
            ])
            ->all();

        $daftarVarian = Variant::query()
            ->with('product:id,nama')
            ->orderBy('sku')
            ->get()
            ->map(fn (Variant $varian): array => [
                'id' => $varian->id,
                'sku' => $varian->sku,
                'nama_produk' => $varian->product?->nama,
                'nama_varian' => $this->namaVarian($varian),
            ])
            ->all();

        return view('scm.po.create', [
            'daftarDistributor' => $daftarDistributor,
            'daftarVarian' => $daftarVarian,
        ]);
    }

    public function simpan(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:distributors,id'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'integer', 'min:0'],
        ], [
            'distributor_id.required' => 'Distributor wajib dipilih',
            'distributor_id.integer' => 'Distributor tidak valid',
            'distributor_id.exists' => 'Distributor tidak ditemukan',
            'catatan.string' => 'Catatan harus berupa teks',
            'items.required' => 'Item Purchase Order wajib diisi',
            'items.array' => 'Item Purchase Order tidak valid',
            'items.min' => 'Minimal satu item Purchase Order',
            'items.*.variant_id.required' => 'Varian wajib dipilih',
            'items.*.variant_id.integer' => 'Varian tidak ditemukan',
            'items.*.variant_id.exists' => 'Varian tidak ditemukan',
            'items.*.quantity.required' => 'Jumlah wajib diisi',
            'items.*.quantity.integer' => 'Jumlah harus berupa angka bulat',
            'items.*.quantity.min' => 'Jumlah minimal 1',
            'items.*.harga_beli.required' => 'Harga beli wajib diisi',
            'items.*.harga_beli.integer' => 'Harga beli harus berupa angka bulat',
            'items.*.harga_beli.min' => 'Harga beli minimal 0',
        ]);

        $po = DB::transaction(function () use ($data) {
            $idVarian = array_column($data['items'], 'variant_id');
            $varian = Variant::with('product:id,nama')
                ->whereIn('id', $idVarian)
                ->get()
                ->keyBy('id');

            $total = 0;
            $baris = [];

            foreach ($data['items'] as $item) {
                $satu = $varian[$item['variant_id']];
                $total += $item['quantity'] * $item['harga_beli'];

                $baris[] = [
                    'variant_id' => $satu->id,
                    'nama_produk' => $satu->product->nama,
                    'nama_varian' => $this->namaVarian($satu),
                    'sku' => $satu->sku,
                    'quantity' => $item['quantity'],
                    'harga_beli' => $item['harga_beli'],
                ];
            }

            $po = PurchaseOrder::create([
                'distributor_id' => $data['distributor_id'],
                'nomor_po' => 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::substr((string) Str::ulid(), -8)),
                'status' => 'dibuat',
                'total_biaya' => $total,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $po->purchaseOrderItems()->createMany($baris);

            return $po;
        });

        $po->load(['distributor:id,nama_toko,no_hp', 'purchaseOrderItems']);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.purchase-order.index')
                ->with('success', 'Purchase Order berhasil dibuat');
        }

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'total_biaya' => $po->total_biaya,
            'catatan' => $po->catatan,
            'dibuat_pada' => $po->created_at?->toIso8601String(),
            'distributor' => [
                'id' => $po->distributor->id,
                'nama_toko' => $po->distributor->nama_toko,
                'no_hp' => $po->distributor->no_hp,
            ],
            'items' => $po->purchaseOrderItems->map(fn ($item): array => [
                'variant_id' => $item->variant_id,
                'nama_produk' => $item->nama_produk,
                'nama_varian' => $item->nama_varian,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'harga_beli' => $item->harga_beli,
                'subtotal' => $item->quantity * $item->harga_beli,
            ])->all(),
        ]], 201);
    }

    /** FR-SCM-04 #1 (UC-52): ringkasan PO sebagai tautan WhatsApp, dikirim manual Admin. */
    public function whatsapp(int $id): JsonResponse
    {
        $po = PurchaseOrder::with(['distributor', 'purchaseOrderItems'])->find($id);

        if ($po === null) {
            return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
        }

        $pesan = $this->pesanWhatsapp($po);

        return response()->json(['data' => [
            'nomor_po' => $po->nomor_po,
            'pesan' => $pesan,
            'tautan' => 'https://wa.me/'.$this->nomorWhatsapp($po->distributor->no_hp).'?text='.rawurlencode($pesan),
        ]]);
    }

    /**
     * FR-SCM-04 #4 (UC-52): status dan histori PO dalam satu halaman, supaya
     * Admin dapat menyampaikannya manual ke distributor yang tidak punya akses.
     * Permintaan browser merender Blade; permintaan JSON tetap kontrak lama.
     */
    public function detail(Request $request, int $id): JsonResponse|View
    {
        $po = PurchaseOrder::with([
            'distributor:id,nama_toko,no_hp',
            'purchaseOrderItems.goodsReceipts',
        ])->find($id);

        if ($po === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
            }

            abort(404);
        }

        $items = $po->purchaseOrderItems->sortBy('id')->values();

        $barangMasuk = $items
            ->flatMap(fn (PurchaseOrderItem $item) => $item->goodsReceipts
                ->sortBy('id')
                ->values()
                ->map(fn (GoodsReceipt $terima): array => [
                    'purchase_order_item_id' => $item->id,
                    'nama_produk' => $item->nama_produk,
                    'sku' => $item->sku,
                    'tanggal_terima' => $terima->tanggal_terima?->format('Y-m-d'),
                    'jumlah_diterima' => $terima->jumlah_diterima,
                    'catatan_selisih' => $terima->catatan_selisih,
                ]))
            ->values();

        $data = [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'total_biaya' => $po->total_biaya,
            'estimasi_tanggal_kirim' => $po->estimasi_tanggal_kirim?->format('Y-m-d'),
            'catatan' => $po->catatan,
            'alasan_pembatalan' => $po->alasan_pembatalan,
            'dibuat_pada' => $po->created_at?->toIso8601String(),
            'diperbarui_pada' => $po->updated_at?->toIso8601String(),
            'distributor' => [
                'id' => $po->distributor->id,
                'nama_toko' => $po->distributor->nama_toko,
                'no_hp' => $po->distributor->no_hp,
            ],
            'items' => $items->map(fn (PurchaseOrderItem $item): array => [
                'id' => $item->id,
                'variant_id' => $item->variant_id,
                'nama_produk' => $item->nama_produk,
                'nama_varian' => $item->nama_varian,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'harga_beli' => $item->harga_beli,
                'subtotal' => $item->quantity * $item->harga_beli,
                'jumlah_diterima' => (int) $item->goodsReceipts->sum('jumlah_diterima'),
            ])->all(),
            'barang_masuk' => $barangMasuk->all(),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $data]);
        }

        $pesan = $this->pesanWhatsapp($po);
        $tautan = 'https://wa.me/'.$this->nomorWhatsapp($po->distributor->no_hp).'?text='.rawurlencode($pesan);

        return view('scm.po.show', [
            'po' => $data,
            'waPesan' => $pesan,
            'waTautan' => $tautan,
        ]);
    }

    /**
     * FR-SCM-04 #3 (UC-52): catatan komunikasi ditambahkan, bukan ditimpa, agar
     * tetap menjadi bagian histori PO. Waktu ditulis WIB (NFR-LOC-01).
     */
    public function catatan(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $po = PurchaseOrder::find($id);

        if ($po === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
            }

            abort(404);
        }

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Catatan wajib diisi',
            'catatan.string' => 'Catatan harus berupa teks',
            'catatan.max' => 'Catatan maksimal 1000 karakter',
        ]);

        $isi = trim($data['catatan']);

        if ($isi === '') {
            throw ValidationException::withMessages(['catatan' => 'Catatan wajib diisi']);
        }

        $baris = '['.now()->timezone('Asia/Jakarta')->format('d/m/Y H.i').' WIB] '.$isi;
        $lama = (string) $po->catatan;

        $po->update([
            'catatan' => $lama === '' ? $baris : $lama."\n".$baris,
        ]);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.purchase-order.detail', $po->id)
                ->with('success', 'Catatan berhasil ditambahkan');
        }

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'catatan' => $po->catatan,
        ]], 201);
    }

    /** FR-SCM-03 #2 (UC-49): status baru `dikirim` setelah Admin mengonfirmasi pesan terkirim. */
    public function kirim(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $po = PurchaseOrder::find($id);

        if ($po === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
            }

            abort(404);
        }

        if ($po->status !== 'dibuat') {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('admin.purchase-order.detail', $po->id)
                    ->with('error', 'Perubahan status tidak valid');
            }

            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        $po->update(['status' => 'dikirim']);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.purchase-order.detail', $po->id)
                ->with('success', 'Purchase Order berhasil ditandai Dikirim');
        }

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
        ]]);
    }

    /** FR-SCM-03 #3 (UC-49): distributor setuju lewat WhatsApp; Admin mencatat estimasi kirim. */
    public function konfirmasiDistributor(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $po = PurchaseOrder::find($id);

        if ($po === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
            }

            abort(404);
        }

        $data = $request->validate([
            'estimasi_tanggal_kirim' => ['required', 'date'],
        ], [
            'estimasi_tanggal_kirim.required' => 'Estimasi tanggal kirim wajib diisi',
            'estimasi_tanggal_kirim.date' => 'Estimasi tanggal kirim tidak valid',
        ]);

        if ($po->status !== 'dikirim') {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('admin.purchase-order.detail', $po->id)
                    ->with('error', 'Perubahan status tidak valid');
            }

            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        $po->update([
            'status' => 'diproses_distributor',
            'estimasi_tanggal_kirim' => $data['estimasi_tanggal_kirim'],
        ]);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.purchase-order.detail', $po->id)
                ->with('success', 'Konfirmasi distributor berhasil disimpan');
        }

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'estimasi_tanggal_kirim' => $po->estimasi_tanggal_kirim?->toDateString(),
        ]]);
    }

    /**
     * FR-SCM-03 #6 (UC-51): PO `dibuat` bebas dibatalkan; PO yang sudah dikirim
     * hanya dengan persetujuan distributor. Pembatalan tidak mencatat biaya.
     */
    public function batal(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $po = PurchaseOrder::find($id);

        if ($po === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
            }

            abort(404);
        }

        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'max:1000'],
            'persetujuan_distributor' => ['nullable', 'boolean'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi',
            'alasan_pembatalan.string' => 'Alasan pembatalan harus berupa teks',
            'alasan_pembatalan.max' => 'Alasan pembatalan maksimal 1000 karakter',
            'persetujuan_distributor.boolean' => 'Persetujuan distributor tidak valid',
        ]);

        if (! in_array($po->status, ['dibuat', 'dikirim', 'diproses_distributor'], true)) {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('admin.purchase-order.detail', $po->id)
                    ->with('error', 'Perubahan status tidak valid');
            }

            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        // Distributor tidak punya akun (AS-06), jadi persetujuannya dinyatakan
        // Admin lewat penanda ini sebelum PO yang sudah terkirim dibatalkan.
        if ($po->status !== 'dibuat' && ! $request->boolean('persetujuan_distributor')) {
            throw ValidationException::withMessages([
                'persetujuan_distributor' => 'Pembatalan PO yang sudah dikirim butuh persetujuan distributor',
            ]);
        }

        $po->update([
            'status' => 'dibatalkan',
            'alasan_pembatalan' => $data['alasan_pembatalan'],
        ]);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.purchase-order.detail', $po->id)
                ->with('success', 'Purchase Order berhasil dibatalkan');
        }

        return response()->json(['data' => [
            'id' => $po->id,
            'nomor_po' => $po->nomor_po,
            'status' => $po->status,
            'alasan_pembatalan' => $po->alasan_pembatalan,
            'dibatalkan_pada' => $po->updated_at?->toIso8601String(),
        ]]);
    }

    /**
     * FR-SCM-03 #4/#5 (UC-50): Stok Fisik bertambah dari jumlah aktual yang
     * diterima, selisih dicatat, lalu PO menjadi `selesai`.
     */
    public function barangMasuk(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $po = PurchaseOrder::with('purchaseOrderItems')->find($id);

        if ($po === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Purchase Order tidak ditemukan'], 404);
            }

            abort(404);
        }

        if (! in_array($po->status, ['dikirim', 'diproses_distributor'], true)) {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('admin.purchase-order.detail', $po->id)
                    ->with('error', 'Perubahan status tidak valid');
            }

            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        $data = $request->validate([
            'tanggal_terima' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'integer'],
            'items.*.jumlah_diterima' => ['required', 'integer', 'min:0'],
            'items.*.catatan_selisih' => ['nullable', 'string'],
        ], [
            'tanggal_terima.required' => 'Tanggal terima wajib diisi',
            'tanggal_terima.date' => 'Tanggal terima tidak valid',
            'items.required' => 'Item penerimaan wajib diisi',
            'items.array' => 'Item penerimaan tidak valid',
            'items.min' => 'Item penerimaan wajib diisi',
            'items.*.purchase_order_item_id.required' => 'Item Purchase Order wajib dipilih',
            'items.*.purchase_order_item_id.integer' => 'Item Purchase Order tidak valid',
            'items.*.jumlah_diterima.required' => 'Jumlah aktual diterima wajib diisi',
            'items.*.jumlah_diterima.integer' => 'Jumlah aktual diterima harus berupa angka bulat',
            'items.*.jumlah_diterima.min' => 'Jumlah aktual diterima minimal 0',
            'items.*.catatan_selisih.string' => 'Catatan selisih harus berupa teks',
        ]);

        // Form HTML mengirim angka sebagai string; samakan tipe agar
        // perbandingan selisih tidak salah menganggap jumlah sama sebagai beda.
        $data['items'] = array_map(fn (array $baris): array => [
            ...$baris,
            'purchase_order_item_id' => (int) $baris['purchase_order_item_id'],
            'jumlah_diterima' => (int) $baris['jumlah_diterima'],
        ], $data['items']);

        $milik = $po->purchaseOrderItems->keyBy('id');
        $dikirim = array_column($data['items'], 'purchase_order_item_id');
        $galat = [];

        foreach ($data['items'] as $i => $baris) {
            if (! $milik->has($baris['purchase_order_item_id'])) {
                $galat["items.$i.purchase_order_item_id"] = 'Item bukan milik Purchase Order ini';
            }
        }

        // Setiap item PO harus muncul tepat sekali: 0 berarti tidak datang,
        // sehingga tidak ada item yang lupa diisi jumlah aktualnya.
        if (count(array_unique($dikirim)) !== $milik->count()) {
            $galat['items'] = 'Jumlah penerimaan seluruh item PO wajib diisi tepat sekali';
        }

        $total = 0;

        foreach ($data['items'] as $i => $baris) {
            $item = $milik->get($baris['purchase_order_item_id']);

            if ($item === null) {
                continue;
            }

            $total += $baris['jumlah_diterima'];

            if ($baris['jumlah_diterima'] !== $item->quantity
                && trim((string) ($baris['catatan_selisih'] ?? '')) === '') {
                $galat["items.$i.catatan_selisih"] = 'Catatan selisih wajib diisi bila jumlah diterima berbeda dari PO';
            }
        }

        if ($total < 1) {
            $galat['items'] = 'Minimal satu item harus diterima';
        }

        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        $hasil = DB::transaction(function () use ($po, $data) {
            $segar = PurchaseOrder::whereKey($po->id)->lockForUpdate()->first();

            if ($segar === null || ! in_array($segar->status, ['dikirim', 'diproses_distributor'], true)) {
                return null;
            }

            $item = $segar->purchaseOrderItems()->get()->keyBy('id');

            // Kunci varian berurutan supaya dua penerimaan bersamaan tidak
            // saling menimpa angka Stok Fisik.
            $varian = Variant::whereIn('id', $item->pluck('variant_id')->filter()->unique()->sort()->values())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $baris = [];

            foreach ($data['items'] as $satu) {
                $poItem = $item[$satu['purchase_order_item_id']];
                $jumlah = $satu['jumlah_diterima'];
                $fisik = null;

                $poItem->goodsReceipts()->create([
                    'jumlah_diterima' => $jumlah,
                    'tanggal_terima' => $data['tanggal_terima'],
                    'catatan_selisih' => $satu['catatan_selisih'] ?? null,
                ]);

                // Varian yang sudah dihapus tetap dicatat penerimaannya, tetapi
                // tidak ada baris stok yang bisa ditambah (FR-PROD-01 #5).
                if ($jumlah > 0 && isset($varian[$poItem->variant_id])) {
                    $satuVarian = $varian[$poItem->variant_id];
                    $satuVarian->update(['stok_fisik' => $satuVarian->stok_fisik + $jumlah]);
                    $fisik = $satuVarian->stok_fisik;

                    StockMovement::create([
                        'variant_id' => $satuVarian->id,
                        'tipe' => 'restock',
                        'jumlah_masuk' => $jumlah,
                        'jumlah_keluar' => 0,
                        'stok_fisik_setelah' => $fisik,
                        'stok_direservasi_setelah' => $satuVarian->stok_direservasi,
                        'alasan' => $segar->nomor_po,
                        'referensi' => 'po:'.$segar->nomor_po,
                    ]);
                }

                $baris[] = [
                    'purchase_order_item_id' => $poItem->id,
                    'variant_id' => $poItem->variant_id,
                    'nama_produk' => $poItem->nama_produk,
                    'nama_varian' => $poItem->nama_varian,
                    'sku' => $poItem->sku,
                    'quantity' => $poItem->quantity,
                    'jumlah_diterima' => $jumlah,
                    'selisih' => $jumlah - $poItem->quantity,
                    'catatan_selisih' => $satu['catatan_selisih'] ?? null,
                    'stok_fisik' => $fisik,
                ];
            }

            $segar->update(['status' => 'selesai']);

            return ['po' => $segar, 'items' => $baris];
        });

        if ($hasil === null) {
            if (! $request->expectsJson()) {
                return redirect()
                    ->route('admin.purchase-order.detail', $po->id)
                    ->with('error', 'Perubahan status tidak valid');
            }

            return response()->json(['message' => 'Perubahan status tidak valid'], 422);
        }

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.purchase-order.detail', $po->id)
                ->with('success', 'Barang masuk berhasil dicatat');
        }

        return response()->json(['data' => [
            'id' => $hasil['po']->id,
            'nomor_po' => $hasil['po']->nomor_po,
            'status' => $hasil['po']->status,
            'tanggal_terima' => $data['tanggal_terima'],
            'items' => $hasil['items'],
        ]]);
    }

    private function pesanWhatsapp(PurchaseOrder $po): string
    {
        $baris = ['PO '.$po->nomor_po, $po->distributor->nama_toko, ''];

        foreach ($po->purchaseOrderItems as $nomor => $item) {
            $nama = $item->nama_produk.($item->nama_varian ? ' - '.$item->nama_varian : '');
            $subtotal = $item->quantity * $item->harga_beli;

            $baris[] = ($nomor + 1).'. '.$nama;
            $baris[] = '   '.$item->quantity.' x '.$this->rupiah($item->harga_beli).' = '.$this->rupiah($subtotal);
        }

        $baris[] = '';
        $baris[] = 'Total: '.$this->rupiah($po->total_biaya);

        if ($po->catatan !== null && $po->catatan !== '') {
            $baris[] = 'Catatan: '.$po->catatan;
        }

        return implode("\n", $baris);
    }

    /** wa.me menuntut kode negara tanpa tanda plus, spasi, atau tanda hubung. */
    private function nomorWhatsapp(string $nomor): string
    {
        $digit = (string) preg_replace('/\D+/', '', $nomor);

        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        return str_starts_with($digit, '8') ? '62'.$digit : $digit;
    }

    private function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    private function namaVarian(Variant $varian): ?string
    {
        $bagian = array_filter([$varian->ukuran, $varian->warna, $varian->ketebalan]);

        return $bagian === [] ? null : implode(' / ', $bagian);
    }
}
