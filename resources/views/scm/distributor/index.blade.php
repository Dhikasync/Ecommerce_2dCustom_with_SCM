@extends('layouts.admin')

@section('title', 'Data Distributor — Nichibag.id')

@section('bagian', 'Data Distributor')

@section('content')
    @php
        $bukaTambah = $errors->any() && old('_form') === 'distributor-baru';
        $tercentang = old('variant_ids', []);
        $tercentang = is_array($tercentang) ? array_map('strval', $tercentang) : [];

        $galatNama = $bukaTambah && $errors->has('nama_toko');
        $galatHp = $bukaTambah && $errors->has('no_hp');
        $galatVarian = $bukaTambah && ($errors->has('variant_ids') || $errors->has('variant_ids.*'));
        $pesanVarian = $errors->first('variant_ids.0') ?: ($errors->first('variant_ids') ?: '');
    @endphp

    <div data-halaman-distributor class="mx-auto max-w-7xl">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Data Distributor
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    Simpan kontak distributor, daftar varian yang disuplai, dan riwayat Purchase Order.
                </p>
            </div>

            <button
                type="button"
                data-distributor-buka
                aria-controls="dialog-distributor-baru"
                aria-expanded="{{ $bukaTambah ? 'true' : 'false' }}"
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
            >
                <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Tambah Distributor</span>
            </button>
        </header>

        @if ($daftar === [])
            <div data-distributor-kosong>
                <x-empty-state
                    judul="Belum ada distributor"
                    pesan="Tambahkan distributor agar Purchase Order restock dapat dibuat."
                />
            </div>
        @else
            {{-- CMP-11: skeleton tabel CMP-14 saat halaman dimuat ulang setelah aksi distributor. --}}
            <div data-distributor-skeleton hidden>
                <x-skeleton type="tabel" :jumlah="4" label="Memuat data distributor" />
            </div>

            <div
                data-tabel-distributor-wrapper
                class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                <div
                    class="relative overflow-x-auto"
                    role="region"
                    aria-label="Tabel data distributor"
                    tabindex="0"
                >
                    <table class="w-full min-w-[880px] text-left text-sm" data-tabel-distributor>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Nama Toko</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kontak WhatsApp</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Varian Disuplai</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Jumlah PO</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                <tr
                                    data-baris-distributor="{{ $item['id'] }}"
                                    class="bg-white align-top transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                >
                                    <td class="px-4 py-3">
                                        <span class="block font-semibold text-text">{{ $item['nama_toko'] }}</span>
                                    </td>

                                    <td class="px-4 py-3 text-text tabular-nums">
                                        {{ $item['no_hp'] }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <span class="block font-medium text-text">
                                            {{ count($item['variants']) }} varian
                                        </span>
                                        @if ($item['variants'] !== [])
                                            <span class="mt-0.5 block text-xs text-text-muted">
                                                {{ implode(', ', array_column($item['variants'], 'sku')) }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <span class="font-semibold text-text tabular-nums">
                                            {{ $item['jumlah_po'] }} PO
                                        </span>
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.distributor.detail', $item['id']) }}"
                                                data-detail-distributor="{{ $item['id'] }}"
                                                aria-label="Lihat detail distributor {{ $item['nama_toko'] }}"
                                                title="Lihat detail"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                            >
                                                <i data-lucide="eye" class="h-5 w-5" aria-hidden="true"></i>
                                            </a>

                                            <a
                                                href="{{ route('admin.distributor.edit', $item['id']) }}"
                                                data-ubah-distributor="{{ $item['id'] }}"
                                                aria-label="Ubah distributor {{ $item['nama_toko'] }}"
                                                title="Ubah"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                            >
                                                <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- CMP-09: dialog Tambah Distributor. --}}
        <dialog
            id="dialog-distributor-baru"
            data-dialog-distributor
            data-terbuka="{{ $bukaTambah ? 'true' : 'false' }}"
            @if ($bukaTambah) open @endif
            aria-labelledby="judul-dialog-distributor-baru"
            class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,640px)] max-w-[640px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2
                            id="judul-dialog-distributor-baru"
                            class="font-heading text-2xl font-medium text-maroon"
                        >
                            Tambah Distributor
                        </h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Isi nama toko, nomor WhatsApp, dan varian yang biasa disuplai.
                        </p>
                    </div>

                    <button
                        type="button"
                        data-tutup-dialog-distributor
                        aria-label="Tutup"
                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                    >
                        <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.distributor.simpan') }}"
                    data-form-distributor
                    class="mt-5"
                >
                    @csrf
                    <input type="hidden" name="_form" value="distributor-baru">
                    <input type="hidden" name="variant_ids_present" value="1">

                    <div>
                        <label
                            for="distributor-nama-toko"
                            class="mb-1.5 block text-sm font-medium text-text"
                        >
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
                            value="{{ $bukaTambah ? old('nama_toko') : '' }}"
                            placeholder="Contoh: CV Kain Nusantara"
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
                        <label
                            for="distributor-no-hp"
                            class="mb-1.5 block text-sm font-medium text-text"
                        >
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
                            value="{{ $bukaTambah ? old('no_hp') : '' }}"
                            placeholder="Contoh: 081234567890"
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
                                class="max-h-56 space-y-2 overflow-y-auto rounded-input border border-border bg-ivory/60 p-3"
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
                        <button
                            type="button"
                            data-tutup-dialog-distributor
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span data-button-idle class="inline-flex items-center gap-2">
                                <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                Simpan Distributor
                            </span>
                            <span data-button-loading hidden class="inline-flex items-center gap-2">
                                <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                Memproses...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>
@endsection
