@extends($layout)

@section('title', 'Notifikasi — Nichibag.id')

@if ($layout === 'layouts.admin')
    @section('bagian', 'Notifikasi')
@endif

@section('content')
    @php
        $adminLayout = $layout === 'layouts.admin';
        $kelasJenis = [
            'sukses' => 'bg-success/10 text-success',
            'peringatan' => 'bg-warning/10 text-warning',
            'info' => 'bg-info/10 text-info',
        ];
        $adaFilter = $filter['belum_dibaca'] || $filter['tipe'] !== null;
    @endphp

    @unless ($adminLayout)
        <a
            href="#konten-utama"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
        >
            Lewati ke konten utama
        </a>

        <x-storefront-header />

        <main id="konten-utama" class="min-h-screen bg-ivory">
    @endunless

    <div
        data-halaman-notifikasi
        @class([
            'mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10' => ! $adminLayout,
            'mx-auto max-w-4xl' => $adminLayout,
        ])
    >
        @if (! $adminLayout)
            <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li>
                        <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                            Beranda
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                        Notifikasi
                    </li>
                </ol>
            </nav>
        @endif

        @if (session('success') && ! $adminLayout)
            <div
                data-flash-success
                role="status"
                class="mb-4 flex items-start gap-2 rounded-card border border-success/30 bg-white p-4 text-sm text-success"
            >
                <i data-lucide="circle-check" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Notifikasi
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    @if ($jumlahBelumDibaca > 0)
                        {{ $jumlahBelumDibaca }} notifikasi belum dibaca.
                    @else
                        Semua notifikasi sudah dibaca.
                    @endif
                </p>
            </div>

            @if ($jumlahBelumDibaca > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    @method('PUT')
                    <button
                        type="submit"
                        data-tandai-semua-dibaca
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        <i data-lucide="check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </header>

        <nav
            aria-label="Filter notifikasi"
            data-filter-notifikasi
            data-filter-notifikasi-aktif="{{ $filter['belum_dibaca'] ? 'belum_dibaca' : 'semua' }}"
            class="mt-6 flex flex-wrap gap-2"
        >
            <a
                href="{{ route('notifikasi.index') }}"
                @if (! $filter['belum_dibaca'])
                    aria-current="page"
                    class="inline-flex min-h-[44px] items-center rounded-pill border border-maroon bg-maroon px-4 text-sm font-medium text-white"
                @else
                    class="inline-flex min-h-[44px] items-center rounded-pill border border-border bg-white px-4 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon/50 hover:text-maroon"
                @endif
            >
                Semua
            </a>
            <a
                href="{{ route('notifikasi.index', ['belum_dibaca' => 1]) }}"
                @if ($filter['belum_dibaca'])
                    aria-current="page"
                    class="inline-flex min-h-[44px] items-center rounded-pill border border-maroon bg-maroon px-4 text-sm font-medium text-white"
                @else
                    class="inline-flex min-h-[44px] items-center rounded-pill border border-border bg-white px-4 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon/50 hover:text-maroon"
                @endif
            >
                Belum dibaca
            </a>
        </nav>

        @if (count($daftar) === 0)
            @if ($adaFilter)
                <div
                    data-filter-kosong
                    class="mt-8 rounded-card border border-border bg-white px-6 py-10 text-center"
                >
                    <p class="text-base text-text-muted">
                        Tidak ada notifikasi yang cocok dengan filter ini.
                    </p>
                    <a
                        href="{{ route('notifikasi.index') }}"
                        class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        Lihat Semua Notifikasi
                    </a>
                </div>
            @else
                <x-empty-state
                    judul="Belum ada notifikasi"
                    pesan="Kabar tentang pesanan, pembayaran, dan desain Anda akan muncul di sini."
                >
                    @if ($peran === 'admin_scm')
                        <a
                            href="{{ route('admin.stok.index') }}"
                            class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                        >
                            <i data-lucide="boxes" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Buka Stok Gudang
                        </a>
                    @elseif ($peran === 'admin_ecommerce')
                        <a
                            href="{{ route('admin.pesanan.index') }}"
                            class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                        >
                            <i data-lucide="shopping-bag" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Buka Antrian Pesanan
                        </a>
                    @else
                        <a
                            href="{{ route('home') }}"
                            class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                        >
                            <i data-lucide="store" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Jelajahi Katalog
                        </a>
                    @endif
                </x-empty-state>
            @endif
        @else
            <ul class="mt-6 space-y-3">
                @foreach ($daftar as $item)
                    <li>
                        <article
                            data-notifikasi-id="{{ $item['id'] }}"
                            data-jenis-notifikasi="{{ $item['jenis'] }}"
                            class="rounded-card border p-4 shadow-card md:p-5 {{ $item['is_dibaca'] ? 'border-border bg-white' : 'border-maroon/30 bg-blush-light/50' }}"
                        >
                            <div class="flex items-start gap-3 md:gap-4">
                                <span
                                    data-ikon-notifikasi="{{ $item['ikon'] }}"
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-pill {{ $kelasJenis[$item['jenis']] ?? 'bg-info/10 text-info' }}"
                                >
                                    <i data-lucide="{{ $item['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <h2 class="font-heading text-lg leading-snug font-medium text-maroon">
                                            {{ $item['judul'] }}
                                        </h2>

                                        @if ($item['is_dibaca'])
                                            <span class="inline-flex h-7 items-center rounded-pill border border-border bg-border/30 px-3 text-xs font-semibold text-text-muted">
                                                Sudah dibaca
                                            </span>
                                        @else
                                            <span class="inline-flex h-7 items-center rounded-pill border border-maroon/30 bg-white px-3 text-xs font-semibold text-maroon">
                                                Belum dibaca
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-1 text-sm leading-relaxed text-text">
                                        {{ $item['pesan'] }}
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                                        <span class="inline-flex items-center gap-1.5 text-xs text-text-muted">
                                            <i data-lucide="clock" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            {{ $item['waktu'] }}
                                        </span>

                                        <a
                                            href="{{ $item['tautan'] }}"
                                            data-tautan-notifikasi="{{ $item['tautan'] }}"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-maroon underline underline-offset-4 transition-colors duration-200 ease-out hover:text-maroon-hover"
                                        >
                                            Lihat detail
                                            <i data-lucide="arrow-right" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        </a>

                                        @if (! $item['is_dibaca'])
                                            <form method="POST" action="{{ route('notifikasi.baca', $item['id']) }}">
                                                @csrf
                                                @method('PUT')
                                                <button
                                                    type="submit"
                                                    data-tandai-dibaca="{{ $item['id'] }}"
                                                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-pill border border-border bg-white px-4 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                                                >
                                                    <i data-lucide="check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Tandai dibaca
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @unless ($adminLayout)
        </main>

        <x-storefront-footer />
    @endunless
@endsection
