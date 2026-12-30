@extends('layouts.admin')

@section('title', 'Purchase Order — Nichibag.id')

@section('bagian', 'Purchase Order')

@section('content')
    @php
        $formatWaktu = fn (?string $iso): string => $iso === null || $iso === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->format('d/m/Y H:i').' WIB';

        $formatRupiah = fn (int $nilai): string => 'Rp'.number_format($nilai, 0, ',', '.');
    @endphp

    <div data-halaman-po class="mx-auto max-w-7xl">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Purchase Order
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    Pantau pesanan restock ke distributor, barang masuk, dan status setiap PO.
                </p>
            </div>

            <a
                href="{{ route('admin.purchase-order.buat') }}"
                data-po-buat
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
            >
                <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Buat PO</span>
            </a>
        </header>

        @if (! $adaPo)
            <div data-po-kosong>
                <x-empty-state
                    judul="Belum ada Purchase Order"
                    pesan="Purchase Order yang dibuat untuk restock akan muncul di sini."
                />
            </div>
        @else
            {{-- CMP-11: skeleton tabel CMP-14 saat halaman dimuat ulang setelah aksi PO. --}}
            <div data-po-skeleton hidden>
                <x-skeleton type="tabel" :jumlah="4" label="Memuat daftar purchase order" />
            </div>

            @php
                $filterAktif = $filterStatus !== null || $lewatEstimasi;
                $kunciFilter = $lewatEstimasi ? 'lewat_estimasi' : ($filterStatus ?? 'semua');
            @endphp

            <nav
                data-filter-po
                data-filter-po-aktif="{{ $kunciFilter }}"
                aria-label="Filter Purchase Order"
                class="mt-6 flex flex-wrap items-center gap-2"
            >
                <a
                    href="{{ route('admin.purchase-order.index') }}"
                    data-filter-po-link="semua"
                    @if (! $filterAktif) aria-current="true" @endif
                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2 {{ ! $filterAktif ? 'border-maroon bg-maroon text-white' : 'border-border bg-white text-text hover:border-maroon hover:text-maroon' }}"
                >
                    Semua
                </a>

                @foreach (\App\Support\LabelStatus::PO as $statusFilter => $labelFilter)
                    <a
                        href="{{ route('admin.purchase-order.index', ['status' => $statusFilter]) }}"
                        data-filter-po-link="{{ $statusFilter }}"
                        @if (! $lewatEstimasi && $filterStatus === $statusFilter) aria-current="true" @endif
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2 {{ ! $lewatEstimasi && $filterStatus === $statusFilter ? 'border-maroon bg-maroon text-white' : 'border-border bg-white text-text hover:border-maroon hover:text-maroon' }}"
                    >
                        {{ $labelFilter['label'] }}
                    </a>
                @endforeach

                <a
                    href="{{ route('admin.purchase-order.index', ['lewat_estimasi' => 1]) }}"
                    data-filter-po-link="lewat_estimasi"
                    @if ($lewatEstimasi) aria-current="true" @endif
                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-warning focus-visible:ring-offset-2 {{ $lewatEstimasi ? 'border-warning bg-warning text-white' : 'border-border bg-white text-text hover:border-warning hover:text-warning' }}"
                >
                    Melewati Estimasi
                </a>
            </nav>

            @if ($daftar === [])
                <div data-po-filter-kosong>
                    <x-empty-state
                        judul="Tidak ada Purchase Order {{ $lewatEstimasi ? 'yang melewati estimasi' : 'berstatus '.\App\Support\LabelStatus::po((string) $filterStatus)['label'] }}"
                        pesan="Hapus filter untuk melihat seluruh Purchase Order."
                    />
                </div>
            @else
            <div
                data-tabel-po-wrapper
                class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                <div
                    class="relative overflow-x-auto"
                    role="region"
                    aria-label="Tabel purchase order"
                    tabindex="0"
                >
                    <table class="w-full min-w-[880px] text-left text-sm" data-tabel-po>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Nomor PO</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Distributor</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                <tr
                                    data-baris-po="{{ $item['id'] }}"
                                    data-po-status="{{ $item['status'] }}"
                                    data-nomor-po="{{ $item['nomor_po'] }}"
                                    @if ($item['lewat_estimasi']) data-po-lewat-estimasi="true" @endif
                                    class="bg-white align-middle transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                >
                                    <td class="px-4 py-3">
                                        <span class="block font-semibold text-text">{{ $item['nomor_po'] }}</span>
                                        <span class="mt-0.5 block text-xs text-text-muted">
                                            {{ $item['jumlah_item'] }} item
                                        </span>
                                    </td>

                                    <td class="px-4 py-3">
                                        <span class="block font-medium text-text">
                                            {{ $item['distributor']['nama_toko'] }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-text-muted">
                                            {{ $item['distributor']['no_hp'] }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                        {{ $formatRupiah($item['total_biaya']) }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <x-status-chip domain="po" :status="$item['status']" />
                                        @if ($item['lewat_estimasi'])
                                            <span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-warning">
                                                <i data-lucide="triangle-alert" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                                                Melewati Estimasi
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-text tabular-nums">
                                        {{ $formatWaktu($item['dibuat_pada']) }}
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <a
                                            href="{{ route('admin.purchase-order.detail', $item['id']) }}"
                                            data-detail-po="{{ $item['id'] }}"
                                            aria-label="Lihat detail PO {{ $item['nomor_po'] }}"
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
        @endif
    </div>
@endsection
