@php
    $pengguna = auth()->user();
    $peran = $pengguna?->role;
    $admin = in_array($peran, ['admin_ecommerce', 'admin_scm'], true);
    $layout = $admin ? 'layouts.admin' : 'layouts.storefront';

    // S-LINTAS 403: tombol kembali mengikuti halaman utama tiap peran.
    $tujuan = match ($peran) {
        'admin_ecommerce' => route('admin.pesanan.index'),
        'admin_scm' => route('admin.stok.index'),
        default => route('home'),
    };
@endphp

@extends($layout)

@section('title', 'Akses Ditolak — Nichibag.id')

@if ($admin)
    @section('bagian', 'Akses Ditolak')
@endif

@section('content')
    @unless ($admin)
        <a
            href="#konten-utama"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
        >
            Lewati ke konten utama
        </a>

        <x-storefront-header />

        <main id="konten-utama" class="min-h-[calc(100vh-104px)] bg-ivory px-4 py-12 md:px-6 lg:py-16">
    @endunless

    <div @class([
        'mx-auto w-full max-w-[560px]' => ! $admin,
        'flex min-h-[calc(100vh-8rem)] items-center justify-center py-6' => $admin,
    ])>
        <section
            data-halaman-403
            class="w-full rounded-card border border-border bg-white px-6 py-10 text-center shadow-card md:px-10 md:py-12"
        >
            <span
                class="inline-flex h-14 w-14 items-center justify-center rounded-pill bg-blush-light text-maroon"
                aria-hidden="true"
            >
                <i data-lucide="lock" class="h-6 w-6 shrink-0" aria-hidden="true"></i>
            </span>

            <h1 class="mt-5 font-heading text-[32px] leading-[1.2] font-medium text-maroon lg:text-[40px] lg:leading-[48px]">
                Akses Ditolak
            </h1>

            <p class="mx-auto mt-2 max-w-[420px] text-base leading-[26px] text-text-muted">
                Anda tidak memiliki akses ke halaman ini. Silakan kembali ke halaman utama sesuai peran Anda.
            </p>

            <a
                href="{{ $tujuan }}"
                data-tombol-kembali-utama
                class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
            >
                <i data-lucide="house" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Kembali ke Halaman Utama
            </a>
        </section>
    </div>

    @unless ($admin)
        </main>

        <x-storefront-footer />
    @endunless
@endsection
