@extends('layouts.admin')

@section('title', 'Ubah Distributor — Nichibag.id')

@section('bagian', 'Data Distributor')

@section('content')
    @php
        $galatNama = $errors->has('nama_toko');
        $galatHp = $errors->has('no_hp');
        $galatVarian = $errors->has('variant_ids') || $errors->has('variant_ids.*');
        $pesanVarian = $errors->first('variant_ids.0') ?: ($errors->first('variant_ids') ?: '');

        $bawaan = array_map('strval', array_column($distributor['variants'], 'id'));
        $tercentang = $errors->any()
            ? old('variant_ids', [])
            : $bawaan;
        $tercentang = is_array($tercentang) ? array_map('strval', $tercentang) : [];
    @endphp

    <div data-halaman-distributor-ubah class="mx-auto max-w-3xl">
        <a
            href="{{ route('admin.distributor.detail', $distributor['id']) }}"
            class="inline-flex min-h-[44px] items-center gap-2 rounded-pill px-2 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            <span>Kembali ke Detail Distributor</span>
        </a>

        <header class="mt-3">
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Ubah Distributor
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Perbarui nama toko, nomor WhatsApp, atau daftar varian yang biasa disuplai.
            </p>
        </header>

        <div class="mt-6 rounded-card border border-border bg-white p-6 shadow-card">
            <form
                method="POST"
                action="{{ route('admin.distributor.ubah', $distributor['id']) }}"
                data-form-distributor
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="distributor-ubah">
                <input type="hidden" name="variant_ids_present" value="1">

                <div>
                    <label for="distributor-nama-toko" class="mb-1.5 block text-sm font-medium text-text">
                        Nama Toko <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="distributor-nama-toko"
                        name="nama_toko"
                        type="text"
                        maxlength="255"
                        required
                        aria-required="true"
                        aria-describedby="galat-distributor-nama-toko"
                        @if ($galatNama) aria-invalid="true" @endif
                        value="{{ old('nama_toko', $distributor['nama_toko']) }}"
                        class="h-12 w-full rounded-input border bg-white px-4 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatNama ? 'border-danger' : 'border-border' }}"
                    >
                    <p
                        id="galat-distributor-nama-toko"
                        data-galat-distributor="nama_toko"
                        role="alert"
                        @if (! $galatNama) hidden @endif
                        class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-teks-galat>{{ $galatNama ? $errors->first('nama_toko') : '' }}</span>
                    </p>
                </div>

                <div class="mt-4">
                    <label for="distributor-no-hp" class="mb-1.5 block text-sm font-medium text-text">
                        Nomor WhatsApp <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="distributor-no-hp"
                        name="no_hp"
                        type="tel"
                        inputmode="tel"
                        maxlength="255"
                        required
                        aria-required="true"
                        aria-describedby="galat-distributor-no-hp"
                        @if ($galatHp) aria-invalid="true" @endif
                        value="{{ old('no_hp', $distributor['no_hp']) }}"
                        class="h-12 w-full rounded-input border bg-white px-4 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatHp ? 'border-danger' : 'border-border' }}"
                    >
                    <p
                        id="galat-distributor-no-hp"
                        data-galat-distributor="no_hp"
                        role="alert"
                        @if (! $galatHp) hidden @endif
                        class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-teks-galat>{{ $galatHp ? $errors->first('no_hp') : '' }}</span>
                    </p>
                </div>

                <fieldset class="mt-4">
                    <legend class="mb-1.5 block text-sm font-medium text-text">
                        Varian yang Disuplai
                    </legend>

                    @if ($daftarVarian === [])
                        <p class="text-sm text-text-muted">
                            Belum ada varian produk yang dapat dipilih.
                        </p>
                    @else
                        <div
                            class="max-h-72 space-y-2 overflow-y-auto rounded-input border border-border bg-ivory/60 p-3"
                        >
                            @foreach ($daftarVarian as $varian)
                                <label
                                    for="distributor-varian-{{ $varian['id'] }}"
                                    class="flex cursor-pointer items-start gap-3 rounded-input px-2 py-1.5 text-sm text-text transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                >
                                    <input
                                        id="distributor-varian-{{ $varian['id'] }}"
                                        type="checkbox"
                                        name="variant_ids[]"
                                        value="{{ $varian['id'] }}"
                                        @if (in_array((string) $varian['id'], $tercentang, true)) checked @endif
                                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-border text-maroon focus:ring-2 focus:ring-maroon/30"
                                    >
                                    <span class="min-w-0">
                                        <span class="block font-medium text-text">
                                            {{ $varian['nama_produk'] ?? '-' }}
                                        </span>
                                        <span class="block text-xs text-text-muted">
                                            {{ $varian['sku'] }}@if ($varian['nama_varian'] !== null) &middot; {{ $varian['nama_varian'] }}@endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <p
                        data-galat-distributor="variant_ids"
                        role="alert"
                        @if (! $galatVarian) hidden @endif
                        class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-teks-galat>{{ $galatVarian ? $pesanVarian : '' }}</span>
                    </p>
                </fieldset>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('admin.distributor.detail', $distributor['id']) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span data-button-idle class="inline-flex items-center gap-2">
                            <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Simpan Perubahan
                        </span>
                        <span data-button-loading hidden class="inline-flex items-center gap-2">
                            <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                            Memproses...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
