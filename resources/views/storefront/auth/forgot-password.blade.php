@extends('layouts.storefront')

@section('title', 'Lupa Password · Nichibag.id')

@section('content')
    {{-- S-AUTH-01 frame Lupa Password: satu kartu di tengah, tanpa split hero. --}}
    <main class="flex min-h-screen flex-col items-center justify-center bg-ivory px-4 py-10 md:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="font-heading text-[30px] leading-none font-medium text-maroon">Nichibag.id</a>

        <div class="mt-6 w-full max-w-[520px] rounded-card border border-border bg-white p-6 shadow-card lg:p-10" data-muncul>
            <h1 class="font-heading text-[32px] leading-[1.2] font-medium text-maroon lg:text-[40px] lg:leading-[48px]">
                Lupa Password
            </h1>
            <p class="mt-1 text-base leading-[26px] text-text-muted">
                Masukkan email terdaftar untuk menerima tautan atur ulang password
            </p>
            <p class="mt-3 text-sm text-text-muted"><span class="text-danger" aria-hidden="true">*</span> wajib diisi</p>

            <form
                method="POST"
                action="{{ route('password.email') }}"
                class="mt-6 space-y-4"
                data-auth-form="forgot"
                novalidate
            >
                @csrf

                {{-- Setelah submit: banner error (email tidak ditemukan) atau sukses dari server. --}}
                <x-ui.alert variant="error" data-auth-alert hidden />

                <x-ui.input label="Email" name="email" type="email" required autocomplete="email" inputmode="email" />

                <x-ui.button type="submit" loading-label="Memproses...">Kirim Tautan Reset</x-ui.button>
            </form>

            <div class="mt-6 flex justify-center">
                <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon hover:text-maroon-hover">
                    <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </div>
    </main>
@endsection
