@extends('layouts.storefront')

@section('title', 'Masuk ke Akun · Nichibag.id')

@section('content')
    <x-auth.split>
        <a href="{{ route('katalog.index') }}" class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon hover:text-maroon-hover">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
            Kembali ke Katalog
        </a>

        <div class="mt-2 rounded-card border border-border bg-white p-6 shadow-card lg:p-10" data-muncul>
            <h1 class="font-heading text-[32px] leading-[1.2] font-medium text-maroon lg:text-[40px] lg:leading-[48px]">Masuk ke Akun</h1>
            <p class="mt-1 text-sm text-text-muted"><span class="text-danger" aria-hidden="true">*</span> wajib diisi</p>

            <form
                method="POST"
                action="{{ route('login.store') }}"
                class="mt-6 space-y-4"
                data-auth-form="login"
                data-resend-url="{{ route('verification.send') }}"
                novalidate
            >
                @csrf

                {{-- Banner error login generik / peringatan akun belum diverifikasi (S-AUTH-01),
                     pesan flash dari tautan verifikasi email, atau pesan sesi berakhir. --}}
                @php
                    $sesiBerakhir = ($sesiBerakhir ?? false) === true;
                    $pesanSesiBerakhir = $sesiBerakhir ? \App\Support\PenandaSesi::PESAN : null;
                    $pesanAlert = session('error') ?? session('status') ?? $pesanSesiBerakhir;
                    $varianAlert = session()->has('error')
                        ? 'error'
                        : ($pesanSesiBerakhir !== null && $pesanAlert === $pesanSesiBerakhir ? 'warning' : 'success');
                    $tujuanKembali = $tujuanKembali ?? null;
                @endphp

                <x-ui.alert :variant="$varianAlert" data-auth-alert :message="$pesanAlert" :hidden="! $pesanAlert">
                    <button
                        type="button"
                        data-auth-resend
                        hidden
                        class="inline-flex h-11 min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <i data-lucide="rotate-cw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Kirim Ulang Verifikasi
                    </button>
                </x-ui.alert>

                @if ($tujuanKembali)
                    <a
                        href="{{ $tujuanKembali }}"
                        data-tautan-kembali
                        class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Kembali ke Halaman Sebelumnya
                    </a>
                @endif

                <x-ui.input label="Email" name="email" type="email" required autocomplete="email" inputmode="email" />

                <div>
                    <x-ui.password-input label="Password" name="password" required autocomplete="current-password" />

                    <div class="mt-1 flex justify-end">
                        {{-- Halaman GET /forgot-password menyusul di step Lupa Password. --}}
                        <a href="{{ url('/forgot-password') }}" class="inline-flex min-h-[44px] items-center text-sm font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover">
                            Lupa password?
                        </a>
                    </div>
                </div>

                <x-ui.button type="submit" icon="log-in" loading-label="Memproses...">Masuk</x-ui.button>
            </form>

            <p class="mt-6 text-center text-sm text-text">
                Belum punya akun?
                {{-- Halaman GET /register menyusul di step Register. --}}
                <a href="{{ url('/register') }}" class="font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover">Daftar sekarang</a>
            </p>
        </div>
    </x-auth.split>
@endsection
