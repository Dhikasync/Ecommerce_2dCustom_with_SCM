@extends('layouts.storefront')

@section('title', ($judul ?? 'Editor Desain Tidak Tersedia').' — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        <div class="mx-auto w-full max-w-[1280px] px-4 py-12 md:px-6 lg:px-8">
            <div
                data-editor-gagal
                role="alert"
                class="mx-auto max-w-xl rounded-card border border-border bg-white p-6 text-center shadow-card md:p-10"
            >
                <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-pill bg-blush-light text-maroon">
                    <i data-lucide="triangle-alert" class="h-7 w-7" aria-hidden="true"></i>
                </span>
                <h1 class="mt-4 font-heading text-[28px] leading-tight font-medium text-maroon md:text-[32px]">
                    {{ $judul ?? 'Editor Desain Tidak Tersedia' }}
                </h1>
                <p class="mt-2 text-base text-text-muted">{{ $pesan }}</p>

                <a
                    href="{{ $kembaliUrl }}"
                    class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Kembali
                </a>
            </div>
        </div>
    </main>

    <x-storefront-footer />
@endsection
