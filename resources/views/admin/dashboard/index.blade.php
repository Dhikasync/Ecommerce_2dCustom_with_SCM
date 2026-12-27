@extends('layouts.admin')

@section('title', 'Dashboard Admin Ecommerce — Nichibag.id')

@section('bagian', 'Dashboard')

@section('content')
    <div data-halaman-dashboard>
        {{-- CMP-11: skeleton kartu ringkasan tampil saat dashboard dimuat ulang. --}}
        <div data-dashboard-skeleton hidden>
            <x-skeleton type="dashboard" />
        </div>

        <div data-dashboard-konten>
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Dashboard Admin Ecommerce
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Ringkasan tugas dan aktivitas toko hari ini.
            </p>

            @if ($dashboardKosong)
                <div
                    data-dashboard-kosong
                    role="status"
                    class="mt-4 flex items-start gap-3 rounded-card border border-border bg-blush-light px-4 py-3 text-sm text-text-muted"
                >
                    <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                    <p>Belum ada aktivitas — ringkasan tugas, pesanan, dan penjualan masih kosong.</p>
                </div>
            @endif
        </header>

        <section aria-labelledby="judul-ringkasan-tugas" class="mt-8">
            <h2 id="judul-ringkasan-tugas" class="font-heading text-2xl font-medium text-maroon">
                Ringkasan Tugas
            </h2>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('validasi.index') }}" data-kartu-dashboard="validasi-menunggu" data-nilai="{{ $ringkasanTugas['validasi_menunggu'] }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="file-check" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Desain Menunggu Validasi</p>
                        <p class="mt-1 font-heading text-4xl font-medium text-maroon">
                            {{ $ringkasanTugas['validasi_menunggu'] }}
                        </p>
                        <p class="mt-1 text-xs text-text-muted">Buka antrean validasi</p>
                    </div>
                </a>

                <a href="{{ route('validasi.index', ['terlambat' => 1]) }}" data-kartu-dashboard="validasi-terlambat" data-nilai="{{ $ringkasanTugas['validasi_terlambat'] }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-warning/10 text-warning">
                            <i data-lucide="triangle-alert" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Terlambat Divalidasi</p>
                        <p class="mt-1 font-heading text-4xl font-medium text-warning">
                            {{ $ringkasanTugas['validasi_terlambat'] }}
                        </p>
                        <p class="mt-1 text-xs text-text-muted">Lebih dari 2 hari kerja</p>
                    </div>
                </a>

                <a href="{{ route('admin.permohonan-pembatalan.index') }}" data-kartu-dashboard="permohonan-pembatalan" data-nilai="{{ $ringkasanTugas['permohonan_pembatalan'] }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="file-x" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Permohonan Pembatalan</p>
                        <p class="mt-1 font-heading text-4xl font-medium text-maroon">
                            {{ $ringkasanTugas['permohonan_pembatalan'] }}
                        </p>
                        <p class="mt-1 text-xs text-text-muted">Menunggu persetujuan</p>
                    </div>
                </a>

                <a href="{{ route('admin.pesanan.index', ['status' => 'siap_kirim']) }}" data-kartu-dashboard="siap-kirim" data-nilai="{{ $ringkasanTugas['siap_kirim'] }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="shopping-bag" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Siap Kirim</p>
                        <p class="mt-1 font-heading text-4xl font-medium text-maroon">
                            {{ $ringkasanTugas['siap_kirim'] }}
                        </p>
                        <p class="mt-1 text-xs text-text-muted">Pesanan menunggu pengiriman</p>
                    </div>
                </a>
            </div>
        </section>

        <section aria-labelledby="judul-ringkasan-pesanan" class="mt-8">
            <h2 id="judul-ringkasan-pesanan" class="font-heading text-2xl font-medium text-maroon">
                Ringkasan Pesanan
            </h2>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('admin.pesanan.index', ['lewat_sla' => 1]) }}" data-kartu-dashboard="lewat-sla" data-nilai="{{ $pesananLewatSla }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-warning/40 bg-warning/5 p-5 shadow-card transition duration-200 ease-out hover:border-warning focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-warning focus-visible:ring-offset-2 sm:col-span-2 xl:col-span-4 xl:flex-row xl:items-center xl:gap-6"
                >
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-input bg-warning/10 text-warning">
                            <i data-lucide="triangle-alert" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-sm font-medium text-text-muted">Pesanan Custom Melewati SLA</p>
                            <p class="mt-1 text-xs text-text-muted">Tenggat produksi pesanan aktif sudah terlewati</p>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-4 xl:mt-0">
                        <p class="font-heading text-4xl font-medium text-warning">
                            {{ $pesananLewatSla }}
                        </p>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-warning" aria-hidden="true"></i>
                    </div>
                </a>

                @foreach ($ringkasanPesanan as $status => $jumlah)
                    @php
                        $label = \App\Support\LabelStatus::PESANAN[$status];
                    @endphp

                    <a href="{{ route('admin.pesanan.index', ['status' => $status]) }}" data-kartu-status="{{ $status }}" data-nilai="{{ $jumlah }}"
                        class="group flex min-h-[44px] items-center justify-between gap-3 rounded-card border border-border bg-white p-4 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-input bg-blush-light text-maroon">
                                <i data-lucide="{{ $label['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                            </span>
                            <span class="text-sm leading-snug font-medium text-text">{{ $label['label'] }}</span>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <span class="font-heading text-2xl font-medium text-maroon">{{ $jumlah }}</span>
                            <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="judul-ringkasan-penjualan" class="mt-8">
            <h2 id="judul-ringkasan-penjualan" class="font-heading text-2xl font-medium text-maroon">
                Ringkasan Penjualan
            </h2>

            <div class="mt-4 flex flex-col gap-4 rounded-card border border-border bg-white p-4 shadow-card lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-sm font-medium text-text-muted">Periode</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2" role="group" aria-label="Pilih periode ringkasan penjualan">
                        @foreach (['hari_ini', '7_hari', '30_hari'] as $pilihan)
                            @php $aktifPeriode = $periode['jenis'] === $pilihan; @endphp
                            <a href="{{ route('dashboard.index', ['periode' => $pilihan]) }}" data-pilih-periode="{{ $pilihan }}"{!! $aktifPeriode ? ' aria-current="true"' : '' !!}
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border px-4 text-sm font-medium transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2 {{ $aktifPeriode ? 'border-maroon bg-maroon text-white' : 'border-border bg-white text-text hover:border-maroon hover:text-maroon' }}"
                            >
                                {{ \App\Support\PeriodePenjualan::PILIHAN[$pilihan] }}
                            </a>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-text-muted" data-periode-aktif>
                        {{ $periode['label'] }} · {{ $periode['dari']->format('d/m/Y') }}–{{ $periode['sampai']->format('d/m/Y') }}
                    </p>
                </div>

                <form method="GET" action="{{ route('dashboard.index') }}" data-form-periode-penjualan class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <input type="hidden" name="periode" value="rentang">
                    <div>
                        <label for="penjualan-dari" class="block text-xs font-medium text-text-muted">Dari tanggal</label>
                        <input type="date" id="penjualan-dari" name="dari" value="{{ $periode['dari']->toDateString() }}"
                            class="mt-1 block min-h-[44px] w-full rounded-input border border-border bg-white px-3 text-sm text-text transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon sm:w-40"
                        >
                    </div>
                    <div>
                        <label for="penjualan-sampai" class="block text-xs font-medium text-text-muted">Sampai tanggal</label>
                        <input type="date" id="penjualan-sampai" name="sampai" value="{{ $periode['sampai']->toDateString() }}"
                            class="mt-1 block min-h-[44px] w-full rounded-input border border-border bg-white px-3 text-sm text-text transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon sm:w-40"
                        >
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill bg-maroon px-5 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                    >
                        Terapkan
                    </button>
                </form>
            </div>

            @php
                $tautanPesananLunas = route('admin.pesanan.index', [
                    'pembayaran' => 'lunas',
                    'dibayar_dari' => $periode['dari']->toDateString(),
                    'dibayar_sampai' => $periode['sampai']->toDateString(),
                ]);
                $produkTerlaris = $ringkasanPenjualan['produk_terlaris'];
                $tautanProdukTerlaris = $produkTerlaris === null
                    ? $tautanPesananLunas
                    : route('admin.pesanan.index', [
                        'pembayaran' => 'lunas',
                        'dibayar_dari' => $periode['dari']->toDateString(),
                        'dibayar_sampai' => $periode['sampai']->toDateString(),
                        'produk_id' => $produkTerlaris['id'],
                    ]);
            @endphp

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <a href="{{ $tautanPesananLunas }}" data-kartu-penjualan="total-penjualan" data-nilai="{{ $ringkasanPenjualan['total_penjualan'] }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="credit-card" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Total Penjualan</p>
                        <p class="mt-1 font-heading text-3xl font-medium text-maroon">
                            Rp {{ number_format($ringkasanPenjualan['total_penjualan'], 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-text-muted">Pembayaran Lunas pada periode ini</p>
                    </div>
                </a>

                <a href="{{ $tautanPesananLunas }}" data-kartu-penjualan="pesanan-lunas" data-nilai="{{ $ringkasanPenjualan['jumlah_pesanan_lunas'] }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="circle-check" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Pesanan Lunas</p>
                        <p class="mt-1 font-heading text-4xl font-medium text-maroon">
                            {{ $ringkasanPenjualan['jumlah_pesanan_lunas'] }}
                        </p>
                        <p class="mt-1 text-xs text-text-muted">Pesanan dibayar pada periode ini</p>
                    </div>
                </a>

                <a href="{{ $tautanProdukTerlaris }}" data-kartu-penjualan="produk-terlaris" data-nilai="{{ $produkTerlaris['jumlah'] ?? 0 }}"
                    class="group flex min-h-[44px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card transition duration-200 ease-out hover:border-maroon hover:shadow-card-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-maroon focus-visible:ring-offset-2"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-input bg-blush-light text-maroon">
                            <i data-lucide="star" class="h-5 w-5" aria-hidden="true"></i>
                        </span>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-text-muted transition-transform duration-200 ease-out group-hover:translate-x-0.5 group-hover:text-maroon" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text-muted">Produk Terlaris</p>
                        @if ($produkTerlaris !== null)
                            <p class="mt-1 font-heading text-2xl font-medium break-words text-maroon">
                                {{ $produkTerlaris['nama'] }}
                            </p>
                            <p class="mt-1 text-xs text-text-muted">{{ $produkTerlaris['jumlah'] }} pcs terjual</p>
                        @else
                            <p class="mt-1 font-heading text-2xl font-medium text-maroon">-</p>
                            <p class="mt-1 text-xs text-text-muted">Belum ada produk terjual</p>
                        @endif
                    </div>
                </a>
            </div>

            @if ($ringkasanPenjualan['jumlah_pesanan_lunas'] === 0 && ! $dashboardKosong)
                <p class="mt-4 rounded-card border border-border bg-blush-light px-4 py-3 text-sm text-text-muted" data-penjualan-kosong>
                    Belum ada aktivitas
                </p>
            @endif
        </section>
        </div>
    </div>
@endsection
