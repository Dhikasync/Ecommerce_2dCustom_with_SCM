@extends('layouts.storefront')

@section('title', 'Produk tidak ditemukan — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        <div class="mx-auto w-full max-w-[720px] px-4 py-12 md:px-6 lg:px-8 lg:py-16">
            <x-empty-state judul="Produk tidak ditemukan" pesan="Produk yang Anda cari tidak tersedia atau sudah tidak aktif.">
                <a
                    href="{{ route('home') }}"
                    class="mt-6 inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Kembali ke Katalog
                </a>
            </x-empty-state>
        </div>
    </main>

    <x-storefront-footer />
@endsection
