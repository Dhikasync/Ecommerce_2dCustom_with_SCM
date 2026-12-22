@extends('layouts.storefront')

@section('title', 'Profil Saya — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        @php
            $foto = $profil['foto_profil'] ?? null;
            $fotoUrl = filled($foto)
                ? (\Illuminate\Support\Str::startsWith($foto, ['http://', 'https://'])
                    ? $foto
                    : asset('storage/'.ltrim($foto, '/')))
                : null;
            $kataNama = preg_split('/\s+/u', trim((string) $profil['name']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $inisial = collect($kataNama)
                ->take(2)
                ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
                ->implode('');
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10">
            <div data-halaman-profil data-url-login="{{ route('login') }}">
                {{-- CMP-11: skeleton tersembunyi, ditampilkan saat halaman profil dimuat ulang. --}}
                <div data-profil-skeleton hidden>
                    <x-skeleton type="profil" />
                </div>

                <div data-profil-konten>
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Beranda
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                                Profil Saya
                            </li>
                        </ol>
                    </nav>

                    <header>
                        <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                            Profil Saya
                        </h1>
                        <p class="mt-2 max-w-xl text-base text-text-muted">
                            Lihat data diri dan kelola alamat pengiriman Anda.
                        </p>
                    </header>

                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">
                        <aside aria-label="Menu profil" class="min-w-0">
                            @include('storefront.profil._navigasi', ['aktif' => 'profil'])
                        </aside>

                        <div class="min-w-0 space-y-6">
                            @if (filled($profil['pending_email'] ?? null))
                                <div
                                    data-pending-email
                                    role="status"
                                    class="flex items-start gap-3 rounded-card border border-info/30 bg-white p-4 text-sm text-text"
                                >
                                    <i data-lucide="mail" class="mt-0.5 h-5 w-5 shrink-0 text-info" aria-hidden="true"></i>
                                    <div>
                                        <p class="font-semibold text-text">Menunggu verifikasi email baru</p>
                                        <p class="mt-1 text-text-muted">
                                            Tautan konfirmasi sudah dikirim ke
                                            <span data-pending-email-tujuan class="font-medium text-text">{{ $profil['pending_email'] }}</span>.
                                            Email saat ini tetap berlaku sampai Anda mengonfirmasi.
                                        </p>
                                    </div>
                                </div>
                            @endif

                            <section
                                data-kartu-profil
                                aria-labelledby="judul-data-profil"
                                class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                            >
                                <header class="flex flex-col gap-4 border-b border-border pb-5 sm:flex-row sm:items-center">
                                    @if ($fotoUrl)
                                        <img
                                            data-foto-profil
                                            src="{{ $fotoUrl }}"
                                            alt="Foto profil {{ $profil['name'] }}"
                                            class="h-20 w-20 shrink-0 rounded-full border border-border object-cover"
                                        >
                                    @else
                                        <span
                                            data-inisial-profil
                                            aria-hidden="true"
                                            class="inline-flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-blush-light font-heading text-2xl font-medium text-maroon"
                                        >
                                            {{ $inisial !== '' ? $inisial : 'N' }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <h2 id="judul-data-profil" class="font-heading text-2xl font-medium text-maroon">
                                            Data Profil
                                        </h2>
                                        <p class="mt-1 text-sm text-text-muted">
                                            Informasi akun yang terdaftar di Nichibag.id.
                                        </p>
                                    </div>
                                </header>

                                <dl class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <dt class="text-sm font-semibold text-text-muted">Nama Lengkap</dt>
                                        <dd data-profil-nama class="mt-1 text-base font-medium text-text">
                                            {{ $profil['name'] }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-semibold text-text-muted">Nomor Telepon</dt>
                                        <dd data-profil-no-hp class="mt-1 text-base text-text">
                                            @if (filled($profil['no_hp']))
                                                {{ $profil['no_hp'] }}
                                            @else
                                                <span class="text-text-muted">Belum diisi</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-semibold text-text-muted">Email</dt>
                                        <dd data-profil-email class="mt-1 break-words text-base text-text">
                                            {{ $profil['email'] }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <section
                                aria-labelledby="judul-ubah-email"
                                class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                            >
                                <header class="border-b border-border pb-5">
                                    <h2 id="judul-ubah-email" class="font-heading text-2xl font-medium text-maroon">
                                        Ubah Email
                                    </h2>
                                    <p class="mt-1 text-sm text-text-muted">
                                        Email baru harus dikonfirmasi lewat tautan yang dikirim ke alamat tersebut.
                                    </p>
                                </header>

                                <div class="mt-5 space-y-4">
                                    <div class="rounded-input border border-border bg-ivory px-4 py-3">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">
                                            Email Saat Ini
                                        </p>
                                        <p data-email-saat-ini-tampil class="mt-1 break-words text-base font-medium text-text">
                                            {{ $profil['email'] }}
                                        </p>
                                    </div>

                                    <div
                                        data-status-email
                                        @if (! filled($profil['pending_email'] ?? null)) hidden @endif
                                        role="status"
                                        class="flex items-start gap-2 rounded-input border border-info/30 bg-info/10 p-3 text-sm text-text"
                                    >
                                        <i data-lucide="mail" class="mt-0.5 h-4 w-4 shrink-0 text-info" aria-hidden="true"></i>
                                        <p>
                                            Menunggu verifikasi ke
                                            <span data-pending-email-tujuan class="font-medium">{{ $profil['pending_email'] }}</span>.
                                            Email saat ini tetap berlaku sampai Anda mengonfirmasi.
                                        </p>
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('profil.email.ajukan') }}"
                                        class="space-y-4"
                                        data-form-email
                                        data-email-saat-ini="{{ $profil['email'] }}"
                                        novalidate
                                    >
                                        @csrf
                                        @method('PUT')

                                        <x-ui.input
                                            name="email"
                                            label="Email Baru"
                                            type="email"
                                            required
                                            autocomplete="email"
                                            maxlength="255"
                                            placeholder="nama@email.com"
                                            hint="Tautan konfirmasi akan dikirim ke email baru. Email lama tetap berlaku sampai Anda mengonfirmasi."
                                        />

                                        <div class="flex justify-end">
                                            <button
                                                type="submit"
                                                data-kirim-email
                                                data-varian="secondary"
                                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                            >
                                                <i data-lucide="send" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                <span data-label-kirim-email>Kirim Tautan Verifikasi</span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </section>

                            <section
                                aria-labelledby="judul-ubah-profil"
                                class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                            >
                                <header class="border-b border-border pb-5">
                                    <h2 id="judul-ubah-profil" class="font-heading text-2xl font-medium text-maroon">
                                        Ubah Data Profil
                                    </h2>
                                    <p class="mt-1 text-sm text-text-muted">
                                        Perbarui nama dan nomor telepon yang terdaftar.
                                    </p>
                                    <p class="mt-1 text-xs text-text-muted">
                                        <span class="text-danger" aria-hidden="true">*</span> wajib diisi
                                    </p>
                                </header>

                                <form
                                    method="POST"
                                    action="{{ route('profil.ubah') }}"
                                    class="mt-5 space-y-5"
                                    data-form-profil
                                    novalidate
                                >
                                    @csrf
                                    @method('PUT')

                                    <x-ui.input
                                        name="name"
                                        label="Nama Lengkap"
                                        :value="$profil['name']"
                                        required
                                        autocomplete="name"
                                        maxlength="255"
                                    />

                                    <x-ui.input
                                        name="no_hp"
                                        label="Nomor Telepon"
                                        type="tel"
                                        :value="$profil['no_hp']"
                                        autocomplete="tel"
                                        inputmode="tel"
                                        placeholder="+628123456789"
                                        hint="Gunakan format +62 diikuti 9–12 angka, contoh +628123456789."
                                    />

                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                                        <button
                                            type="submit"
                                            data-simpan-profil
                                            data-varian="primary"
                                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            <span data-label-simpan-profil>Simpan Perubahan</span>
                                        </button>
                                    </div>
                                </form>
                            </section>

                            <section
                                aria-labelledby="judul-ubah-password"
                                class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                            >
                                <header class="border-b border-border pb-5">
                                    <h2 id="judul-ubah-password" class="font-heading text-2xl font-medium text-maroon">
                                        Ubah Password
                                    </h2>
                                    <p class="mt-1 text-sm text-text-muted">
                                        Masukkan password lama untuk verifikasi, lalu buat password baru minimal 8 karakter.
                                    </p>
                                    <p class="mt-1 text-xs text-text-muted">
                                        <span class="text-danger" aria-hidden="true">*</span> wajib diisi
                                    </p>
                                </header>

                                <form
                                    method="POST"
                                    action="{{ route('profil.password.ubah') }}"
                                    class="mt-5 space-y-5"
                                    data-form-password
                                    novalidate
                                >
                                    @csrf
                                    @method('PUT')

                                    <x-ui.password-input
                                        name="password_lama"
                                        label="Password Lama"
                                        required
                                        autocomplete="current-password"
                                    />

                                    <x-ui.password-input
                                        name="password"
                                        label="Password Baru"
                                        required
                                        autocomplete="new-password"
                                        hint="Minimal 8 karakter."
                                    />

                                    <x-ui.password-input
                                        name="password_confirmation"
                                        label="Konfirmasi Password Baru"
                                        required
                                        autocomplete="new-password"
                                    />

                                    <div class="flex justify-end">
                                        <button
                                            type="submit"
                                            data-simpan-password
                                            data-varian="secondary"
                                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            <span data-label-simpan-password>Ubah Password</span>
                                        </button>
                                    </div>
                                </form>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <x-ui.toast />

    <x-storefront-footer />
@endsection
