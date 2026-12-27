@extends('layouts.admin')

@section('title', 'Validasi Desain Custom — Nichibag.id')

@section('bagian', 'Validasi Desain')

@section('content')
    <div data-halaman-validasi>
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Validasi Desain Custom
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Antrean desain custom yang menunggu pemeriksaan sebelum pembayaran.
            </p>
        </header>

        @if ($daftar->isEmpty())
            <div data-validasi-kosong>
                <x-empty-state
                    judul="Tidak ada desain menunggu validasi"
                    pesan="Desain custom yang diajukan User akan muncul di sini untuk diperiksa."
                />
            </div>
        @else
            <div data-validasi-skeleton hidden>
                <x-skeleton type="tabel" :jumlah="5" label="Memuat daftar validasi desain" />
            </div>

            <div
                data-tabel-validasi-wrapper
                class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                <div
                    class="overflow-x-auto"
                    role="region"
                    aria-label="Tabel antrean validasi desain"
                    tabindex="0"
                >
                    <table class="w-full min-w-[980px] text-left text-sm" data-tabel-validasi>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Preview</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Produk</th>
                                <th scope="col" class="px-4 py-3 font-semibold">User</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Waktu Submit</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Hari Menunggu</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                <tr
                                    data-baris-validasi="{{ $item['id'] }}"
                                    @if ($item['terlambat']) data-terlambat="true" @endif
                                    class="bg-white align-middle"
                                >
                                    <td class="px-4 py-3">
                                        @if ($item['preview_gambar'])
                                            <img
                                                src="{{ $item['preview_gambar'] }}"
                                                alt="Pratinjau desain {{ $item['user_nama'] }}"
                                                loading="lazy"
                                                class="h-14 w-14 rounded-input border border-border object-cover"
                                            >
                                        @else
                                            <span
                                                class="inline-flex h-14 w-14 items-center justify-center rounded-input border border-dashed border-border bg-blush-light text-text-muted"
                                                title="Belum ada pratinjau"
                                            >
                                                <i data-lucide="image" class="h-5 w-5" aria-hidden="true"></i>
                                                <span class="sr-only">Belum ada pratinjau desain {{ $item['user_nama'] }}</span>
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 font-medium text-text">
                                        {{ $item['produk_nama'] }}
                                    </td>

                                    <td class="px-4 py-3 text-text">
                                        {{ $item['user_nama'] }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-text">
                                        {{ $item['waktu_submit'] }} WIB
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-text">
                                        {{ $item['hari_menunggu'] }} hari
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="flex flex-col items-start gap-1.5">
                                            <x-status-chip domain="desain" status="menunggu_validasi" />

                                            @if ($item['terlambat'])
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-warning">
                                                    <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Terlambat Divalidasi
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-3">
                                        <a
                                            href="{{ route('validasi.show', $item['id']) }}"
                                            aria-label="Lihat detail desain {{ $item['user_nama'] }}"
                                            title="Lihat detail"
                                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                        >
                                            <i data-lucide="eye" class="h-5 w-5" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
