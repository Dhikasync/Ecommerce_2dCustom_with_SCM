@extends('layouts.storefront')

@section('title', 'Pesanan Saya — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        @php
            $formatRupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
            $formatWaktu = fn (?string $iso): string => $iso === null
                ? ''
                : \Illuminate\Support\Carbon::parse($iso)
                    ->timezone('Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('j F Y, H:i').' WIB';
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10">
            <div data-halaman-pesanan>
                @if (session('error'))
                    <div
                        data-flash-error
                        role="alert"
                        class="mb-4 flex items-start gap-2 rounded-card border border-danger/30 bg-white p-4 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                    <ol class="flex flex-wrap items-center gap-1.5">
                        <li>
                            <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                Beranda
                            </a>
                        </li>
                        <li aria-hidden="true">/</li>
                        <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                            Pesanan Saya
                        </li>
                    </ol>
                </nav>

                <header>
                    <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                        Pesanan Saya
                    </h1>
                    <p class="mt-2 max-w-xl text-base text-text-muted">
                        Pantau status dan riwayat seluruh pesanan Anda.
                    </p>
                </header>

                {{-- FR-ORDR-01 #1: filter hanya status pesanan, bukan status desain. --}}
                <nav aria-label="Filter status pesanan" data-filter-status class="mt-6 flex flex-wrap gap-2">
                    <a
                        href="{{ route('pesanan.index') }}"
                        @if ($statusAktif === null)
                            aria-current="page"
                            class="inline-flex min-h-[44px] items-center rounded-pill border border-maroon bg-maroon px-4 text-sm font-medium text-white"
                        @else
                            class="inline-flex min-h-[44px] items-center rounded-pill border border-border bg-white px-4 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon/50 hover:text-maroon"
                        @endif
                    >
                        Semua
                    </a>
                    @foreach ($filter as $nilai => $label)
                        <a
                            href="{{ route('pesanan.index', ['status' => $nilai]) }}"
                            @if ($statusAktif === $nilai)
                                aria-current="page"
                                class="inline-flex min-h-[44px] items-center rounded-pill border border-maroon bg-maroon px-4 text-sm font-medium text-white"
                            @else
                                class="inline-flex min-h-[44px] items-center rounded-pill border border-border bg-white px-4 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon/50 hover:text-maroon"
                            @endif
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>

                @if (count($daftar) === 0)
                    @if ($adaPesananLain)
                        <div
                            data-filter-kosong
                            class="mt-8 rounded-card border border-border bg-white px-6 py-10 text-center"
                        >
                            <p class="text-base text-text-muted">Tidak ada pesanan dengan status ini.</p>
                            <a
                                href="{{ route('pesanan.index') }}"
                                class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                Lihat Semua Pesanan
                            </a>
                        </div>
                    @else
                        <div data-pesanan-kosong class="mt-6">
                            <x-empty-state
                                judul="Belum ada pesanan"
                                pesan="Yuk, mulai belanja dan buat pesanan pertama Anda."
                            >
                                <a
                                    href="{{ route('home') }}"
                                    data-jelajahi-katalog
                                    class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                                >
                                    <i data-lucide="store" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Jelajahi Katalog
                                </a>
                            </x-empty-state>
                        </div>
                    @endif
                @else
                    <ul class="mt-6 space-y-4">
                        @foreach ($daftar as $pesanan)
                            <li>
                                <article
                                    data-kartu-pesanan
                                    data-nomor-pesanan="{{ $pesanan['nomor_pesanan'] }}"
                                    class="rounded-card border border-border bg-white p-4 shadow-card transition duration-200 ease-out hover:shadow-card-hover md:p-5"
                                >
                                    <div class="flex flex-col gap-4 sm:flex-row">
                                        <div class="shrink-0">
                                            @if ($pesanan['thumbnail'])
                                                <img
                                                    src="{{ $pesanan['thumbnail'] }}"
                                                    alt="Gambar pesanan {{ $pesanan['nomor_pesanan'] }}"
                                                    class="h-20 w-20 rounded-input border border-border object-cover"
                                                >
                                            @else
                                                {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                                                <div
                                                    role="img"
                                                    aria-label="Gambar produk tidak tersedia"
                                                    data-gambar-kosong
                                                    class="h-20 w-20 rounded-input bg-border"
                                                ></div>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <a
                                                        href="{{ route('pesanan.show', $pesanan['nomor_pesanan']) }}"
                                                        class="inline-flex min-h-[44px] items-center font-heading text-xl leading-snug font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                    >
                                                        {{ $pesanan['nomor_pesanan'] }}
                                                    </a>
                                                    <p class="text-sm text-text-muted">
                                                        {{ $formatWaktu($pesanan['dibuat_pada']) }}
                                                    </p>
                                                </div>

                                                <div class="text-right">
                                                    <p class="text-xs text-text-muted">Total</p>
                                                    <p class="text-lg font-semibold text-maroon">
                                                        {{ $formatRupiah($pesanan['total']) }}
                                                    </p>
                                                    <p class="text-xs text-text-muted">
                                                        {{ $pesanan['jumlah_item'] }} item
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                                <x-status-chip domain="pesanan" :status="$pesanan['status']" />
                                                <x-status-chip domain="pembayaran" :status="$pesanan['status_pembayaran']" />
                                                <x-status-chip domain="desain" :status="$pesanan['status_desain']" />
                                            </div>

                                            @if ($pesanan['status_desain'] === 'perlu_revisi')
                                                <div class="mt-3">
                                                    <a
                                                        href="{{ route('pesanan.show', $pesanan['nomor_pesanan']) }}"
                                                        class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-maroon underline underline-offset-4 transition-colors duration-200 ease-out hover:text-maroon-hover"
                                                    >
                                                        <i data-lucide="message-circle" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                        Revisi Desain
                                                    </a>
                                                </div>
                                            @endif

                                            @if ($pesanan['status'] === 'dibatalkan' && $pesanan['alasan_pembatalan'])
                                                <p class="mt-2 text-sm text-text-muted">
                                                    Alasan pembatalan: {{ $pesanan['alasan_pembatalan'] }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </main>

    <x-storefront-footer />
@endsection
