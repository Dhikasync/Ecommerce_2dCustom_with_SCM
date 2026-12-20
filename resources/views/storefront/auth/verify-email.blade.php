@extends('layouts.storefront')

@section('title', 'Cek Email Anda · Nichibag.id')

@section('content')
    {{-- S-AUTH-01 frame Verifikasi Email: satu kartu di tengah, tanpa split hero. --}}
    <main class="flex min-h-screen flex-col items-center justify-center bg-ivory px-4 py-10 md:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="font-heading text-[30px] leading-none font-medium text-maroon">Nichibag.id</a>

        <div class="mt-6 w-full max-w-[520px] rounded-card border border-border bg-white p-6 shadow-card lg:p-10" data-muncul>
            <div class="flex justify-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-pill bg-blush text-maroon" aria-hidden="true">
                    <i data-lucide="mail" class="h-6 w-6" aria-hidden="true"></i>
                </span>
            </div>

            <h1 class="mt-4 text-center font-heading text-[32px] leading-[1.2] font-medium text-maroon lg:text-[40px] lg:leading-[48px]">
                Cek Email Anda
            </h1>

            <p class="mt-3 text-center text-base leading-[26px] text-text-muted">
                Kami telah mengirim tautan verifikasi sekali pakai ke alamat email yang Anda daftarkan. Tautan berlaku 24 jam. Klik tautan itu untuk mengaktifkan akun.
            </p>

            <form
                method="POST"
                action="{{ route('verification.send') }}"
                class="mt-6 space-y-4"
                data-auth-form="verify"
                novalidate
            >
                @csrf

                <input type="hidden" name="email" value="{{ request('email') }}">

                <x-ui.alert variant="error" data-auth-alert hidden />

                <x-ui.button type="submit" icon="rotate-cw" loading-label="Memproses...">Kirim Ulang Email Verifikasi</x-ui.button>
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
