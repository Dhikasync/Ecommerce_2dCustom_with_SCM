@extends('layouts.admin')

@section('title', 'Permohonan Pembatalan — Nichibag.id')

@section('bagian', 'Permohonan Pembatalan')

@section('content')
    @php
        $galatStok = $errors->has('stok_dikembalikan');
        $galatAlasan = $errors->has('alasan_penolakan');
        $permohonanAktif = (string) old('permohonan_id', '');
    @endphp

    <div data-halaman-permohonan-pembatalan class="mx-auto max-w-7xl">
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Permohonan Pembatalan
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Tinjau permohonan pembatalan dari User untuk pesanan yang sudah Lunas, diurutkan dari yang terlama.
            </p>
        </header>

        @if ($daftar->isEmpty())
            <div data-permohonan-kosong>
                <x-empty-state
                    judul="Tidak ada permohonan pembatalan"
                    pesan="Permohonan pembatalan dari User yang menunggu persetujuan akan muncul di sini."
                />
            </div>
        @else
            {{-- CMP-11: skeleton kartu permohonan saat halaman dimuat ulang setelah keputusan. --}}
            <div data-permohonan-skeleton hidden>
                <div
                    role="status"
                    aria-busy="true"
                    aria-label="Memuat permohonan pembatalan"
                    class="mt-6 space-y-4"
                >
                    @for ($i = 0; $i < 3; $i++)
                        <div aria-hidden="true" class="rounded-card border border-border bg-white p-5 shadow-card md:p-6">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="flex-1 space-y-3">
                                    <div class="skeleton-shimmer h-6 w-48 rounded-sm"></div>
                                    <div class="skeleton-shimmer h-4 w-36 rounded-sm"></div>
                                    <div class="skeleton-shimmer h-16 w-full rounded-input"></div>
                                </div>
                                <div class="flex gap-2">
                                    <div class="skeleton-shimmer h-11 w-28 rounded-pill"></div>
                                    <div class="skeleton-shimmer h-11 w-28 rounded-pill"></div>
                                </div>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            <div data-daftar-permohonan class="mt-6 space-y-4">
                @foreach ($daftar as $item)
                    @php
                        $id = (int) $item['id'];
                        $untukModalIni = $permohonanAktif === (string) $id;
                        $errorStokDisini = $untukModalIni && $galatStok
                            ? $errors->first('stok_dikembalikan')
                            : null;
                        $errorAlasanDisini = $untukModalIni && $galatAlasan
                            ? $errors->first('alasan_penolakan')
                            : null;
                        $bukaOtomatis = $errorStokDisini !== null || $errorAlasanDisini !== null;
                        $nilaiStokLama = $untukModalIni ? old('stok_dikembalikan') : null;
                        $nilaiAlasanLama = $untukModalIni ? old('alasan_penolakan') : null;
                    @endphp

                    <article
                        data-permohonan-item
                        data-permohonan-id="{{ $id }}"
                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                    >
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1 space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium uppercase tracking-wide text-text-muted">
                                            Nomor Pesanan
                                        </p>
                                        <a
                                            href="{{ route('admin.pesanan.show', $item['nomor_pesanan']) }}"
                                            title="Buka halaman pesanan"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 font-heading text-xl font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
                                        >
                                            {{ $item['nomor_pesanan'] }}
                                            <i data-lucide="arrow-right" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            <span class="sr-only">Buka halaman pesanan</span>
                                        </a>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-medium text-text-muted">Tahap pesanan</span>
                                        <x-status-chip domain="pesanan" :status="$item['status_pesanan'] ?? ''" />
                                    </div>
                                </div>

                                <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <dt class="text-xs font-medium text-text-muted">User</dt>
                                        <dd class="mt-0.5 flex items-center gap-1.5 font-medium text-text">
                                            <i data-lucide="user" class="h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                            <span class="break-words">{{ $item['nama_user'] }}</span>
                                        </dd>
                                    </div>

                                    <div class="min-w-0">
                                        <dt class="text-xs font-medium text-text-muted">Tanggal Pengajuan</dt>
                                        <dd class="mt-0.5 flex items-center gap-1.5 text-text">
                                            <i data-lucide="clock" class="h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                            <span>{{ $item['diajukan_pada'] }}</span>
                                        </dd>
                                    </div>

                                    <div class="min-w-0 sm:col-span-2">
                                        <dt class="text-xs font-medium text-text-muted">Alasan Pembatalan</dt>
                                        <dd class="mt-1 whitespace-pre-line rounded-input border border-border bg-blush-light px-4 py-3 text-sm leading-relaxed text-text">
                                            {{ $item['alasan'] }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="flex shrink-0 flex-col gap-2 sm:flex-row lg:flex-col">
                                <button
                                    type="button"
                                    data-buka-dialog-pembatalan="{{ $id }}"
                                    data-fokus="setujui"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    <i data-lucide="circle-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Setujui
                                </button>

                                <button
                                    type="button"
                                    data-buka-dialog-pembatalan="{{ $id }}"
                                    data-fokus="tolak"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    <i data-lucide="circle-x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Tolak
                                </button>
                            </div>
                        </div>
                    </article>

                    {{-- CMP-09: modal Persetujuan Pembatalan. --}}
                    <dialog
                        data-dialog-pembatalan="{{ $id }}"
                        aria-labelledby="judul-dialog-pembatalan-{{ $id }}"
                        @if ($bukaOtomatis) data-buka-otomatis @endif
                        class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,35rem)] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
                    >
                        <div class="p-6">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h2
                                        id="judul-dialog-pembatalan-{{ $id }}"
                                        class="font-heading text-2xl font-medium text-maroon"
                                    >
                                        Persetujuan Pembatalan
                                    </h2>
                                    <p class="mt-1 text-sm text-text-muted">
                                        Pesanan
                                        <span class="font-semibold text-text">{{ $item['nomor_pesanan'] }}</span>
                                        a.n. {{ $item['nama_user'] }}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    data-tutup-dialog-pembatalan
                                    aria-label="Tutup"
                                    class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                                >
                                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                                </button>
                            </div>

                            <div class="mt-4 rounded-input border border-border bg-blush-light p-4 text-sm">
                                <p class="text-xs font-medium text-text-muted">Alasan User</p>
                                <p class="mt-1 whitespace-pre-line text-text">{{ $item['alasan'] }}</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-text-muted">
                                    <span>Tahap pesanan saat ini</span>
                                    <x-status-chip domain="pesanan" :status="$item['status_pesanan'] ?? ''" />
                                </div>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('admin.permohonan-pembatalan.setujui', $id) }}"
                                data-form-setujui-pembatalan
                                novalidate
                                class="mt-5"
                            >
                                @csrf
                                <input type="hidden" name="permohonan_id" value="{{ $id }}">

                                <fieldset @if ($errorStokDisini) aria-describedby="galat-stok-{{ $id }}" @endif>
                                    <legend class="text-sm font-semibold text-text">Setujui Pembatalan</legend>
                                    <p class="mt-1 text-xs text-text-muted">
                                        Pilih perlakuan stok. Pesanan menjadi Dibatalkan dan refund penuh diproses.
                                    </p>

                                    <div class="mt-3 space-y-2">
                                        <label
                                            for="stok-dikembalikan-{{ $id }}-1"
                                            class="flex min-h-[44px] cursor-pointer items-start gap-3 rounded-input border p-3 transition-colors duration-200 ease-out has-[:checked]:border-maroon has-[:checked]:bg-blush-light {{ $errorStokDisini ? 'border-danger' : 'border-border' }}"
                                        >
                                            <input
                                                id="stok-dikembalikan-{{ $id }}-1"
                                                type="radio"
                                                name="stok_dikembalikan"
                                                value="1"
                                                @checked((string) $nilaiStokLama === '1')
                                                class="mt-1 h-4 w-4 shrink-0 border-border text-maroon focus-visible:ring-2 focus-visible:ring-maroon"
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-sm font-medium text-text">Barang masih utuh</span>
                                                <span class="block text-xs text-text-muted">Stok dikembalikan ke gudang</span>
                                            </span>
                                        </label>

                                        <label
                                            for="stok-dikembalikan-{{ $id }}-0"
                                            class="flex min-h-[44px] cursor-pointer items-start gap-3 rounded-input border p-3 transition-colors duration-200 ease-out has-[:checked]:border-maroon has-[:checked]:bg-blush-light {{ $errorStokDisini ? 'border-danger' : 'border-border' }}"
                                        >
                                            <input
                                                id="stok-dikembalikan-{{ $id }}-0"
                                                type="radio"
                                                name="stok_dikembalikan"
                                                value="0"
                                                @checked((string) $nilaiStokLama === '0')
                                                class="mt-1 h-4 w-4 shrink-0 border-border text-maroon focus-visible:ring-2 focus-visible:ring-maroon"
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-sm font-medium text-text">Sudah dicetak atau terpakai</span>
                                                <span class="block text-xs text-text-muted">Stok tidak dikembalikan</span>
                                            </span>
                                        </label>
                                    </div>

                                    <p
                                        id="galat-stok-{{ $id }}"
                                        data-field-error="stok_dikembalikan"
                                        @if (! $errorStokDisini) hidden @endif
                                        class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
                                    >
                                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        <span data-field-error-message>{{ $errorStokDisini }}</span>
                                    </p>
                                </fieldset>

                                <button
                                    type="submit"
                                    class="mt-4 inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                >
                                    <span data-button-idle class="inline-flex items-center justify-center gap-2">
                                        <i data-lucide="circle-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        <span data-button-label>Setujui</span>
                                    </span>
                                    <span data-button-loading hidden class="inline-flex items-center justify-center gap-2">
                                        <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                        Memproses...
                                    </span>
                                </button>
                            </form>

                            <div
                                class="my-5 flex items-center gap-3 text-xs font-medium uppercase tracking-wide text-text-muted"
                                aria-hidden="true"
                            >
                                <span class="h-px flex-1 bg-border"></span>
                                atau
                                <span class="h-px flex-1 bg-border"></span>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('admin.permohonan-pembatalan.tolak', $id) }}"
                                data-form-tolak-pembatalan
                                novalidate
                            >
                                @csrf
                                <input type="hidden" name="permohonan_id" value="{{ $id }}">

                                <div>
                                    <label
                                        for="alasan-penolakan-{{ $id }}"
                                        class="mb-1.5 flex min-h-[44px] cursor-pointer items-center gap-1 text-sm font-semibold text-text"
                                    >
                                        Alasan Penolakan <span class="text-danger" aria-hidden="true">*</span>
                                    </label>
                                    <textarea
                                        id="alasan-penolakan-{{ $id }}"
                                        name="alasan_penolakan"
                                        rows="4"
                                        required
                                        aria-required="true"
                                        @if ($errorAlasanDisini)
                                            aria-invalid="true"
                                            aria-describedby="galat-alasan-{{ $id }}"
                                        @endif
                                        placeholder="Tuliskan alasan penolakan untuk User"
                                        class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon {{ $errorAlasanDisini ? 'border-danger' : 'border-border' }}"
                                    >{{ $nilaiAlasanLama }}</textarea>

                                    <p
                                        id="galat-alasan-{{ $id }}"
                                        data-field-error="alasan_penolakan"
                                        @if (! $errorAlasanDisini) hidden @endif
                                        class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
                                    >
                                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        <span data-field-error-message>{{ $errorAlasanDisini }}</span>
                                    </p>
                                </div>

                                <button
                                    type="submit"
                                    class="mt-4 inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-danger px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                >
                                    <span data-button-idle class="inline-flex items-center justify-center gap-2">
                                        <i data-lucide="circle-x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        <span data-button-label>Tolak</span>
                                    </span>
                                    <span data-button-loading hidden class="inline-flex items-center justify-center gap-2">
                                        <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                        Memproses...
                                    </span>
                                </button>
                            </form>

                            <div class="mt-4 flex justify-end">
                                <button
                                    type="button"
                                    data-tutup-dialog-pembatalan
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                >
                                    Batal
                                </button>
                            </div>
                        </div>
                    </dialog>
                @endforeach
            </div>
        @endif
    </div>
@endsection
