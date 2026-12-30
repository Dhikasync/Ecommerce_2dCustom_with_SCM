@extends('layouts.admin')

@section('title', 'Stok Gudang — Nichibag.id')

@section('bagian', 'Stok Gudang')

@section('content')
    @php
        $bukaAwalId = $errors->any() && old('_form') === 'awal' ? (string) old('_varian_id') : null;
        if ($bukaAwalId === null && $awalDiminta !== null) {
            $bukaAwalId = (string) $awalDiminta;
        }
        $bukaMinimumId = $errors->any() && old('_form') === 'minimum' ? (string) old('_varian_id') : null;
        $bukaOpnameId = $errors->any() && old('_form') === 'opname' ? (string) old('_varian_id') : null;
    @endphp

    <div data-halaman-stok class="mx-auto max-w-7xl">
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Stok Gudang
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Pantau Stok Fisik, Stok Direservasi, dan Stok Tersedia seluruh varian produk di gudang.
            </p>
        </header>

        @if (! $adaVarian)
            <div data-stok-kosong>
                <x-empty-state
                    judul="Belum ada varian produk"
                    pesan="Varian produk yang ditambahkan akan muncul di sini untuk dikelola stoknya."
                />
            </div>
        @else
            {{-- CMP-11: skeleton tabel CMP-14 saat halaman dimuat ulang setelah aksi stok. --}}
            <div data-stok-skeleton hidden>
                <x-skeleton type="tabel" :jumlah="4" label="Memuat tabel stok gudang" />
            </div>

            @php
                $filterAktif = $filterStatus !== null;
            @endphp

            <nav
                data-filter-stok
                data-filter-stok-aktif="{{ $filterStatus ?? 'semua' }}"
                aria-label="Filter status stok"
                class="mt-6 flex flex-wrap items-center gap-2"
            >
                <a
                    href="{{ route('admin.stok.index') }}"
                    data-filter-stok-link="semua"
                    @if (! $filterAktif) aria-current="true" @endif
                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2 {{ ! $filterAktif ? 'border-maroon bg-maroon text-white' : 'border-border bg-white text-text hover:border-maroon hover:text-maroon' }}"
                >
                    Semua
                </a>

                @foreach (\App\Support\LabelStatus::STOK as $statusFilter => $labelFilter)
                    <a
                        href="{{ route('admin.stok.index', ['status' => $statusFilter]) }}"
                        data-filter-stok-link="{{ $statusFilter }}"
                        @if ($filterStatus === $statusFilter) aria-current="true" @endif
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2 {{ $filterStatus === $statusFilter ? 'border-maroon bg-maroon text-white' : 'border-border bg-white text-text hover:border-maroon hover:text-maroon' }}"
                    >
                        {{ $labelFilter['label'] }}
                    </a>
                @endforeach
            </nav>

            @if ($daftar->isEmpty())
                <div data-stok-filter-kosong>
                    <x-empty-state
                        judul="Tidak ada varian berstatus {{ \App\Support\LabelStatus::stok((string) $filterStatus)['label'] }}"
                        pesan="Hapus filter status untuk melihat seluruh varian."
                    />
                </div>
            @else
                @if (! $filterAktif && $menungguAwal !== [])
                {{-- FR-SCM-01 #6: varian baru berstok 0 menunggu Input Stok Awal. --}}
                <section
                    data-menunggu-awal
                    aria-labelledby="judul-menunggu-awal"
                    class="mt-6 rounded-card border border-warning/30 bg-white p-5 shadow-card sm:p-6"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-input bg-warning/10 text-warning"
                            aria-hidden="true"
                        >
                            <i data-lucide="package" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <h2 id="judul-menunggu-awal" class="font-heading text-2xl font-medium text-maroon">
                                Varian Menunggu Stok Awal
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Varian berikut belum memiliki stok. Input stok awal agar varian dapat dibeli di etalase.
                            </p>
                        </div>
                    </div>

                    <ul class="mt-4 divide-y divide-border border-t border-border">
                        @foreach ($menungguAwal as $item)
                            @php
                                $detailVarian = array_filter([
                                    $item['ukuran'],
                                    $item['warna'],
                                    $item['ketebalan'],
                                ]);
                            @endphp

                            <li
                                data-menunggu-stok="{{ $item['id'] }}"
                                class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <span class="block font-semibold text-text">
                                        {{ $item['nama_produk'] ?? '-' }}
                                    </span>
                                    <span class="mt-0.5 block text-xs text-text-muted">
                                        {{ $item['sku'] }}@if ($detailVarian !== []) &middot; {{ implode(' / ', $detailVarian) }}@endif
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    data-stok-awal-buka="{{ $item['id'] }}"
                                    aria-controls="dialog-awal-{{ $item['id'] }}"
                                    aria-expanded="{{ $bukaAwalId === (string) $item['id'] ? 'true' : 'false' }}"
                                    aria-label="Input stok awal {{ $item['sku'] }}"
                                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span>Input Stok Awal</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>

                    {{-- CMP-09: dialog Input Stok Awal per varian berstok 0. --}}
                    @foreach ($menungguAwal as $item)
                        @php
                            $terbuka = $bukaAwalId === (string) $item['id'];
                            $galatStokFisik = $terbuka && $errors->has('stok_fisik');
                            $galatAlasan = $terbuka && $errors->has('alasan');
                            $nilaiStokFisik = $terbuka ? old('stok_fisik') : '';
                            $nilaiAlasan = $terbuka ? old('alasan') : '';
                        @endphp

                        <dialog
                            id="dialog-awal-{{ $item['id'] }}"
                            data-dialog-awal="{{ $item['id'] }}"
                            data-terbuka="{{ $terbuka ? 'true' : 'false' }}"
                            @if ($terbuka) open @endif
                            aria-labelledby="judul-dialog-awal-{{ $item['id'] }}"
                            class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
                        >
                            <div class="p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2
                                            id="judul-dialog-awal-{{ $item['id'] }}"
                                            class="font-heading text-2xl font-medium text-maroon"
                                        >
                                            Input Stok Awal
                                        </h2>
                                        <p class="mt-1 text-sm text-text-muted">
                                            {{ $item['nama_produk'] ?? '-' }} &middot; {{ $item['sku'] }}
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        data-tutup-dialog-awal
                                        aria-label="Tutup"
                                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                                    >
                                        <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <form
                                    method="POST"
                                    action="{{ route('admin.stok.awal', $item['id']) }}"
                                    data-form-stok-awal
                                    class="mt-5"
                                >
                                    @csrf
                                    <input type="hidden" name="_form" value="awal">
                                    <input type="hidden" name="_varian_id" value="{{ $item['id'] }}">

                                    <div>
                                        <label
                                            for="awal-stok-fisik-{{ $item['id'] }}"
                                            class="mb-1.5 block text-sm font-medium text-text"
                                        >
                                            Jumlah Stok Awal <span class="text-danger" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            id="awal-stok-fisik-{{ $item['id'] }}"
                                            name="stok_fisik"
                                            type="number"
                                            inputmode="numeric"
                                            min="1"
                                            step="1"
                                            required
                                            aria-required="true"
                                            aria-describedby="galat-awal-stok-fisik-{{ $item['id'] }}"
                                            @if ($galatStokFisik) aria-invalid="true" @endif
                                            value="{{ $nilaiStokFisik }}"
                                            class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatStokFisik ? 'border-danger' : 'border-border' }}"
                                        >
                                        <p
                                            id="galat-awal-stok-fisik-{{ $item['id'] }}"
                                            data-galat-stok="stok_fisik"
                                            role="alert"
                                            @if (! $galatStokFisik) hidden @endif
                                            class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                        >
                                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            <span data-teks-galat>{{ $galatStokFisik ? $errors->first('stok_fisik') : '' }}</span>
                                        </p>
                                    </div>

                                    <div class="mt-4">
                                        <label
                                            for="awal-alasan-{{ $item['id'] }}"
                                            class="mb-1.5 block text-sm font-medium text-text"
                                        >
                                            Alasan / Catatan <span class="text-danger" aria-hidden="true">*</span>
                                        </label>
                                        <textarea
                                            id="awal-alasan-{{ $item['id'] }}"
                                            name="alasan"
                                            rows="3"
                                            maxlength="255"
                                            required
                                            aria-required="true"
                                            aria-describedby="galat-awal-alasan-{{ $item['id'] }}"
                                            @if ($galatAlasan) aria-invalid="true" @endif
                                            placeholder="Contoh: Stok awal gudang"
                                            class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatAlasan ? 'border-danger' : 'border-border' }}"
                                        >{{ $nilaiAlasan }}</textarea>
                                        <p
                                            id="galat-awal-alasan-{{ $item['id'] }}"
                                            data-galat-stok="alasan"
                                            role="alert"
                                            @if (! $galatAlasan) hidden @endif
                                            class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                        >
                                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            <span data-teks-galat>{{ $galatAlasan ? $errors->first('alasan') : '' }}</span>
                                        </p>
                                    </div>

                                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                        <button
                                            type="button"
                                            data-tutup-dialog-awal
                                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <span data-button-idle class="inline-flex items-center gap-2">
                                                <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                Simpan Stok Awal
                                            </span>
                                            <span data-button-loading hidden class="inline-flex items-center gap-2">
                                                <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                                Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </dialog>
                    @endforeach
                </section>
            @endif

            <p class="mt-4 text-sm text-text-muted">
                Stok Tersedia dihitung otomatis dari Stok Fisik dikurangi Stok Direservasi.
            </p>

            <div
                data-tabel-stok-wrapper
                class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                <div
                    class="relative overflow-x-auto"
                    role="region"
                    aria-label="Tabel stok gudang"
                    tabindex="0"
                >
                    <table class="w-full min-w-[920px] text-left text-sm" data-tabel-stok>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Varian / SKU</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Fisik</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Reservasi</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Tersedia</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Minimum</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                @php
                                    $detailVarian = array_filter([
                                        $item['ukuran'],
                                        $item['warna'],
                                        $item['ketebalan'],
                                    ]);
                                @endphp

                                <tr
                                    data-baris-stok="{{ $item['id'] }}"
                                    data-stok-status="{{ $item['status'] }}"
                                    data-stok-fisik="{{ $item['stok_fisik'] }}"
                                    data-stok-direservasi="{{ $item['stok_direservasi'] }}"
                                    data-stok-tersedia="{{ $item['stok_tersedia'] }}"
                                    data-stok-minimum="{{ $item['stok_minimum'] }}"
                                    class="bg-white align-top transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                >
                                    <td class="px-4 py-3">
                                        <span class="block font-semibold text-text">
                                            {{ $item['nama_produk'] ?? '-' }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-text-muted">{{ $item['sku'] }}</span>
                                        @if ($detailVarian !== [])
                                            <span class="mt-0.5 block text-xs text-text-muted">
                                                {{ implode(' / ', $detailVarian) }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-right text-text tabular-nums">
                                        {{ $item['stok_fisik'] }}
                                    </td>

                                    <td class="px-4 py-3 text-right text-text tabular-nums">
                                        {{ $item['stok_direservasi'] }}
                                    </td>

                                    <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                        {{ $item['stok_tersedia'] }}
                                    </td>

                                    <td class="px-4 py-3 text-right text-text tabular-nums">
                                        {{ $item['stok_minimum'] }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <x-status-chip domain="stok" :status="$item['status']" />
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.stok.kartu', $item['id']) }}"
                                                data-kartu-stok="{{ $item['id'] }}"
                                                aria-label="Kartu stok {{ $item['sku'] }}"
                                                title="Kartu stok"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                            >
                                                <i data-lucide="history" class="h-5 w-5" aria-hidden="true"></i>
                                            </a>
                                            <button
                                                type="button"
                                                data-opname-buka="{{ $item['id'] }}"
                                                aria-controls="dialog-opname-{{ $item['id'] }}"
                                                aria-expanded="false"
                                                aria-label="Stock opname {{ $item['sku'] }}"
                                                title="Stock opname"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                            >
                                                <i data-lucide="clipboard-check" class="h-5 w-5" aria-hidden="true"></i>
                                            </button>
                                            <button
                                                type="button"
                                                data-minimum-buka="{{ $item['id'] }}"
                                                aria-controls="dialog-minimum-{{ $item['id'] }}"
                                                aria-expanded="false"
                                                aria-label="Atur stok minimum {{ $item['sku'] }}"
                                                title="Atur stok minimum"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                            >
                                                <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- CMP-09: dialog Atur Stok Minimum (reorder point) per varian. --}}
            @foreach ($daftar as $item)
                @php
                    $terbukaMin = $bukaMinimumId === (string) $item['id'];
                    $galatMinimum = $terbukaMin && $errors->has('stok_minimum');
                    $nilaiMinimum = $terbukaMin ? old('stok_minimum') : $item['stok_minimum'];
                @endphp

                <dialog
                    id="dialog-minimum-{{ $item['id'] }}"
                    data-dialog-minimum="{{ $item['id'] }}"
                    data-terbuka="{{ $terbukaMin ? 'true' : 'false' }}"
                    @if ($terbukaMin) open @endif
                    aria-labelledby="judul-dialog-minimum-{{ $item['id'] }}"
                    class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
                >
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2
                                    id="judul-dialog-minimum-{{ $item['id'] }}"
                                    class="font-heading text-2xl font-medium text-maroon"
                                >
                                    Atur Stok Minimum
                                </h2>
                                <p class="mt-1 text-sm text-text-muted">
                                    {{ $item['nama_produk'] ?? '-' }} &middot; {{ $item['sku'] }}
                                </p>
                            </div>

                            <button
                                type="button"
                                data-tutup-dialog-minimum
                                aria-label="Tutup"
                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                            >
                                <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('admin.stok.minimum', $item['id']) }}"
                            data-form-stok-minimum
                            class="mt-5"
                        >
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_form" value="minimum">
                            <input type="hidden" name="_varian_id" value="{{ $item['id'] }}">

                            <p class="rounded-input border border-border bg-blush-light/60 px-4 py-3 text-sm text-text">
                                Stok Tersedia saat ini:
                                <span class="font-semibold">{{ $item['stok_tersedia'] }}</span>
                                unit. Status Menipis muncul saat Stok Tersedia sama dengan atau di bawah Stok Minimum.
                            </p>

                            <div class="mt-4">
                                <label
                                    for="minimum-stok-{{ $item['id'] }}"
                                    class="mb-1.5 block text-sm font-medium text-text"
                                >
                                    Stok Minimum (Reorder Point) <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="minimum-stok-{{ $item['id'] }}"
                                    name="stok_minimum"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    required
                                    aria-required="true"
                                    aria-describedby="galat-minimum-stok-{{ $item['id'] }}"
                                    @if ($galatMinimum) aria-invalid="true" @endif
                                    value="{{ $nilaiMinimum }}"
                                    class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatMinimum ? 'border-danger' : 'border-border' }}"
                                >
                                <p
                                    id="galat-minimum-stok-{{ $item['id'] }}"
                                    data-galat-stok="stok_minimum"
                                    role="alert"
                                    @if (! $galatMinimum) hidden @endif
                                    class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                >
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat>{{ $galatMinimum ? $errors->first('stok_minimum') : '' }}</span>
                                </p>
                            </div>

                            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    data-tutup-dialog-minimum
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <span data-button-idle class="inline-flex items-center gap-2">
                                        <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Simpan Minimum
                                    </span>
                                    <span data-button-loading hidden class="inline-flex items-center gap-2">
                                        <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                        Memproses...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </dialog>
            @endforeach

            {{-- CMP-09: dialog Stock Opname (penyesuaian stok fisik) per varian. --}}
            @foreach ($daftar as $item)
                @php
                    $terbukaOpn = $bukaOpnameId === (string) $item['id'];
                    $galatOpnFisik = $terbukaOpn && $errors->has('stok_fisik');
                    $galatOpnAlasan = $terbukaOpn && $errors->has('alasan');
                    $nilaiOpnFisik = $terbukaOpn ? old('stok_fisik') : '';
                    $nilaiOpnAlasan = $terbukaOpn ? old('alasan') : '';
                @endphp

                <dialog
                    id="dialog-opname-{{ $item['id'] }}"
                    data-dialog-opname="{{ $item['id'] }}"
                    data-terbuka="{{ $terbukaOpn ? 'true' : 'false' }}"
                    @if ($terbukaOpn) open @endif
                    aria-labelledby="judul-dialog-opname-{{ $item['id'] }}"
                    class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
                >
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2
                                    id="judul-dialog-opname-{{ $item['id'] }}"
                                    class="font-heading text-2xl font-medium text-maroon"
                                >
                                    Stock Opname
                                </h2>
                                <p class="mt-1 text-sm text-text-muted">
                                    {{ $item['nama_produk'] ?? '-' }} &middot; {{ $item['sku'] }}
                                </p>
                            </div>

                            <button
                                type="button"
                                data-tutup-dialog-opname
                                aria-label="Tutup"
                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                            >
                                <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('admin.stok.opname', $item['id']) }}"
                            data-form-stok-opname
                            class="mt-5"
                        >
                            @csrf
                            <input type="hidden" name="_form" value="opname">
                            <input type="hidden" name="_varian_id" value="{{ $item['id'] }}">

                            <div class="grid gap-2 rounded-input border border-border bg-blush-light/60 px-4 py-3 text-sm text-text sm:grid-cols-2">
                                <p>
                                    Stok Sistem (Fisik):
                                    <strong data-opname-stok-sistem>{{ $item['stok_fisik'] }}</strong>
                                    unit
                                </p>
                                <p>
                                    Stok Direservasi:
                                    <strong>{{ $item['stok_direservasi'] }}</strong>
                                    unit
                                </p>
                                <p class="sm:col-span-2">
                                    Selisih (Aktual &minus; Sistem):
                                    <strong
                                        data-opname-selisih
                                        data-stok-sistem="{{ $item['stok_fisik'] }}"
                                        data-arah="kosong"
                                        aria-live="polite"
                                        class="font-semibold tabular-nums data-[arah=naik]:text-success data-[arah=turun]:text-danger data-[arah=tetap]:text-text"
                                    >&mdash;</strong>
                                    unit
                                </p>
                            </div>

                            <p class="mt-3 text-sm text-text-muted">
                                Stok Fisik akan disesuaikan menjadi angka aktual dan selisihnya dicatat di kartu stok untuk audit.
                            </p>

                            <div class="mt-4">
                                <label
                                    for="opname-stok-fisik-{{ $item['id'] }}"
                                    class="mb-1.5 block text-sm font-medium text-text"
                                >
                                    Stok Fisik Aktual <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="opname-stok-fisik-{{ $item['id'] }}"
                                    name="stok_fisik"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    required
                                    aria-required="true"
                                    aria-describedby="galat-opname-stok-fisik-{{ $item['id'] }}"
                                    @if ($galatOpnFisik) aria-invalid="true" @endif
                                    value="{{ $nilaiOpnFisik }}"
                                    class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatOpnFisik ? 'border-danger' : 'border-border' }}"
                                >
                                <p
                                    id="galat-opname-stok-fisik-{{ $item['id'] }}"
                                    data-galat-stok="stok_fisik"
                                    role="alert"
                                    @if (! $galatOpnFisik) hidden @endif
                                    class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                >
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat>{{ $galatOpnFisik ? $errors->first('stok_fisik') : '' }}</span>
                                </p>
                            </div>

                            <div class="mt-4">
                                <label
                                    for="opname-alasan-{{ $item['id'] }}"
                                    class="mb-1.5 block text-sm font-medium text-text"
                                >
                                    Alasan Penyesuaian <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="opname-alasan-{{ $item['id'] }}"
                                    name="alasan"
                                    rows="3"
                                    maxlength="255"
                                    required
                                    aria-required="true"
                                    aria-describedby="galat-opname-alasan-{{ $item['id'] }}"
                                    @if ($galatOpnAlasan) aria-invalid="true" @endif
                                    placeholder="Contoh: Tiga tas rusak saat pengecekan"
                                    class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatOpnAlasan ? 'border-danger' : 'border-border' }}"
                                >{{ $nilaiOpnAlasan }}</textarea>
                                <p
                                    id="galat-opname-alasan-{{ $item['id'] }}"
                                    data-galat-stok="alasan"
                                    role="alert"
                                    @if (! $galatOpnAlasan) hidden @endif
                                    class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                >
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat>{{ $galatOpnAlasan ? $errors->first('alasan') : '' }}</span>
                                </p>
                            </div>

                            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    data-tutup-dialog-opname
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <span data-button-idle class="inline-flex items-center gap-2">
                                        <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Simpan Opname
                                    </span>
                                    <span data-button-loading hidden class="inline-flex items-center gap-2">
                                        <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                        Memproses...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </dialog>
            @endforeach
            @endif
        @endif
    </div>
@endsection
