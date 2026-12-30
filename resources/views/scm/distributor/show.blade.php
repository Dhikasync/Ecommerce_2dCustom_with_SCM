@extends('layouts.admin')

@section('title', $distributor['nama_toko'].' — Data Distributor Nichibag.id')

@section('bagian', 'Data Distributor')

@section('content')
    @php
        $formatWaktu = fn (?string $iso): string => $iso === null || $iso === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->format('d/m/Y H:i').' WIB';

        $formatRupiah = fn (int $nilai): string => 'Rp'.number_format($nilai, 0, ',', '.');
    @endphp

    <div data-halaman-detail-distributor class="mx-auto max-w-7xl">
        <a
            href="{{ route('admin.distributor.index') }}"
            data-kembali-distributor
            class="inline-flex min-h-[44px] items-center gap-2 rounded-pill px-2 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            <span>Kembali ke Data Distributor</span>
        </a>

        <header class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    {{ $distributor['nama_toko'] }}
                </h1>
                <p
                    data-kontak-distributor
                    class="mt-1 text-base text-text-muted tabular-nums"
                >
                    WhatsApp: {{ $distributor['no_hp'] }}
                </p>
            </div>

            <a
                href="{{ route('admin.distributor.edit', $distributor['id']) }}"
                data-ubah-distributor
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
            >
                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Ubah Distributor</span>
            </a>
        </header>

        {{-- Varian yang biasa disuplai. --}}
        <section class="mt-8" aria-labelledby="judul-varian-distributor">
            <h2 id="judul-varian-distributor" class="font-heading text-2xl font-medium text-maroon">
                Varian yang Disuplai
            </h2>

            @if ($distributor['variants'] === [])
                <div
                    data-varian-kosong
                    class="mt-4 rounded-card border border-border bg-white p-6 text-sm text-text-muted shadow-card"
                >
                    Belum ada varian yang disuplai.
                </div>
            @else
                <div
                    data-varian-distributor
                    class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card"
                >
                    <ul class="divide-y divide-border">
                        @foreach ($distributor['variants'] as $varian)
                            <li class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <span class="block font-semibold text-text">
                                        {{ $varian['nama_produk'] ?? '-' }}
                                    </span>
                                    <span class="mt-0.5 block text-xs text-text-muted">
                                        {{ $varian['sku'] }}@if ($varian['nama_varian'] !== null) &middot; {{ $varian['nama_varian'] }}@endif
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        {{-- Riwayat PO distributor. --}}
        <section class="mt-8" aria-labelledby="judul-riwayat-po">
            <h2 id="judul-riwayat-po" class="font-heading text-2xl font-medium text-maroon">
                Riwayat Purchase Order
            </h2>

            @if ($distributor['riwayat_po'] === [])
                <div
                    data-riwayat-po-kosong
                    class="mt-4 rounded-card border border-border bg-white p-6 text-sm text-text-muted shadow-card"
                >
                    Belum ada Purchase Order untuk distributor ini.
                </div>
            @else
                <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                    <div
                        class="relative overflow-x-auto"
                        role="region"
                        aria-label="Tabel riwayat PO distributor"
                        tabindex="0"
                    >
                        <table class="w-full min-w-[760px] text-left text-sm" data-tabel-riwayat-po>
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Nomor PO</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($distributor['riwayat_po'] as $po)
                                    <tr
                                        data-baris-riwayat-po="{{ $po['id'] }}"
                                        class="bg-white align-middle transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                    >
                                        <td class="px-4 py-3 font-semibold text-text">
                                            {{ $po['nomor_po'] }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                            {{ $formatRupiah($po['total_biaya']) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <x-status-chip domain="po" :status="$po['status']" />
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-text tabular-nums">
                                            {{ $formatWaktu($po['dibuat_pada']) }}
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a
                                                href="{{ route('admin.purchase-order.detail', $po['id']) }}"
                                                data-detail-po="{{ $po['id'] }}"
                                                aria-label="Lihat detail PO {{ $po['nomor_po'] }}"
                                                title="Lihat detail"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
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
        </section>
    </div>
@endsection
