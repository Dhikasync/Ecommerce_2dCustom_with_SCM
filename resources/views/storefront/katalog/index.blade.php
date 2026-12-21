@extends('layouts.storefront')

@section('title', 'Katalog Produk — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        <div class="mx-auto w-full max-w-[1280px] px-4 py-8 md:px-6 lg:px-8 lg:py-10">
            <header>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">Katalog Produk</h1>
                <p class="mt-2 max-w-xl text-base text-text-muted">
                    Paper bag, pouch, box kemasan, dan totebag. Pilih yang siap pakai, atau buat desainmu sendiri.
                </p>
            </header>

            @if ($produk->isEmpty() && $pesanKosong === 'Belum ada produk tersedia')
                <x-empty-state judul="Belum ada produk tersedia" pesan="Produk yang tersedia akan tampil di sini." />
            @else
                <form
                    method="GET"
                    action="{{ route('home') }}"
                    data-filter-form
                    data-saran-url="{{ route('katalog.index') }}"
                    class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-[240px_minmax(0,1fr)] lg:grid-cols-[280px_minmax(0,1fr)]"
                >
                    <div
                        data-filter-sheet-overlay
                        class="pointer-events-none fixed inset-0 z-40 bg-maroon-deep/40 opacity-0 transition-opacity duration-200 ease-out md:hidden"
                        aria-hidden="true"
                    ></div>

                    <aside
                        id="filter-produk"
                        data-filter-panel
                        aria-label="Filter produk"
                        class="invisible fixed inset-x-0 bottom-0 z-50 max-h-[85vh] translate-y-full overflow-y-auto rounded-t-card border border-border bg-white p-5 opacity-0 shadow-card transition duration-200 ease-out md:static md:z-auto md:visible md:max-h-none md:translate-y-0 md:overflow-visible md:rounded-card md:opacity-100"
                    >
                        <div class="flex items-center justify-between md:hidden">
                            <h2 class="font-heading text-2xl font-medium text-maroon">Filter</h2>
                            <button
                                type="button"
                                data-filter-sheet-close
                                aria-label="Tutup filter"
                                class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                        </div>
                        <h2 class="hidden font-heading text-2xl font-medium text-maroon md:block">Filter</h2>

                        <fieldset class="mt-5">
                            <legend class="text-sm font-semibold text-text">Kategori</legend>
                            <div class="mt-2 space-y-1">
                                @foreach ($kategori as $item)
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-base text-text">
                                        <input
                                            type="checkbox"
                                            name="kategori_id[]"
                                            value="{{ $item->id }}"
                                            @checked(in_array((string) $item->id, $filter['kategori_id'], true))
                                            class="h-5 w-5 rounded-sm border-border accent-maroon"
                                        >
                                        <span>{{ $item->nama }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="mt-5">
                            <legend class="text-sm font-semibold text-text">Jenis Produk</legend>
                            <div class="mt-2 space-y-1">
                                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-base text-text">
                                    <input
                                        type="radio"
                                        name="jenis"
                                        value=""
                                        @checked(! in_array($filter['jenis'], ['jadi', 'custom'], true))
                                        class="h-5 w-5 border-border accent-maroon"
                                    >
                                    <span>Semua</span>
                                </label>
                                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-base text-text">
                                    <input
                                        type="radio"
                                        name="jenis"
                                        value="jadi"
                                        @checked($filter['jenis'] === 'jadi')
                                        class="h-5 w-5 border-border accent-maroon"
                                    >
                                    <span>Produk Jadi</span>
                                </label>
                                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-base text-text">
                                    <input
                                        type="radio"
                                        name="jenis"
                                        value="custom"
                                        @checked($filter['jenis'] === 'custom')
                                        class="h-5 w-5 border-border accent-maroon"
                                    >
                                    <span>Produk Custom</span>
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="mt-5">
                            <legend class="text-sm font-semibold text-text">Harga (Rp)</legend>
                            <div class="mt-2 grid grid-cols-2 gap-3">
                                <label class="block">
                                    <span class="text-xs font-medium text-text-muted">Harga Minimum</span>
                                    <input
                                        type="number"
                                        name="harga_min"
                                        min="0"
                                        step="1000"
                                        inputmode="numeric"
                                        value="{{ $filter['harga_min'] }}"
                                        placeholder="0"
                                        class="mt-1 h-12 min-h-[44px] w-full rounded-input border border-border bg-white px-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none"
                                    >
                                </label>
                                <label class="block">
                                    <span class="text-xs font-medium text-text-muted">Harga Maksimum</span>
                                    <input
                                        type="number"
                                        name="harga_max"
                                        min="0"
                                        step="1000"
                                        inputmode="numeric"
                                        value="{{ $filter['harga_max'] }}"
                                        placeholder="Tanpa batas"
                                        class="mt-1 h-12 min-h-[44px] w-full rounded-input border border-border bg-white px-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none"
                                    >
                                </label>
                            </div>
                        </fieldset>

                        <a
                            href="{{ route('home') }}"
                            data-reset-filter
                            class="mt-6 inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            <i data-lucide="refresh-cw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Reset Filter
                        </a>
                    </aside>

                    <section aria-label="Daftar produk" class="min-w-0">
                        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                            <p class="text-sm text-text-muted" data-jumlah-produk aria-live="polite">@if ($produk->lastPage() > 1)Menampilkan {{ $produk->firstItem() }}–{{ $produk->lastItem() }} dari {{ $produk->total() }} produk @else Menampilkan {{ $produk->total() }} produk @endif</p>

                            <div class="flex flex-wrap items-end gap-3">
                                <button
                                    type="button"
                                    data-filter-sheet-toggle
                                    aria-controls="filter-produk"
                                    aria-expanded="false"
                                    class="inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light md:hidden"
                                >
                                    <i data-lucide="funnel" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Filter
                                </button>

                                <div class="flex w-full flex-col gap-1 sm:w-60">
                                    <label for="cari-produk" class="text-sm font-medium text-text">Cari Produk</label>
                                    <div class="relative">
                                        <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-text-muted" aria-hidden="true"></i>
                                        <input
                                            type="search"
                                            id="cari-produk"
                                            name="q"
                                            data-cari-produk
                                            value="{{ $filter['q'] }}"
                                            placeholder="Cari produk"
                                            role="combobox"
                                            aria-autocomplete="list"
                                            aria-controls="saran-produk"
                                            aria-expanded="false"
                                            class="h-12 min-h-[44px] w-full rounded-pill border border-border bg-white pl-11 pr-12 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none"
                                        >
                                        <button
                                            type="button"
                                            data-hapus-cari
                                            aria-label="Hapus pencarian"
                                            @if ($filter['q'] === '') hidden @endif
                                            class="absolute right-0 top-1/2 inline-flex h-12 min-h-[44px] w-12 min-w-[44px] -translate-y-1/2 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:text-maroon"
                                        >
                                            <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                                        </button>

                                        <div
                                            id="saran-produk"
                                            data-saran-produk
                                            role="listbox"
                                            aria-label="Saran produk"
                                            hidden
                                            class="absolute left-0 right-0 top-full z-20 mt-2 overflow-hidden rounded-input border border-border bg-white shadow-card"
                                        ></div>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-1">
                                    <label for="urut-produk" class="text-sm font-medium text-text">Urutkan</label>
                                    <select
                                        id="urut-produk"
                                        name="urut"
                                        data-urut-produk
                                        class="h-12 min-h-[44px] rounded-input border border-border bg-white px-3 text-base text-text focus:border-maroon focus:outline-none"
                                    >
                                        <option value="" @selected(! in_array($filter['urut'], ['harga_asc', 'harga_desc', 'terbaru', 'terlaris'], true))>Nama Produk</option>
                                        <option value="harga_asc" @selected($filter['urut'] === 'harga_asc')>Termurah</option>
                                        <option value="harga_desc" @selected($filter['urut'] === 'harga_desc')>Termahal</option>
                                        <option value="terbaru" @selected($filter['urut'] === 'terbaru')>Terbaru</option>
                                        <option value="terlaris" @selected($filter['urut'] === 'terlaris')>Terlaris</option>
                                    </select>
                                </div>

                                <button
                                    type="submit"
                                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill bg-maroon px-4 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                                >
                                    Terapkan
                                </button>
                            </div>
                        </div>

                        <div data-katalog-hasil>
                            @include('storefront.katalog._hasil')
                        </div>

                        <div data-katalog-skeleton hidden>
                            <x-skeleton type="card" :jumlah="6" />
                        </div>
                    </section>
                </form>
            @endif
        </div>
    </main>

    <x-storefront-footer />
@endsection
