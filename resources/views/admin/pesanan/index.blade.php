@extends('layouts.admin')

@section('title', 'Antrian Pesanan & Produksi — Nichibag.id')

@section('bagian', 'Antrian Pesanan & Produksi')

@section('content')
    @php
        $adaFilter = $filter['status'] !== ''
            || $filter['q'] !== ''
            || $filter['lewat_sla']
            || $filter['pembayaran'] !== ''
            || $filter['dibayar_dari'] !== ''
            || $filter['dibayar_sampai'] !== ''
            || $filter['produk_id'] !== '';
    @endphp

    <div data-halaman-pesanan class="mx-auto max-w-7xl">
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Antrian Pesanan &amp; Produksi
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Pesanan Diproses, Sedang Dicetak, dan Siap Kirim diurutkan berdasarkan tenggat SLA terdekat.
            </p>
        </header>

        <form
            method="GET"
            action="{{ route('admin.pesanan.index') }}"
            data-filter-pesanan
            class="mt-6 rounded-card border border-border bg-white p-4 shadow-card sm:p-5"
        >
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[240px_minmax(0,1fr)_auto] lg:items-end">
                <x-ui.select
                    label="Status Pesanan"
                    name="status"
                    id="status-pesanan"
                    :options="\App\Support\LabelStatus::filterPesanan()"
                    :selected="$filter['status']"
                    placeholder="Semua Status Produksi"
                    :error="$errors->first('status')"
                />

                <div class="min-w-0">
                    <label for="cari-pesanan" class="mb-1.5 block text-sm font-medium text-text">
                        Cari Pesanan
                    </label>
                    <input
                        type="search"
                        id="cari-pesanan"
                        name="q"
                        value="{{ $filter['q'] }}"
                        placeholder="Cari nomor pesanan atau nama User"
                        class="h-12 w-full rounded-input border border-border bg-white px-4 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus-visible:ring-2 focus-visible:ring-maroon"
                    >
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        <i data-lucide="search" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if ($adaFilter)
                        <a
                            href="{{ route('admin.pesanan.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-border bg-white px-5 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                        >
                            Atur ulang
                        </a>
                    @endif
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 text-sm text-text">
                    <input
                        type="checkbox"
                        name="lewat_sla"
                        value="1"
                        @checked($filter['lewat_sla'])
                        class="h-4 w-4 rounded border-border text-maroon focus-visible:ring-2 focus-visible:ring-maroon"
                    >
                    Hanya yang melewati SLA
                </label>
            </div>

            @foreach (['pembayaran', 'dibayar_dari', 'dibayar_sampai', 'produk_id'] as $kunciFilter)
                @if ($filter[$kunciFilter] !== '')
                    <input type="hidden" name="{{ $kunciFilter }}" value="{{ $filter[$kunciFilter] }}">
                @endif
            @endforeach
        </form>

        @if ($daftar->isEmpty())
            <div data-pesanan-kosong>
                <x-empty-state
                    judul="Tidak ada pesanan dalam antrean produksi"
                    pesan="Pesanan yang sedang Diproses, Sedang Dicetak, atau Siap Kirim akan muncul di sini."
                />
            </div>
        @else
            <div data-pesanan-skeleton hidden>
                <x-skeleton type="tabel" :jumlah="5" label="Memuat antrean pesanan" />
            </div>

            <div
                data-tabel-pesanan-wrapper
                class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                {{-- relative menjaga overflow tabel tetap di dalam region scroll pada viewport sempit. --}}
                <div
                    class="relative overflow-x-auto"
                    role="region"
                    aria-label="Tabel antrean pesanan"
                    tabindex="0"
                >
                    <table class="w-full min-w-[1120px] text-left text-sm" data-tabel-pesanan>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Nomor Pesanan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">User</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Total</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                <tr
                                    data-baris-pesanan="{{ $item['nomor_pesanan'] }}"@if ($item['lewat_sla']) data-lewat-sla="true"@endif
                                    class="align-top {{ $item['lewat_sla'] ? 'bg-warning/5' : 'bg-white' }}"
                                >
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-text">{{ $item['nomor_pesanan'] }}</p>

                                        <ul class="mt-3 space-y-3">
                                            @foreach ($item['item'] as $barisItem)
                                                <li class="flex items-start gap-3" data-item-pesanan>
                                                    @if ($barisItem['preview'])
                                                        <img
                                                            src="{{ $barisItem['preview'] }}"
                                                            alt="Preview desain {{ $barisItem['nama_produk'] }}"
                                                            loading="lazy"
                                                            class="h-12 w-12 shrink-0 rounded-input border border-border object-cover"
                                                        >
                                                    @else
                                                        <span
                                                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-input border border-dashed border-border bg-blush-light text-text-muted"
                                                            title="Produk tanpa desain custom"
                                                        >
                                                            <i data-lucide="shopping-bag" class="h-5 w-5" aria-hidden="true"></i>
                                                            <span class="sr-only">Tanpa preview desain</span>
                                                        </span>
                                                    @endif

                                                    <div class="min-w-0">
                                                        <p class="font-medium text-text">{{ $barisItem['nama_produk'] }}</p>
                                                        <p class="text-xs text-text-muted">
                                                            {{ $barisItem['nama_varian'] }}
                                                            @if ($barisItem['sku'])
                                                                · {{ $barisItem['sku'] }}
                                                            @endif
                                                        </p>
                                                        <p class="mt-0.5 text-xs font-medium text-text">
                                                            {{ $barisItem['quantity'] }} pcs
                                                        </p>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>

                                    <td class="px-4 py-4">
                                        <p class="font-medium text-text">{{ $item['user_nama'] }}</p>

                                        <div class="mt-2 text-xs leading-relaxed text-text-muted" data-alamat-pesanan>
                                            <p class="font-semibold text-text">Alamat Pengiriman</p>
                                            <p>{{ $item['alamat']['nama_penerima'] }}</p>
                                            <p>{{ $item['alamat']['no_hp'] }}</p>
                                            <p>{{ $item['alamat']['alamat_pengiriman'] }}</p>
                                            @if ($item['alamat']['label_lokasi'])
                                                <p>{{ $item['alamat']['label_lokasi'] }}</p>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-text">
                                        {{ $item['total_format'] }}
                                    </td>

                                    <td class="px-4 py-4">
                                        <div class="flex flex-col items-start gap-1.5">
                                            <x-status-chip domain="pesanan" :status="$item['status']" />

                                            @if ($item['sla_hari'] !== null)
                                                <span class="text-xs text-text-muted">
                                                    SLA {{ $item['sla_hari'] }} hari kerja
                                                </span>
                                                @if ($item['estimasi_selesai_label'])
                                                    <span class="text-xs text-text-muted">
                                                        Estimasi selesai {{ $item['estimasi_selesai_label'] }} WIB
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-xs text-text-muted">Tanpa SLA produksi</span>
                                            @endif

                                            @if ($item['lewat_sla'])
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-warning">
                                                    <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Melewati SLA
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-4 text-text">
                                        {{ $item['tanggal'] }}
                                    </td>

                                    <td class="px-4 py-4">
                                        <a
                                            href="/admin/pesanan/{{ $item['nomor_pesanan'] }}"
                                            aria-label="Lihat detail pesanan {{ $item['nomor_pesanan'] }}"
                                            title="Lihat detail"
                                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon"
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
