@extends('layouts.storefront')

@section('title', 'Buat Akun Baru · Nichibag.id')

@section('content')
    <x-auth.split>
        <a href="{{ route('katalog.index') }}" class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon hover:text-maroon-hover">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
            Kembali ke Katalog
        </a>

        <div class="mt-2 rounded-card border border-border bg-white p-6 shadow-card lg:p-10" data-muncul>
            <h1 class="font-heading text-[32px] leading-[1.2] font-medium text-maroon lg:text-[40px] lg:leading-[48px]">Buat Akun Baru</h1>
            <p class="mt-1 text-sm text-text-muted"><span class="text-danger" aria-hidden="true">*</span> wajib diisi</p>

            <form
                method="POST"
                action="{{ route('register.store') }}"
                class="mt-6 space-y-4"
                data-auth-form="register"
                data-success-url="{{ route('verification.notice') }}"
                novalidate
            >
                @csrf

                <x-ui.alert variant="error" data-auth-alert hidden />

                <x-ui.input label="Nama Lengkap" name="name" required autocomplete="name" />

                <x-ui.input label="Email" name="email" type="email" required autocomplete="email" inputmode="email" />

                <x-ui.password-input label="Password" name="password" required autocomplete="new-password" hint="Minimal 8 karakter" />

                <x-ui.password-input label="Konfirmasi Password" name="password_confirmation" required autocomplete="new-password" />

                <x-ui.button type="submit" loading-label="Memproses...">Daftar</x-ui.button>
            </form>

            <p class="mt-6 text-center text-sm text-text">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover">Masuk</a>
            </p>
        </div>
    </x-auth.split>
@endsection
