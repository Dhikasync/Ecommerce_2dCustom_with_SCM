@extends('layouts.admin')

@section('title', 'Laporan Keuangan — Nichibag.id')

@section('bagian', 'Laporan Keuangan')

@section('content')
    @php
        $formatRupiah = fn (int $nilai): string => ($nilai < 0 ? '-Rp ' : 'Rp ').number_format(abs($nilai), 0, ',', '.');
        $formatWaktu = fn (?string $iso): string => $iso === null || $iso === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->format('d/m/Y H:i').' WIB';
        $formatTanggal = fn (?string $tanggal): string => $tanggal === null || $tanggal === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y');

        $periode = $rekap['periode'];
        $galatDari = $errors->has('dari');
        $galatSampai = $errors->has('sampai');
        $kosong = $rekap['pemasukan'] === []
            && $rekap['pengeluaran'] === []
            && $rekap['koreksi'] === [];

        $tautanEkspor = fn (string $format): string => route('admin.laporan-keuangan.ekspor', [
            'format' => $format,
            'dari' => $periode['dari'],
            'sampai' => $periode['sampai'],
        ]);

        $kartuRingkasan = [
            [
                'kunci' => 'pemasukan',
                'label' => 'Pemasukan',
                'nilai' => $rekap['total_pemasukan'],
                'keterangan' => 'Pembayaran Lunas pada periode ini',
                'ikon' => 'credit-card',
            ],
            [
                'kunci' => 'pengeluaran',
                'label' => 'Pengeluaran',
                'nilai' => $rekap['total_pengeluaran'],
                'keterangan' => 'PO selesai dengan jumlah aktual diterima',
                'ikon' => 'package',
            ],
            [
                'kunci' => 'laba-kotor',
                'label' => 'Laba Kotor',
                'nilai' => $rekap['laba_kotor'],
                'keterangan' => 'Pemasukan + koreksi refund - pengeluaran',
                'ikon' => 'chart-line',
            ],
            [
                'kunci' => 'nilai-persediaan',
                'label' => 'Nilai Persediaan',
                'nilai' => $nilaiPersediaan,
                'keterangan' => 'Estimasi nilai stok fisik gudang saat ini',
                'ikon' => 'boxes',
            ],
        ];
    @endphp

    <div data-halaman-laporan-keuangan class="mx-auto max-w-7xl">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Laporan Keuangan
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    Rekap pemasukan, pengeluaran, laba kotor, dan nilai persediaan toko untuk periode yang dipilih.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ $tautanEkspor('pdf') }}"
                    data-unduh-laporan="pdf"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                >
                    <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Unduh PDF</span>
                </a>
                <a
                    href="{{ $tautanEkspor('csv') }}"
                    data-unduh-laporan="csv"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                >
                    <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Unduh CSV</span>
                </a>
            </div>
        </header>

        {{-- Filter tanggal CMP-02 dengan ikon calendar. --}}
        <form
            method="GET"
            action="{{ route('admin.laporan-keuangan.index') }}"
            data-form-filter-laporan
            class="mt-6 flex flex-col gap-3 rounded-card border border-border bg-white p-4 shadow-card sm:flex-row sm:flex-wrap sm:items-start"
        >
            <div>
                <label for="laporan-dari" class="block text-sm font-medium text-text">Dari tanggal</label>
                <div class="relative mt-1.5">
                    <i
                        data-lucide="calendar"
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 {{ $galatDari ? 'text-danger' : 'text-text-muted' }}"
                        aria-hidden="true"
                    ></i>
                    <input
                        type="date"
                        id="laporan-dari"
                        name="dari"
                        value="{{ old('dari', $periode['dari']) }}"
                        @if ($galatDari) aria-invalid="true" aria-describedby="laporan-dari-error" @endif
                        class="h-12 min-h-[44px] w-full rounded-input border bg-white pr-3 pl-10 text-base text-text transition-colors duration-200 ease-out focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 sm:w-44 {{ $galatDari ? 'border-danger' : 'border-border' }}"
                    >
                </div>
                @if ($galatDari)
                    <p id="laporan-dari-error" data-field-error="dari" class="mt-1.5 flex items-start gap-1.5 text-sm text-danger">
                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>{{ $errors->first('dari') }}</span>
                    </p>
                @endif
            </div>

            <div>
                <label for="laporan-sampai" class="block text-sm font-medium text-text">Sampai tanggal</label>
                <div class="relative mt-1.5">
                    <i
                        data-lucide="calendar"
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 {{ $galatSampai ? 'text-danger' : 'text-text-muted' }}"
                        aria-hidden="true"
                    ></i>
                    <input
                        type="date"
                        id="laporan-sampai"
                        name="sampai"
                        value="{{ old('sampai', $periode['sampai']) }}"
                        @if ($galatSampai) aria-invalid="true" aria-describedby="laporan-sampai-error" @endif
                        class="h-12 min-h-[44px] w-full rounded-input border bg-white pr-3 pl-10 text-base text-text transition-colors duration-200 ease-out focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 sm:w-44 {{ $galatSampai ? 'border-danger' : 'border-border' }}"
                    >
                </div>
                @if ($galatSampai)
                    <p id="laporan-sampai-error" data-field-error="sampai" class="mt-1.5 flex items-start gap-1.5 text-sm text-danger">
                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>{{ $errors->first('sampai') }}</span>
                    </p>
                @endif
            </div>

            <button
                type="submit"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon sm:mt-[26px]"
            >
                <i data-lucide="search" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Terapkan</span>
            </button>

            <p class="text-xs text-text-muted sm:mt-[42px] sm:ml-auto" data-periode-laporan>
                Periode {{ $formatTanggal($periode['dari']) }} – {{ $formatTanggal($periode['sampai']) }}
            </p>
        </form>

        {{-- CMP-11: skeleton kartu ringkasan saat filter tanggal diproses. --}}
        <div
            data-laporan-skeleton
            hidden
            role="status"
            aria-busy="true"
            aria-label="Memuat laporan keuangan"
            class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            @for ($i = 0; $i < 4; $i++)
                <div data-skeleton-kartu-laporan class="rounded-card border border-border bg-white p-5 shadow-card" aria-hidden="true">
                    <div class="skeleton-shimmer h-11 w-11 rounded-input"></div>
                    <div class="mt-4 space-y-2">
                        <div class="skeleton-shimmer h-4 w-2/3 rounded-sm"></div>
                        <div class="skeleton-shimmer h-8 w-1/2 rounded-sm"></div>
                        <div class="skeleton-shimmer h-3 w-3/4 rounded-sm"></div>
                    </div>
                </div>
            @endfor
        </div>

        <div data-laporan-konten>
            <section aria-label="Ringkasan laporan keuangan" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($kartuRingkasan as $kartu)
                    <div
                        data-kartu-laporan="{{ $kartu['kunci'] }}"
                        class="flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card"
                    >
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="{{ $kartu['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <div class="mt-4">
                            <p class="text-sm font-medium text-text-muted">{{ $kartu['label'] }}</p>
                            <p class="mt-1 font-heading text-2xl font-medium break-words tabular-nums {{ $kartu['nilai'] < 0 ? 'text-danger' : 'text-maroon' }}">
                                {{ $formatRupiah($kartu['nilai']) }}
                            </p>
                            <p class="mt-1 text-xs text-text-muted">{{ $kartu['keterangan'] }}</p>
                        </div>
                    </div>
                @endforeach
            </section>

            @if ($kosong)
                <div data-laporan-kosong class="mt-6">
                    <x-empty-state
                        judul="Tidak ada transaksi pada periode ini"
                        pesan="Pemasukan dari pesanan Lunas dan pengeluaran dari PO selesai yang tercatat pada periode ini akan muncul di sini."
                    />
                </div>
            @else
                {{-- Tabel rekap hanya untuk membaca; laporan tetap dihitung saat diminta. --}}
                <section aria-labelledby="judul-pemasukan" class="mt-8">
                    <h2 id="judul-pemasukan" class="font-heading text-2xl font-medium text-maroon">
                        Rekap Pemasukan
                    </h2>
                    <p class="mt-1 text-sm text-text-muted">
                        Pembayaran Lunas pada periode {{ $formatTanggal($periode['dari']) }} – {{ $formatTanggal($periode['sampai']) }}.
                    </p>

                    <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                        <div class="relative overflow-x-auto" role="region" aria-label="Tabel rekap pemasukan" tabindex="0">
                            <table class="w-full min-w-[640px] text-left text-sm" data-tabel-laporan="pemasukan">
                                <thead class="bg-blush-light text-maroon">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Nomor Pesanan</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @forelse ($rekap['pemasukan'] as $masuk)
                                        <tr
                                            data-baris-pemasukan="{{ $masuk['nomor_pesanan'] }}"
                                            class="bg-white align-middle transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                        >
                                            <td class="px-4 py-3 whitespace-nowrap text-text tabular-nums">
                                                {{ $formatWaktu($masuk['tanggal']) }}
                                            </td>
                                            <td class="px-4 py-3 font-medium text-text">
                                                {{ $masuk['nomor_pesanan'] }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                                {{ $formatRupiah($masuk['nominal']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-4 py-4 text-text-muted">
                                                Belum ada pemasukan pada periode ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="bg-ivory">
                                    <tr>
                                        <td colspan="2" class="px-4 py-3 font-semibold text-text">Total Pemasukan</td>
                                        <td class="px-4 py-3 text-right font-semibold text-maroon tabular-nums">
                                            {{ $formatRupiah($rekap['total_pemasukan']) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="judul-pengeluaran" class="mt-8">
                    <h2 id="judul-pengeluaran" class="font-heading text-2xl font-medium text-maroon">
                        Rekap Pengeluaran
                    </h2>
                    <p class="mt-1 text-sm text-text-muted">
                        PO selesai pada periode {{ $formatTanggal($periode['dari']) }} – {{ $formatTanggal($periode['sampai']) }}, dihitung dari jumlah aktual yang diterima.
                    </p>

                    <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                        <div class="relative overflow-x-auto" role="region" aria-label="Tabel rekap pengeluaran" tabindex="0">
                            <table class="w-full min-w-[760px] text-left text-sm" data-tabel-laporan="pengeluaran">
                                <thead class="bg-blush-light text-maroon">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Nomor PO</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Distributor</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @forelse ($rekap['pengeluaran'] as $keluar)
                                        <tr
                                            data-baris-pengeluaran="{{ $keluar['nomor_po'] }}"
                                            class="bg-white align-middle transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                        >
                                            <td class="px-4 py-3 whitespace-nowrap text-text tabular-nums">
                                                {{ $formatTanggal($keluar['tanggal']) }}
                                            </td>
                                            <td class="px-4 py-3 font-medium text-text">
                                                {{ $keluar['nomor_po'] }}
                                            </td>
                                            <td class="px-4 py-3 text-text">
                                                {{ $keluar['distributor'] }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                                {{ $formatRupiah($keluar['nominal']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-4 text-text-muted">
                                                Belum ada pengeluaran pada periode ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="bg-ivory">
                                    <tr>
                                        <td colspan="3" class="px-4 py-3 font-semibold text-text">Total Pengeluaran</td>
                                        <td class="px-4 py-3 text-right font-semibold text-maroon tabular-nums">
                                            {{ $formatRupiah($rekap['total_pengeluaran']) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="judul-koreksi" class="mt-8">
                    <h2 id="judul-koreksi" class="font-heading text-2xl font-medium text-maroon">
                        Koreksi Refund
                    </h2>
                    <p class="mt-1 text-sm text-text-muted">
                        Pengembalian dana yang diproses pada periode {{ $formatTanggal($periode['dari']) }} – {{ $formatTanggal($periode['sampai']) }}.
                    </p>

                    <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                        <div class="relative overflow-x-auto" role="region" aria-label="Tabel koreksi refund" tabindex="0">
                            <table class="w-full min-w-[640px] text-left text-sm" data-tabel-laporan="koreksi">
                                <thead class="bg-blush-light text-maroon">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Nomor Pesanan</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @forelse ($rekap['koreksi'] as $koreksi)
                                        <tr
                                            data-baris-koreksi="{{ $koreksi['nomor_pesanan'] }}"
                                            class="bg-white align-middle transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                        >
                                            <td class="px-4 py-3 whitespace-nowrap text-text tabular-nums">
                                                {{ $formatWaktu($koreksi['tanggal']) }}
                                            </td>
                                            <td class="px-4 py-3 font-medium text-text">
                                                {{ $koreksi['nomor_pesanan'] }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold text-danger tabular-nums">
                                                {{ $formatRupiah($koreksi['nominal']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-4 py-4 text-text-muted">
                                                Tidak ada refund pada periode ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="bg-ivory">
                                    <tr>
                                        <td colspan="2" class="px-4 py-3 font-semibold text-text">Total Koreksi</td>
                                        <td class="px-4 py-3 text-right font-semibold text-danger tabular-nums">
                                            {{ $formatRupiah($rekap['total_koreksi']) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
