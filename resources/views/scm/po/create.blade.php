@extends('layouts.admin')

@section('title', 'Buat Purchase Order — Nichibag.id')

@section('bagian', 'Buat Purchase Order')

@section('content')
    @php
        $galatDistributor = $errors->has('distributor_id');
        $galatCatatan = $errors->has('catatan');
        $galatItems = $errors->has('items');

        $itemLama = old('items');
        $daftarBaris = [];

        if (is_array($itemLama) && $itemLama !== []) {
            foreach (array_values($itemLama) as $item) {
                $daftarBaris[] = [
                    'variant_id' => (string) data_get($item, 'variant_id', ''),
                    'quantity' => (string) data_get($item, 'quantity', ''),
                    'harga_beli' => (string) data_get($item, 'harga_beli', ''),
                ];
            }
        }

        if ($daftarBaris === []) {
            $daftarBaris[] = [
                'variant_id' => '',
                'quantity' => '',
                'harga_beli' => '',
            ];
        }

        $totalAwal = 0;
        foreach ($daftarBaris as $baris) {
            $qty = filter_var($baris['quantity'], FILTER_VALIDATE_INT);
            $harga = filter_var($baris['harga_beli'], FILTER_VALIDATE_INT);

            if ($qty !== false && $harga !== false && $qty > 0 && $harga >= 0) {
                $totalAwal += $qty * $harga;
            }
        }

        $formatRupiah = fn (int $nilai): string => 'Rp'.number_format($nilai, 0, ',', '.');
        $distributorTerpilih = (string) old('distributor_id', '');
        $tidakBisaSimpan = $daftarDistributor === [] || $daftarVarian === [];
    @endphp

    <div data-halaman-po-buat class="mx-auto max-w-5xl">
        <a
            href="{{ route('admin.purchase-order.index') }}"
            data-po-kembali
            class="inline-flex min-h-[44px] items-center gap-2 rounded-pill px-2 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            <span>Kembali ke Purchase Order</span>
        </a>

        <header class="mt-3">
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Buat Purchase Order
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Pilih distributor, susun item restock, lalu periksa total biaya sebelum menyimpan PO.
            </p>
        </header>

        @if ($tidakBisaSimpan)
            <div
                data-po-kurang-data
                role="status"
                class="mt-6 rounded-card border border-warning/40 bg-warning/5 p-5 text-sm text-text"
            >
                <p class="flex items-start gap-2">
                    <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-warning" aria-hidden="true"></i>
                    <span>
                        Purchase Order belum dapat dibuat karena data pendukung belum lengkap.
                        @if ($daftarDistributor === [])
                            Tambahkan distributor terlebih dahulu di halaman Data Distributor.
                        @endif
                        @if ($daftarVarian === [])
                            Belum ada varian produk yang dapat dipilih.
                        @endif
                    </span>
                </p>
                @if ($daftarDistributor === [])
                    <a
                        href="{{ route('admin.distributor.index') }}"
                        data-po-tautan-distributor
                        class="mt-3 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        <i data-lucide="users" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>Tambah Distributor</span>
                    </a>
                @endif
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('admin.purchase-order.simpan') }}"
            data-form-po
            data-tidak-bisa-simpan="{{ $tidakBisaSimpan ? 'true' : 'false' }}"
            class="mt-6 space-y-6"
        >
            @csrf

            <p class="text-sm text-text-muted">
                <span class="text-danger" aria-hidden="true">*</span> wajib diisi
            </p>

            <section class="rounded-card border border-border bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-heading text-2xl font-medium text-maroon">
                    Informasi Purchase Order
                </h2>

                <div class="mt-4">
                    <label for="po-distributor" class="mb-1.5 block text-sm font-medium text-text">
                        Distributor <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="po-distributor"
                        name="distributor_id"
                        required
                        aria-required="true"
                        aria-describedby="galat-po-distributor"
                        @if ($galatDistributor) aria-invalid="true" @endif
                        class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatDistributor ? 'border-danger' : 'border-border' }}"
                    >
                        <option
                            value=""
                            @if ($distributorTerpilih === '') selected @endif
                            disabled
                        >
                            {{ $daftarDistributor === [] ? 'Belum ada distributor tersedia' : 'Pilih distributor' }}
                        </option>
                        @foreach ($daftarDistributor as $distributor)
                            <option
                                value="{{ $distributor['id'] }}"
                                @if ($distributorTerpilih === (string) $distributor['id']) selected @endif
                            >
                                {{ $distributor['nama_toko'] }} — {{ $distributor['no_hp'] }}
                            </option>
                        @endforeach
                    </select>
                    <p
                        id="galat-po-distributor"
                        data-galat-po="distributor_id"
                        role="alert"
                        @if (! $galatDistributor) hidden @endif
                        class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-teks-galat>{{ $galatDistributor ? $errors->first('distributor_id') : '' }}</span>
                    </p>
                </div>
            </section>

            <section class="rounded-card border border-border bg-white p-5 shadow-card sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="font-heading text-2xl font-medium text-maroon">
                            Item Pembelian
                        </h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Tambahkan satu baris untuk setiap varian yang dipesan ke distributor.
                        </p>
                    </div>
                </div>

                <p
                    data-galat-po="items"
                    role="alert"
                    @if (! $galatItems) hidden @endif
                    class="mt-3 flex items-center gap-1.5 text-sm text-danger"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $galatItems ? $errors->first('items') : '' }}</span>
                </p>

                <div data-po-items class="mt-4 space-y-4">
                    @foreach ($daftarBaris as $i => $baris)
                        @include('scm.po._item', [
                            'index' => $i,
                            'baris' => $baris,
                            'daftarVarian' => $daftarVarian,
                            'templat' => false,
                            'jumlahBaris' => count($daftarBaris),
                        ])
                    @endforeach
                </div>

                <template data-po-template-item>
                    @include('scm.po._item', [
                        'index' => '__INDEX__',
                        'baris' => [
                            'variant_id' => '',
                            'quantity' => '',
                            'harga_beli' => '',
                        ],
                        'daftarVarian' => $daftarVarian,
                        'templat' => true,
                        'jumlahBaris' => 2,
                    ])
                </template>

                <button
                    type="button"
                    data-po-tambah-baris
                    class="mt-4 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                >
                    <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Tambah Item</span>
                </button>
            </section>

            <section class="rounded-card border border-border bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-heading text-2xl font-medium text-maroon">
                    Total dan Catatan
                </h2>

                <div
                    data-po-ringkasan-total
                    class="mt-4 flex flex-col gap-1 rounded-input border border-border bg-blush-light/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <span class="text-sm font-medium text-text">Total Biaya</span>
                    <span
                        data-po-total
                        aria-live="polite"
                        class="font-heading text-2xl font-semibold text-maroon tabular-nums"
                    >
                        {{ $formatRupiah($totalAwal) }}
                    </span>
                </div>

                <div class="mt-4">
                    <label for="po-catatan" class="mb-1.5 block text-sm font-medium text-text">
                        Catatan
                    </label>
                    <textarea
                        id="po-catatan"
                        name="catatan"
                        rows="4"
                        aria-describedby="galat-po-catatan"
                        @if ($galatCatatan) aria-invalid="true" @endif
                        placeholder="Contoh: Restock mingguan, minta kualitas bahan yang sama."
                        class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatCatatan ? 'border-danger' : 'border-border' }}"
                    >{{ old('catatan') }}</textarea>
                    <p
                        id="galat-po-catatan"
                        data-galat-po="catatan"
                        role="alert"
                        @if (! $galatCatatan) hidden @endif
                        class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-teks-galat>{{ $galatCatatan ? $errors->first('catatan') : '' }}</span>
                    </p>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a
                    href="{{ route('admin.purchase-order.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    @if ($tidakBisaSimpan) disabled @endif
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span data-button-idle class="inline-flex items-center gap-2">
                        <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Simpan Purchase Order
                    </span>
                    <span data-button-loading hidden class="inline-flex items-center gap-2">
                        <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                        Memproses...
                    </span>
                </button>
            </div>
        </form>
    </div>
@endsection
