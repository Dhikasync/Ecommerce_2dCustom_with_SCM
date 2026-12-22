@extends('layouts.storefront')

@section('title', ($berhasil ? 'Email Berhasil Diubah' : 'Verifikasi Email Gagal').' — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        <div class="mx-auto flex w-full max-w-[640px] flex-col items-center px-4 py-12 md:px-6 lg:py-16">
            <div
                data-verifikasi-email
                data-status="{{ $berhasil ? 'berhasil' : 'gagal' }}"
                class="w-full rounded-card border border-border bg-white p-6 text-center shadow-card md:p-10"
            >
                <span
                    aria-hidden="true"
                    class="inline-flex h-16 w-16 items-center justify-center rounded-full {{ $berhasil ? 'bg-success/10 text-success' : 'bg-danger/5 text-danger' }}"
                >
                    <i data-lucide="{{ $berhasil ? 'circle-check' : 'circle-alert' }}" class="h-8 w-8"></i>
                </span>

                <h1 class="mt-4 font-heading text-[32px] leading-tight font-medium {{ $berhasil ? 'text-maroon' : 'text-text' }}">
                    {{ $berhasil ? 'Email Berhasil Diubah' : 'Verifikasi Email Gagal' }}
                </h1>

                <p class="mt-2 text-base text-text-muted">{{ $pesan }}</p>

                @if ($berhasil && filled($email))
                    <p class="mt-1 break-words text-base font-medium text-text">{{ $email }}</p>
                @endif

                <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                    @auth
                        <a
                            href="{{ route('profil.tampil') }}"
                            data-varian="primary"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                        >
                            Kembali ke Profil
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            data-varian="primary"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                        >
                            Masuk ke Akun
                        </a>
                    @endauth

                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon px-6 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                    >
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </main>

    <x-storefront-footer />
@endsection
