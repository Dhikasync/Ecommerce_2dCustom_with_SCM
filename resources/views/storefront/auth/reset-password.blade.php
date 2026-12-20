@extends('layouts.storefront')

@section('title', 'Atur Ulang Password · Nichibag.id')

@section('content')
    {{-- S-AUTH-01 frame Atur Ulang Password: satu kartu di tengah, tanpa split hero. --}}
    <main class="flex min-h-screen flex-col items-center justify-center bg-ivory px-4 py-10 md:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="font-heading text-[30px] leading-none font-medium text-maroon">Nichibag.id</a>

        <div class="mt-6 w-full max-w-[520px] rounded-card border border-border bg-white p-6 shadow-card lg:p-10" data-muncul>
            <h1 class="font-heading text-[32px] leading-[1.2] font-medium text-maroon lg:text-[40px] lg:leading-[48px]">
                Atur Ulang Password
            </h1>
            <p class="mt-1 text-sm text-text-muted"><span class="text-danger" aria-hidden="true">*</span> wajib diisi</p>

            <form
                method="POST"
                action="{{ route('password.store') }}"
                class="mt-6 space-y-4"
                data-auth-form="reset"
                novalidate
            >
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                {{-- Token tidak valid/kedaluwarsa dibalas 422 tanpa errors: tampil di banner ini. --}}
                <x-ui.alert variant="error" data-auth-alert hidden />

                <x-ui.password-input label="Password Baru" name="password" required autocomplete="new-password" hint="Minimal 8 karakter" />

                <x-ui.password-input label="Konfirmasi Password Baru" name="password_confirmation" required autocomplete="new-password" />

                <x-ui.button type="submit" loading-label="Memproses...">Simpan Password Baru</x-ui.button>
            </form>
        </div>
    </main>
@endsection
