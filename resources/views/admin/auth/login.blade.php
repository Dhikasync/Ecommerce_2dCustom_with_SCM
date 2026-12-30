@extends('layouts.admin-auth')

@section('title', 'Login Admin — Nichibag.id')

@section('content')
    {{-- S-AUTH-01 frame Login Admin: topbar Deep Maroon, kartu tengah, tanpa hero. --}}
    <header class="bg-maroon-deep">
        <div class="mx-auto flex h-14 w-full max-w-[1280px] items-center gap-3 px-6">
            <span class="font-heading text-[28px] leading-none font-medium text-white">Nichibag.id</span>
            <span class="rounded-pill border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white">
                Panel Internal
            </span>
        </div>
    </header>

    <main class="flex min-h-[calc(100vh-56px)] items-start justify-center px-4 py-10 md:py-12">
        <section class="w-full max-w-[440px] rounded-card border border-border bg-white p-6 shadow-card">
            <h1 class="font-heading text-[32px] leading-[40px] font-medium text-maroon">Login Admin</h1>
            <p class="mt-1 text-base leading-[26px] text-text-muted">
                Masuk untuk mengelola operasional toko atau rantai pasok
            </p>
            <p class="mt-3 text-sm text-text-muted">* wajib diisi</p>

            <form
                method="POST"
                action="{{ route('login.store') }}"
                class="mt-4 space-y-4"
                data-auth-form="login"
                data-resend-url="{{ route('verification.send') }}"
                novalidate
            >
                @csrf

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
                        <a
                            href="{{ route('password.request') }}"
                            class="inline-flex min-h-[44px] items-center text-sm font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover"
                        >
                            Lupa password?
                        </a>
                    </div>
                </div>

                <x-ui.button type="submit" icon="log-in" loading-label="Memproses...">Masuk</x-ui.button>
            </form>
        </section>
    </main>
@endsection
