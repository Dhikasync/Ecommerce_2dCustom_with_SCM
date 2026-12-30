@extends('layouts.admin')

@section('title', 'Dashboard Admin SCM — Nichibag.id')

@section('bagian', 'Dashboard SCM')

@section('content')
    <div data-halaman-dashboard-scm class="mx-auto max-w-7xl">
        {{-- CMP-11: skeleton kartu ringkasan saat periode keuangan diganti. --}}
        <div data-dashboard-scm-skeleton hidden>
            <x-skeleton type="dashboard-scm" label="Memuat dashboard SCM" />
        </div>

        <div data-dashboard-scm-konten>
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Dashboard Admin SCM
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Ringkasan kondisi stok, Purchase Order, dan keuangan gudang.
            </p>
        </header>

        <section data-ringkasan-stok aria-labelledby="judul-ringkasan-stok" class="mt-8">
            <h2 id="judul-ringkasan-stok" class="font-heading text-2xl font-medium text-maroon">
                Ringkasan Stok
            </h2>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($ringkasanStok as $status => $jumlah)
                    @php
                        $label = \App\Support\LabelStatus::stok($status);
                    @endphp

                    <a
                        href="{{ route('admin.stok.index', ['status' => $status]) }}"
                        data-kartu-stok="{{ $status }}"
                        data-nilai="{{ $jumlah }}"
                        class="group flex min-h-[44px] flex-col justify-between gap-4 rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                                <i data-lucide="{{ $label['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                            </span>
                            <i
                                data-lucide="arrow-right"
                                class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon"
                                aria-hidden="true"
                            ></i>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-text-muted">Varian {{ $label['label'] }}</p>
                            <p class="mt-1 font-heading text-4xl font-medium text-maroon">{{ $jumlah }}</p>
                            <div class="mt-2">
                                <x-status-chip domain="stok" :status="$status" />
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div data-daftar-stok-kritis class="mt-8">
                <h3 class="font-heading text-xl font-medium text-maroon">
                    Varian Menipis / Habis Teratas
                </h3>

                @if ($varianKritis === [])
                    <p
                        data-daftar-stok-kritis-kosong
                        class="mt-3 rounded-card border border-border bg-blush-light px-4 py-3 text-sm text-text-muted"
                    >
                        Tidak ada varian berstatus menipis atau habis.
                    </p>
                @else
                    <ul class="mt-3 divide-y divide-border overflow-hidden rounded-card border border-border bg-white shadow-card">
                        @foreach ($varianKritis as $item)
                            @php
                                $detailVarian = array_filter([
                                    $item['ukuran'],
                                    $item['warna'],
                                    $item['ketebalan'],
                                ]);
                            @endphp

                            <li>
                                <a
                                    href="{{ route('admin.stok.kartu', $item['id']) }}"
                                    data-varian-kritis="{{ $item['id'] }}"
                                    data-status="{{ $item['status'] }}"
                                    class="group flex min-h-[44px] flex-col gap-3 p-4 transition-colors duration-200 ease-out hover:bg-blush-light/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-inset sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="min-w-0">
                                        <span class="block font-semibold text-text">
                                            {{ $item['nama_produk'] ?? '-' }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-text-muted">
                                            {{ $item['sku'] }}@if ($detailVarian !== []) &middot; {{ implode(' / ', $detailVarian) }}@endif
                                        </span>
                                        <span class="mt-1 block text-xs text-text-muted">
                                            Tersedia {{ $item['stok_tersedia'] }} &middot; Minimum {{ $item['stok_minimum'] }}
                                        </span>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <x-status-chip domain="stok" :status="$item['status']" />
                                        <i
                                            data-lucide="arrow-right"
                                            class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section data-menunggu-stok-awal aria-labelledby="judul-menunggu-stok-awal" class="mt-8">
            <h2 id="judul-menunggu-stok-awal" class="font-heading text-2xl font-medium text-maroon">
                Varian Menunggu Stok Awal
            </h2>
            <p class="mt-1 text-sm text-text-muted">
                Varian baru berstok 0 yang perlu diinput stok awalnya agar dapat dibeli di etalase.
            </p>

            @if ($menungguStokAwal === [])
                <p
                    data-menunggu-stok-awal-kosong
                    class="mt-3 rounded-card border border-border bg-blush-light px-4 py-3 text-sm text-text-muted"
                >
                    Tidak ada varian yang menunggu stok awal.
                </p>
            @else
                <ul class="mt-3 divide-y divide-border overflow-hidden rounded-card border border-border bg-white shadow-card">
                    @foreach ($menungguStokAwal as $item)
                        @php
                            $detailVarian = array_filter([
                                $item['ukuran'],
                                $item['warna'],
                                $item['ketebalan'],
                            ]);
                        @endphp

                        <li
                            data-menunggu-awal-dashboard="{{ $item['id'] }}"
                            class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0">
                                <span class="block font-semibold text-text">
                                    {{ $item['nama_produk'] ?? '-' }}
                                </span>
                                <span class="mt-0.5 block text-xs text-text-muted">
                                    {{ $item['sku'] }}@if ($detailVarian !== []) &middot; {{ implode(' / ', $detailVarian) }}@endif
                                </span>
                                <span class="mt-1 block text-xs text-text-muted">
                                    Stok Fisik {{ $item['stok_fisik'] }}
                                </span>
                            </div>

                            <a
                                href="{{ route('admin.stok.index', ['awal' => $item['id']]) }}"
                                data-input-stok-awal="{{ $item['id'] }}"
                                aria-label="Input stok awal {{ $item['sku'] }}"
                                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span>Input Stok Awal</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section data-ringkasan-po aria-labelledby="judul-ringkasan-po" class="mt-8">
            <h2 id="judul-ringkasan-po" class="font-heading text-2xl font-medium text-maroon">
                Ringkasan Purchase Order
            </h2>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($ringkasanPo as $status => $jumlah)
                    @php
                        $label = \App\Support\LabelStatus::po($status);
                    @endphp

                    <a
                        href="{{ route('admin.purchase-order.index', ['status' => $status]) }}"
                        data-kartu-po="{{ $status }}"
                        data-nilai="{{ $jumlah }}"
                        class="group flex min-h-[44px] flex-col justify-between gap-4 rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                                <i data-lucide="{{ $label['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                            </span>
                            <i
                                data-lucide="arrow-right"
                                class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon"
                                aria-hidden="true"
                            ></i>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-chip domain="po" :status="$status" />
                            </div>
                            <p class="mt-2 font-heading text-4xl font-medium text-maroon">{{ $jumlah }}</p>
                        </div>
                    </a>
                @endforeach

                <a
                    href="{{ route('admin.purchase-order.index', ['lewat_estimasi' => 1]) }}"
                    data-kartu-po="lewat_estimasi"
                    data-nilai="{{ $poLewatEstimasi }}"
                    class="group flex min-h-[44px] flex-col justify-between gap-4 rounded-card border border-warning/40 bg-warning/5 p-5 shadow-card transition duration-200 ease-out hover:border-warning focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-warning focus-visible:ring-offset-2 sm:col-span-2 xl:col-span-5 xl:flex-row xl:items-center xl:gap-6"
                >
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-input bg-warning/10 text-warning">
                            <i data-lucide="triangle-alert" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-sm font-medium text-text-muted">PO Melewati Estimasi</p>
                            <p class="mt-1 text-xs text-text-muted">
                                PO Diproses Distributor yang estimasi tanggal datangnya sudah terlewati
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 xl:justify-end">
                        <p class="font-heading text-4xl font-medium text-warning">{{ $poLewatEstimasi }}</p>
                        <i
                            data-lucide="arrow-right"
                            class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-warning"
                            aria-hidden="true"
                        ></i>
                    </div>
                </a>
            </div>
        </section>

        <section data-ringkasan-keuangan aria-labelledby="judul-ringkasan-keuangan" class="mt-8">
            <h2 id="judul-ringkasan-keuangan" class="font-heading text-2xl font-medium text-maroon">
                Ringkasan Keuangan
            </h2>

            @php
                $formatRupiah = fn (int $nilai): string => ($nilai < 0 ? '-Rp ' : 'Rp ').number_format(abs($nilai), 0, ',', '.');
                $tautanLaporan = route('admin.laporan-keuangan.index', [
                    'dari' => $periode['dari']->toDateString(),
                    'sampai' => $periode['sampai']->toDateString(),
                ]);
                $kartuKeuangan = [
                    [
                        'kunci' => 'pemasukan',
                        'label' => 'Pemasukan',
                        'nilai' => $ringkasanKeuangan['pemasukan'],
                        'keterangan' => 'Pembayaran Lunas pada periode ini',
                        'ikon' => 'credit-card',
                    ],
                    [
                        'kunci' => 'pengeluaran',
                        'label' => 'Pengeluaran',
                        'nilai' => $ringkasanKeuangan['pengeluaran'],
                        'keterangan' => 'PO selesai dengan jumlah aktual diterima',
                        'ikon' => 'package',
                    ],
                    [
                        'kunci' => 'laba-kotor',
                        'label' => 'Laba Kotor',
                        'nilai' => $ringkasanKeuangan['laba_kotor'],
                        'keterangan' => 'Pemasukan + koreksi refund - pengeluaran',
                        'ikon' => 'chart-line',
                    ],
                ];
            @endphp

            <div class="mt-4 flex flex-col gap-4 rounded-card border border-border bg-white p-4 shadow-card lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-sm font-medium text-text-muted">Periode</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2" role="group" aria-label="Pilih periode ringkasan keuangan">
                        @foreach (['hari_ini', '7_hari', '30_hari'] as $pilihan)
                            @php $aktifPeriode = $periode['jenis'] === $pilihan; @endphp
                            <a
                                href="{{ route('admin.scm.dashboard', ['periode' => $pilihan]) }}"
                                data-pilih-periode-keuangan="{{ $pilihan }}"
                                @if ($aktifPeriode) aria-current="true" @endif
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2 {{ $aktifPeriode ? 'border-maroon bg-maroon text-white' : 'border-border bg-white text-text hover:border-maroon hover:text-maroon' }}"
                            >
                                {{ \App\Support\PeriodePenjualan::PILIHAN[$pilihan] }}
                            </a>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-text-muted" data-periode-keuangan-aktif>
                        {{ $periode['label'] }} &middot; {{ $periode['dari']->format('d/m/Y') }}&ndash;{{ $periode['sampai']->format('d/m/Y') }}
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.scm.dashboard') }}" data-form-periode-keuangan class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <input type="hidden" name="periode" value="rentang">
                    <div>
                        <label for="keuangan-dari" class="block text-xs font-medium text-text-muted">Dari tanggal</label>
                        <input
                            type="date"
                            id="keuangan-dari"
                            name="dari"
                            value="{{ $periode['dari']->toDateString() }}"
                            class="mt-1 block min-h-[44px] w-full rounded-input border border-border bg-white px-3 text-sm text-text transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon sm:w-40"
                        >
                    </div>
                    <div>
                        <label for="keuangan-sampai" class="block text-xs font-medium text-text-muted">Sampai tanggal</label>
                        <input
                            type="date"
                            id="keuangan-sampai"
                            name="sampai"
                            value="{{ $periode['sampai']->toDateString() }}"
                            class="mt-1 block min-h-[44px] w-full rounded-input border border-border bg-white px-3 text-sm text-text transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon sm:w-40"
                        >
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill bg-maroon px-5 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        Terapkan
                    </button>
                </form>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($kartuKeuangan as $kartu)
                    <a
                        href="{{ $tautanLaporan }}"
                        data-kartu-keuangan="{{ $kartu['kunci'] }}"
                        data-nilai="{{ $kartu['nilai'] }}"
                        class="group flex min-h-[44px] flex-col justify-between gap-4 rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                                <i data-lucide="{{ $kartu['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                            </span>
                            <i
                                data-lucide="arrow-right"
                                class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon"
                                aria-hidden="true"
                            ></i>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-text-muted">{{ $kartu['label'] }}</p>
                            <p class="mt-1 font-heading text-2xl font-medium break-words tabular-nums {{ $kartu['nilai'] < 0 ? 'text-danger' : 'text-maroon' }}">
                                {{ $formatRupiah($kartu['nilai']) }}
                            </p>
                            <p class="mt-1 text-xs text-text-muted">{{ $kartu['keterangan'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
        </div>
    </div>
@endsection
