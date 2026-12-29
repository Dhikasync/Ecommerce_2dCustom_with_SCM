@extends('layouts.admin')

@section('title', 'Kartu Stok '.$varian['sku'].' — Nichibag.id')

@section('bagian', 'Kartu Stok')

@section('content')
    @php
        $formatWaktu = fn (?string $iso): string => $iso === null || $iso === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->format('d/m/Y H:i').' WIB';

        $labelTipe = fn (string $tipe): string => match ($tipe) {
            'stok_awal' => 'Stok Awal',
            'penjualan' => 'Penjualan',
            'restock' => 'Restock',
            'pembatalan' => 'Pembatalan',
            'penyesuaian' => 'Penyesuaian',
            default => \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $tipe)),
        };

        $detailVarian = array_filter([
            $varian['ukuran'],
            $varian['warna'],
            $varian['ketebalan'],
        ]);
    @endphp

    <div data-halaman-kartu-stok class="mx-auto max-w-7xl">
        <a
            href="{{ route('admin.stok.index') }}"
            data-kembali-stok
            class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            Kembali ke Stok Gudang
        </a>

        <header class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-medium text-text-muted">Kartu Stok</p>
                <h1 class="mt-1 break-words font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    {{ $varian['nama_produk'] ?? '-' }}
                </h1>
                <p class="mt-1 text-sm text-text-muted">
                    SKU <span class="font-medium text-text">{{ $varian['sku'] }}</span>
                    @if ($detailVarian !== [])
                        <span aria-hidden="true">&middot;</span> {{ implode(' / ', $detailVarian) }}
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span class="text-xs font-medium text-text-muted">Status</span>
                <x-status-chip domain="stok" :status="$varian['status']" />
            </div>
        </header>

        <dl data-ringkasan-stok class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div data-ringkasan="fisik" class="rounded-card border border-border bg-white p-4 shadow-card">
                <dt class="text-xs font-medium text-text-muted">Stok Fisik</dt>
                <dd class="mt-1 font-heading text-2xl font-medium text-text tabular-nums">{{ $varian['stok_fisik'] }}</dd>
            </div>
            <div data-ringkasan="direservasi" class="rounded-card border border-border bg-white p-4 shadow-card">
                <dt class="text-xs font-medium text-text-muted">Stok Direservasi</dt>
                <dd class="mt-1 font-heading text-2xl font-medium text-text tabular-nums">{{ $varian['stok_direservasi'] }}</dd>
            </div>
            <div data-ringkasan="tersedia" class="rounded-card border border-border bg-white p-4 shadow-card">
                <dt class="text-xs font-medium text-text-muted">Stok Tersedia</dt>
                <dd class="mt-1 font-heading text-2xl font-medium text-text tabular-nums">{{ $varian['stok_tersedia'] }}</dd>
            </div>
            <div data-ringkasan="minimum" class="rounded-card border border-border bg-white p-4 shadow-card">
                <dt class="text-xs font-medium text-text-muted">Stok Minimum</dt>
                <dd class="mt-1 font-heading text-2xl font-medium text-text tabular-nums">{{ $varian['stok_minimum'] }}</dd>
            </div>
        </dl>

        <section class="mt-8" aria-labelledby="judul-riwayat-stok">
            <h2 id="judul-riwayat-stok" class="font-heading text-2xl font-medium text-maroon">
                Riwayat Pergerakan Stok
            </h2>
            <p class="mt-1 text-sm text-text-muted">
                Histori pergerakan stok varian, terbaru di atas. Stok Tersedia dihitung dari Stok Fisik dikurangi Stok Direservasi.
            </p>

            @if ($daftar === [])
                <div data-kartu-kosong>
                    <x-empty-state
                        judul="Belum ada pergerakan stok"
                        pesan="Pergerakan stok akan tercatat di sini setelah ada stok awal, penjualan, restock, pembatalan, atau penyesuaian."
                    />
                </div>
            @else
                <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                    <div
                        class="relative overflow-x-auto"
                        role="region"
                        aria-label="Tabel kartu stok"
                        tabindex="0"
                    >
                        <table class="w-full min-w-[880px] text-left text-sm" data-tabel-kartu-stok>
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal WIB</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Tipe</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Masuk / Keluar</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Fisik</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Reservasi</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Tersedia</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($daftar as $item)
                                    <tr
                                        data-baris-gerakan="{{ $item['id'] }}"
                                        data-tipe-gerakan="{{ $item['tipe'] }}"
                                        data-jumlah-masuk="{{ $item['jumlah_masuk'] }}"
                                        data-jumlah-keluar="{{ $item['jumlah_keluar'] }}"
                                        data-stok-fisik="{{ $item['stok_fisik'] }}"
                                        data-stok-direservasi="{{ $item['stok_direservasi'] }}"
                                        data-stok-tersedia="{{ $item['stok_tersedia'] }}"
                                        class="bg-white align-top transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                    >
                                        <td class="whitespace-nowrap px-4 py-3 text-text tabular-nums">
                                            {{ $formatWaktu($item['tanggal']) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-pill bg-blush-light px-2.5 py-1 text-xs font-semibold text-maroon">
                                                {{ $labelTipe($item['tipe']) }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-text tabular-nums">
                                            <span class="block">Masuk: {{ $item['jumlah_masuk'] }}</span>
                                            <span class="block text-text-muted">Keluar: {{ $item['jumlah_keluar'] }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-text tabular-nums">
                                            {{ $item['stok_fisik'] }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-text tabular-nums">
                                            {{ $item['stok_direservasi'] }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                            {{ $item['stok_tersedia'] }}
                                        </td>
                                        <td class="px-4 py-3 text-text">
                                            <span class="block">{{ $item['alasan'] ?? '-' }}</span>
                                            @if (! empty($item['referensi']))
                                                <span class="mt-0.5 block text-xs text-text-muted">{{ $item['referensi'] }}</span>
                                            @endif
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
