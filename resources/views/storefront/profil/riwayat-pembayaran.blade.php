@extends('layouts.storefront')

@section('title', 'Riwayat Pembayaran — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        @php
            $formatRupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
            $formatWaktu = fn (?string $iso): string => $iso === null
                ? ''
                : \Illuminate\Support\Carbon::parse($iso)
                    ->timezone('Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('j F Y, H:i').' WIB';
            $labelMetode = fn (?string $metode): string => match ($metode) {
                'bank_transfer' => 'Transfer Bank',
                'qris' => 'QRIS',
                'credit_card' => 'Kartu Kredit',
                'gopay' => 'GoPay',
                'shopeepay' => 'ShopeePay',
                'echannel' => 'Mandiri Bill',
                'cstore' => 'Gerai Ritel',
                null, '' => 'Belum ditentukan',
                default => ucwords(str_replace('_', ' ', $metode)),
            };
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10">
            <div data-halaman-pembayaran>
                {{-- CMP-11: skeleton tersembunyi, ditampilkan saat halaman riwayat dimuat ulang. --}}
                <div data-pembayaran-skeleton hidden>
                    <x-skeleton type="pembayaran" />
                </div>

                <div data-pembayaran-konten>
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Beranda
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li>
                                <a href="{{ route('profil.tampil') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Profil Saya
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                                Riwayat Pembayaran
                            </li>
                        </ol>
                    </nav>

                    <header>
                        <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                            Riwayat Pembayaran
                        </h1>
                        <p class="mt-2 max-w-xl text-base text-text-muted">
                            Lihat daftar transaksi pembayaran dan status pengembalian dana Anda.
                        </p>
                    </header>

                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">
                        <aside aria-label="Menu profil" class="min-w-0">
                            @include('storefront.profil._navigasi', ['aktif' => 'pembayaran'])
                        </aside>

                        <div class="min-w-0 space-y-4">
                            @if (count($pembayaran) === 0)
                                <div data-pembayaran-kosong>
                                    <x-empty-state
                                        judul="Belum ada riwayat pembayaran"
                                        pesan="Transaksi pembayaran Anda akan muncul di sini setelah Anda menyelesaikan pembayaran pesanan."
                                    />
                                </div>
                            @else
                                <section aria-label="Daftar pembayaran" class="space-y-4">
                                    @foreach ($pembayaran as $bayar)
                                        <article
                                            data-pembayaran-item
                                            data-id="{{ $bayar['id'] }}"
                                            data-status="{{ $bayar['status'] }}"
                                            class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                        >
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">
                                                        Nomor Pesanan
                                                    </p>
                                                    <a
                                                        data-tautan-pesanan
                                                        href="{{ route('pesanan.show', $bayar['nomor_pesanan']) }}"
                                                        class="mt-0.5 inline-flex min-h-[44px] items-center font-heading text-xl font-medium text-maroon underline-offset-4 transition-colors duration-200 ease-out hover:text-maroon-hover hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                    >
                                                        {{ $bayar['nomor_pesanan'] }}
                                                    </a>
                                                </div>

                                                <x-status-chip domain="pembayaran" :status="$bayar['status']" />
                                            </div>

                                            <dl class="mt-3 grid grid-cols-1 gap-3 border-t border-border pt-4 sm:grid-cols-3">
                                                <div>
                                                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">
                                                        Tanggal
                                                    </dt>
                                                    <dd class="mt-0.5 text-sm text-text">
                                                        {{ $formatWaktu($bayar['tanggal']) }}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">
                                                        Metode
                                                    </dt>
                                                    <dd class="mt-0.5 text-sm font-medium text-text">
                                                        {{ $labelMetode($bayar['metode']) }}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">
                                                        Nominal
                                                    </dt>
                                                    <dd class="mt-0.5 text-sm font-semibold text-maroon">
                                                        {{ $formatRupiah((int) $bayar['nominal']) }}
                                                    </dd>
                                                </div>
                                            </dl>

                                            @if ($bayar['refund'] !== null)
                                                <p
                                                    data-status-refund
                                                    class="mt-4 flex items-start gap-2 rounded-input border border-info/30 bg-info/10 p-3 text-sm text-info"
                                                >
                                                    <i data-lucide="refresh-cw" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    <span>
                                                        Dana dikembalikan {{ $formatRupiah((int) $bayar['refund']['jumlah_dikembalikan']) }}
                                                        pada {{ $formatWaktu($bayar['refund']['dikembalikan_pada']) }}
                                                    </span>
                                                </p>
                                            @endif

                                            @if ($bayar['bisa_unduh_bukti'])
                                                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border pt-4">
                                                    <a
                                                        data-unduh-bukti
                                                        href="{{ route('riwayat-pembayaran.bukti', $bayar['id']) }}"
                                                        class="inline-flex min-h-[44px] items-center gap-2 rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                    >
                                                        <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                        Unduh Bukti Bayar
                                                    </a>
                                                </div>
                                            @endif
                                        </article>
                                    @endforeach
                                </section>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <x-storefront-footer />
@endsection
