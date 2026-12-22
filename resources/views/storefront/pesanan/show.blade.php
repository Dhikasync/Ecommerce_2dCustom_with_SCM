@extends('layouts.storefront')

@section('title', 'Detail Pesanan '.$pesanan['nomor_pesanan'].' — Nichibag.id')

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

            $pembatalan = $pesanan['pembatalan'] ?? [];
            $permohonanMenunggu = ($pembatalan['permohonan']['status'] ?? null) === 'menunggu_persetujuan';
            $bisaBatalkan = ! $permohonanMenunggu && (bool) ($pembatalan['bisa_batalkan'] ?? false);
            $bisaAjukan = ! $permohonanMenunggu && (bool) ($pembatalan['bisa_ajukan'] ?? false);
            $modePembatalan = $bisaBatalkan ? 'batalkan' : ($bisaAjukan ? 'ajukan' : null);

            $itemRevisi = collect($pesanan['item'])->first(
                fn (array $item): bool => ($item['desain']['status'] ?? null) === 'perlu_revisi'
                    && filled($item['desain']['tautan_revisi'] ?? null)
            );
            $tautanRevisiUtama = $itemRevisi['desain']['tautan_revisi'] ?? null;
            $tampilkanRevisiUtama = ! $permohonanMenunggu
                && $pesanan['status_desain'] === 'perlu_revisi'
                && filled($tautanRevisiUtama);
            $tampilkanTerima = ! $permohonanMenunggu && $pesanan['status'] === 'dikirim';
            $tampilkanLacak = $pesanan['status'] === 'dikirim'
                && filled($pesanan['tautan_lacak'] ?? null);
            // FR-ORDR-05: form ulasan hanya untuk pesanan Selesai.
            $tampilkanUlasan = $pesanan['status'] === 'selesai';
            $semuaDiulas = $tampilkanUlasan
                && collect($pesanan['item'])->every(fn (array $item): bool => ($item['ulasan'] ?? null) !== null);
            $labelUlasan = $semuaDiulas ? 'Ubah Ulasan' : 'Beri Ulasan';
            $adaAksiPesanan = $tampilkanRevisiUtama
                || $tampilkanTerima
                || $tampilkanLacak
                || $tampilkanUlasan
                || $modePembatalan !== null;
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10">
            <div
                data-pesanan-detail
                data-nomor-pesanan="{{ $pesanan['nomor_pesanan'] }}"
                data-url-pembayaran="{{ route('pembayaran.buat', $pesanan['nomor_pesanan']) }}"
                data-url-cek-pembayaran="{{ route('pembayaran.cek', $pesanan['nomor_pesanan']) }}"
                data-url-login="{{ route('login') }}"
                data-url-terima="{{ route('pesanan.terima', $pesanan['nomor_pesanan']) }}"
                data-url-batalkan="{{ route('pesanan.batalkan', $pesanan['nomor_pesanan']) }}"
                data-url-ajukan-pembatalan="{{ route('pesanan.permohonan-pembatalan', $pesanan['nomor_pesanan']) }}"
                data-snap-url="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                data-client-key="{{ config('services.midtrans.client_key') }}"
            >
                {{-- CMP-11: skeleton tersembunyi saat detail dimuat ulang. --}}
                <div data-pesanan-skeleton hidden>
                    <x-skeleton type="pesanan" />
                </div>

                <div data-pesanan-konten>
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Beranda
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li>
                                <a href="{{ route('pesanan.index') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Pesanan Saya
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                                {{ $pesanan['nomor_pesanan'] }}
                            </li>
                        </ol>
                    </nav>

                    <header class="mt-2">
                        <a
                            href="{{ route('pesanan.index') }}"
                            class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
                        >
                            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Kembali ke Pesanan
                        </a>

                        <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-sm text-text-muted">Detail Pesanan</p>
                                <h1 class="font-heading text-[28px] leading-tight font-medium text-maroon lg:text-[40px]">
                                    {{ $pesanan['nomor_pesanan'] }}
                                </h1>
                                <p class="mt-1 text-sm text-text-muted">
                                    Dibuat {{ $formatWaktu($pesanan['dibuat_pada']) }}
                                </p>
                            </div>

                            {{-- Tiga badge status terpisah: Pesanan, Pembayaran, Desain (CMP-07). --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <div data-badge-status="pesanan" class="flex items-center gap-1.5">
                                    <span class="text-xs font-medium text-text-muted">Pesanan</span>
                                    <x-status-chip domain="pesanan" :status="$pesanan['status']" />
                                </div>
                                <div data-badge-status="pembayaran" class="flex items-center gap-1.5">
                                    <span class="text-xs font-medium text-text-muted">Pembayaran</span>
                                    <x-status-chip domain="pembayaran" :status="$pesanan['status_pembayaran']" />
                                </div>
                                <div data-badge-status="desain" class="flex items-center gap-1.5">
                                    <span class="text-xs font-medium text-text-muted">Desain</span>
                                    <x-status-chip domain="desain" :status="$pesanan['status_desain']" />
                                </div>
                            </div>
                        </div>

                        @if ($pesanan['status'] === 'dibatalkan' && filled($pesanan['alasan_pembatalan'] ?? null))
                            <div
                                data-alasan-pembatalan
                                role="status"
                                class="mt-4 flex items-start gap-2 rounded-card border border-danger/30 bg-white p-4 text-sm text-danger"
                            >
                                <i data-lucide="circle-alert" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                                <span>Alasan pembatalan: {{ $pesanan['alasan_pembatalan'] }}</span>
                            </div>
                        @endif
                    </header>

                    <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-3 lg:gap-10">
                        <div class="space-y-6 lg:col-span-2">
                            {{-- Timeline status vertikal CMP-12. --}}
                            <section aria-labelledby="judul-timeline" class="rounded-card border border-border bg-white p-5 md:p-6">
                                <h2 id="judul-timeline" class="font-heading text-xl font-medium text-maroon">
                                    Status Pesanan
                                </h2>

                                <ol data-timeline-pesanan class="mt-5 space-y-0">
                                    @foreach ($timeline as $indeks => $langkah)
                                        @php
                                            $terakhir = $indeks === count($timeline) - 1;
                                            $keadaan = $langkah['keadaan'];
                                            $ikonLingkaran = $keadaan === 'lewat'
                                                ? 'bg-maroon text-white'
                                                : ($keadaan === 'berjalan'
                                                    ? 'border-2 border-maroon bg-white text-maroon'
                                                    : 'border border-border bg-white text-text-muted');
                                        @endphp

                                        <li
                                            data-langkah-timeline
                                            data-keadaan="{{ $keadaan }}"
                                            @if ($keadaan === 'berjalan')
                                                aria-current="step"
                                            @endif
                                            class="relative flex gap-4 pb-6 last:pb-0"
                                        >
                                            @if (! $terakhir)
                                                <span
                                                    aria-hidden="true"
                                                    class="absolute left-[15px] top-8 h-[calc(100%-1.5rem)] w-0.5 {{ $keadaan === 'lewat' ? 'bg-gold' : 'bg-border' }}"
                                                ></span>
                                            @endif

                                            <span
                                                aria-hidden="true"
                                                class="relative z-[1] flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $ikonLingkaran }}"
                                            >
                                                @if ($keadaan === 'lewat')
                                                    <i data-lucide="check" class="h-4 w-4" aria-hidden="true"></i>
                                                @else
                                                    {{ $indeks + 1 }}
                                                @endif
                                            </span>

                                            <div class="min-w-0 flex-1 pt-0.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="font-heading text-base font-semibold {{ $keadaan === 'berjalan' ? 'text-maroon' : ($keadaan === 'lewat' ? 'text-text' : 'text-text-muted') }}">
                                                        {{ $langkah['nama'] }}
                                                    </h3>

                                                    @if ($langkah['chip'] !== null)
                                                        <x-status-chip :domain="$langkah['chip']['domain']" :status="$langkah['chip']['status']" />
                                                    @endif

                                                    @if ($langkah['sla'] !== null)
                                                        <span
                                                            data-sla-produksi
                                                            class="inline-flex items-center rounded-pill border border-border bg-ivory px-2.5 py-0.5 text-xs font-medium text-text-muted"
                                                        >
                                                            {{ $langkah['sla'] }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <p data-subteks-timeline class="mt-1 text-sm text-text-muted">
                                                    {{ $langkah['subteks'] }}
                                                </p>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            </section>

                            {{-- Daftar item pesanan. --}}
                            <section aria-labelledby="judul-item" class="rounded-card border border-border bg-white p-5 md:p-6">
                                <h2 id="judul-item" class="font-heading text-xl font-medium text-maroon">
                                    Item Pesanan
                                </h2>

                                <ul class="mt-4 divide-y divide-border">
                                    @foreach ($pesanan['item'] as $item)
                                        <li data-item-pesanan class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row">
                                            <div class="shrink-0">
                                                @if ($item['gambar_url'])
                                                    <img
                                                        src="{{ $item['gambar_url'] }}"
                                                        alt="Gambar {{ $item['nama_produk'] }}"
                                                        class="h-20 w-20 rounded-input border border-border object-cover"
                                                    >
                                                @else
                                                    {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                                                    <div
                                                        role="img"
                                                        aria-label="Gambar produk tidak tersedia"
                                                        data-gambar-kosong
                                                        class="h-20 w-20 rounded-input bg-border"
                                                    ></div>
                                                @endif
                                            </div>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-start justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <p class="font-medium text-text">{{ $item['nama_produk'] }}</p>
                                                        <p class="text-sm text-text-muted">{{ $item['nama_varian'] }}</p>
                                                        <p class="mt-1 text-sm text-text-muted">
                                                            {{ $item['quantity'] }} x {{ $formatRupiah($item['harga_satuan']) }}
                                                        </p>
                                                    </div>
                                                    <p class="font-semibold text-maroon">
                                                        {{ $formatRupiah($item['subtotal']) }}
                                                    </p>
                                                </div>

                                                @if ($item['is_custom'] && $item['desain'] !== null)
                                                    <div data-desain-item class="mt-3 flex flex-wrap items-center gap-2">
                                                        <span class="text-xs font-medium text-text-muted">
                                                            Desain v{{ $item['desain']['versi'] }}
                                                        </span>
                                                        <x-status-chip domain="desain" :status="$item['desain']['status']" />

                                                        @if ($item['desain']['status'] === 'perlu_revisi' && filled($item['desain']['tautan_revisi'] ?? null))
                                                            <a
                                                                data-tautan-revisi-desain
                                                                href="{{ $item['desain']['tautan_revisi'] }}"
                                                                class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-maroon underline underline-offset-4 transition-colors duration-200 ease-out hover:text-maroon-hover"
                                                            >
                                                                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                                Revisi Desain
                                                            </a>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>

                            @if ($pesanan['status'] === 'selesai')
                                {{-- FR-ORDR-05: ulasan per item pesanan Selesai. --}}
                                <section
                                    id="ulasan-pesanan"
                                    data-ulasan-pesanan
                                    aria-labelledby="judul-ulasan-pesanan"
                                    class="rounded-card border border-border bg-white p-5 md:p-6"
                                >
                                    <h2 id="judul-ulasan-pesanan" class="font-heading text-xl font-medium text-maroon">
                                        Ulasan Produk
                                    </h2>
                                    <p class="mt-1 text-sm text-text-muted">
                                        Beri rating dan ulasan untuk produk yang sudah Anda terima.
                                    </p>

                                    <ul class="mt-4 divide-y divide-border">
                                        @foreach ($pesanan['item'] as $item)
                                            @php
                                                $ulasan = $item['ulasan'] ?? null;
                                                $sudahDiulas = $ulasan !== null;
                                                $urlFormUlasan = $sudahDiulas
                                                    ? route('pesanan.ulasan.update', [$pesanan['nomor_pesanan'], $ulasan['id']])
                                                    : route('pesanan.ulasan.store', $pesanan['nomor_pesanan']);
                                                $metodeFormUlasan = $sudahDiulas ? 'put' : 'post';
                                                $ratingTerpilih = $ulasan['rating'] ?? 0;
                                                $komentarTerisi = $ulasan['komentar'] ?? '';
                                            @endphp

                                            <li
                                                data-ulasan-produk
                                                data-item-id="{{ $item['id'] }}"
                                                class="py-4 first:pt-0 last:pb-0"
                                            >
                                                <p class="font-medium text-text">{{ $item['nama_produk'] }}</p>
                                                <p class="text-sm text-text-muted">{{ $item['nama_varian'] }}</p>

                                                @if ($sudahDiulas)
                                                    <div
                                                        data-ulasan-tersimpan
                                                        class="mt-3 rounded-input border border-border bg-ivory p-4"
                                                    >
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span
                                                                role="img"
                                                                aria-label="Rating {{ $ulasan['rating'] }} dari 5"
                                                                class="flex items-center gap-0.5"
                                                            >
                                                                @for ($bintang = 1; $bintang <= 5; $bintang++)
                                                                    <i
                                                                        data-lucide="star"
                                                                        class="h-4 w-4 {{ $bintang <= $ulasan['rating'] ? 'fill-gold text-gold' : 'text-border' }}"
                                                                        aria-hidden="true"
                                                                    ></i>
                                                                @endfor
                                                                <span class="sr-only">Rating {{ $ulasan['rating'] }} dari 5</span>
                                                            </span>

                                                            @if ($ulasan['is_edited'])
                                                                <span
                                                                    data-ulasan-diedit
                                                                    class="inline-flex items-center rounded-pill border border-border bg-white px-2.5 py-0.5 text-xs font-medium text-text-muted"
                                                                >
                                                                    Diedit
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <p class="mt-2 text-sm text-text">{{ $ulasan['komentar'] }}</p>
                                                    </div>

                                                    <details data-edit-ulasan class="mt-2">
                                                        <summary
                                                            class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
                                                        >
                                                            <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                            Edit Ulasan
                                                        </summary>
                                                @endif

                                                <form
                                                    data-form-ulasan
                                                    data-url="{{ $urlFormUlasan }}"
                                                    data-metode="{{ $metodeFormUlasan }}"
                                                    class="mt-3 space-y-3"
                                                    novalidate
                                                >
                                                    @unless ($sudahDiulas)
                                                        <input type="hidden" name="order_item_id" value="{{ $item['id'] }}">
                                                    @endunless

                                                    <fieldset>
                                                        <legend class="text-sm font-semibold text-text">
                                                            Rating <span class="text-maroon" aria-hidden="true">*</span>
                                                        </legend>
                                                        <div data-pilihan-rating class="mt-1 flex items-center gap-1">
                                                            @for ($bintang = 5; $bintang >= 1; $bintang--)
                                                                <label
                                                                    data-bintang="{{ $bintang }}"
                                                                    class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-full transition-colors duration-200 ease-out hover:bg-blush-light focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-maroon"
                                                                >
                                                                    <input
                                                                        type="radio"
                                                                        name="rating"
                                                                        value="{{ $bintang }}"
                                                                        data-rating-ulasan
                                                                        class="sr-only"
                                                                        required
                                                                        @if ($ratingTerpilih === $bintang) checked @endif
                                                                    >
                                                                    <i
                                                                        data-lucide="star"
                                                                        class="h-6 w-6 {{ $bintang <= $ratingTerpilih ? 'fill-gold text-gold' : 'text-border' }}"
                                                                        aria-hidden="true"
                                                                    ></i>
                                                                    <span class="sr-only">Rating {{ $bintang }}</span>
                                                                </label>
                                                            @endfor
                                                        </div>
                                                    </fieldset>

                                                    <div>
                                                        <label
                                                            for="komentar-ulasan-{{ $item['id'] }}"
                                                            class="block text-sm font-semibold text-text"
                                                        >
                                                            Ulasan <span class="text-maroon" aria-hidden="true">*</span>
                                                        </label>
                                                        <textarea
                                                            id="komentar-ulasan-{{ $item['id'] }}"
                                                            name="komentar"
                                                            data-komentar-ulasan
                                                            required
                                                            maxlength="1000"
                                                            rows="3"
                                                            class="mt-1.5 min-h-[100px] w-full rounded-input border border-border bg-white px-4 py-3 text-base text-text transition-colors duration-200 ease-out focus:border-maroon focus:ring-2 focus:ring-maroon/20 focus:outline-none"
                                                        >{{ $komentarTerisi }}</textarea>
                                                    </div>

                                                    <p
                                                        data-error-ulasan
                                                        role="alert"
                                                        hidden
                                                        class="flex items-start gap-2 text-sm text-danger"
                                                    >
                                                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                        <span data-teks-error-ulasan></span>
                                                    </p>

                                                    <button
                                                        type="submit"
                                                        data-kirim-ulasan
                                                        data-varian="secondary"
                                                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                                    >
                                                        <i data-lucide="send" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                        <span data-label-kirim-ulasan>
                                                            {{ $sudahDiulas ? 'Simpan Perubahan' : 'Kirim Ulasan' }}
                                                        </span>
                                                    </button>
                                                </form>

                                                @if ($sudahDiulas)
                                                    </details>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif

                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                {{-- Alamat pengiriman (salinan saat checkout). --}}
                                <section aria-labelledby="judul-alamat" class="rounded-card border border-border bg-white p-5 md:p-6">
                                    <h2 id="judul-alamat" class="flex items-center gap-2 font-heading text-lg font-medium text-maroon">
                                        <i data-lucide="map-pin" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                                        Alamat Pengiriman
                                    </h2>

                                    <div data-alamat-pengiriman class="mt-3 space-y-1 text-sm text-text">
                                        <p class="font-semibold">{{ $pesanan['alamat']['nama_penerima'] }}</p>
                                        <p class="text-text-muted">{{ $pesanan['alamat']['no_hp'] }}</p>
                                        <p>{{ $pesanan['alamat']['alamat_pengiriman'] }}</p>
                                        @if (filled($pesanan['alamat']['label_lokasi'] ?? null))
                                            <p class="text-text-muted">{{ $pesanan['alamat']['label_lokasi'] }}</p>
                                        @endif
                                    </div>
                                </section>

                                {{-- Kurir, nomor resi + tautan lacak (hanya saat Dikirim). --}}
                                <section aria-labelledby="judul-kurir" class="rounded-card border border-border bg-white p-5 md:p-6">
                                    <h2 id="judul-kurir" class="flex items-center gap-2 font-heading text-lg font-medium text-maroon">
                                        <i data-lucide="truck" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                                        Pengiriman
                                    </h2>

                                    <div data-kurir-pengiriman class="mt-3 space-y-2 text-sm text-text">
                                        @if ($pesanan['kurir'] !== null)
                                            <p class="font-semibold">
                                                {{ $pesanan['kurir']['nama'] }} — {{ $pesanan['kurir']['layanan'] }}
                                            </p>
                                        @else
                                            <p class="text-text-muted">Kurir belum tersedia</p>
                                        @endif

                                        @if ($pesanan['status'] === 'dikirim')
                                            @if (filled($pesanan['nomor_resi'] ?? null))
                                                <p>
                                                    <span class="text-text-muted">Nomor Resi:</span>
                                                    <span class="font-semibold">{{ $pesanan['nomor_resi'] }}</span>
                                                </p>
                                            @endif

                                            @if (filled($pesanan['pesan_tracking'] ?? null))
                                                <p class="text-text-muted">{{ $pesanan['pesan_tracking'] }}</p>
                                            @endif

                                            @if (filled($pesanan['tautan_lacak'] ?? null))
                                                <a
                                                    data-tautan-lacak
                                                    href="{{ $pesanan['tautan_lacak'] }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-maroon underline underline-offset-4 transition-colors duration-200 ease-out hover:text-maroon-hover"
                                                >
                                                    Lacak Paket
                                                    <i data-lucide="external-link" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                </a>
                                            @endif
                                        @endif
                                    </div>
                                </section>
                            </div>

                            @if (! empty($pesanan['pembayaran']))
                                {{-- FR-PAYM-04 #1/#2: riwayat transaksi + status refund. --}}
                                <section
                                    data-riwayat-pembayaran
                                    aria-labelledby="judul-riwayat-pembayaran"
                                    class="rounded-card border border-border bg-white p-5 md:p-6"
                                >
                                    <h2 id="judul-riwayat-pembayaran" class="flex items-center gap-2 font-heading text-lg font-medium text-maroon">
                                        <i data-lucide="credit-card" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                                        Riwayat Pembayaran
                                    </h2>

                                    <ul class="mt-4 divide-y divide-border">
                                        @foreach ($pesanan['pembayaran'] as $bayar)
                                            <li data-pembayaran-item class="py-4 first:pt-0 last:pb-0">
                                                <div class="flex flex-wrap items-start justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <p class="text-sm text-text-muted">
                                                            {{ $formatWaktu($bayar['tanggal']) }}
                                                        </p>
                                                        <p class="font-medium text-text">
                                                            {{ $labelMetode($bayar['metode']) }}
                                                        </p>
                                                        <p class="text-sm font-semibold text-maroon">
                                                            {{ $formatRupiah($bayar['nominal']) }}
                                                        </p>
                                                    </div>
                                                    <x-status-chip domain="pembayaran" :status="$bayar['status']" />
                                                </div>

                                                @if ($bayar['refund'] !== null)
                                                    <p data-status-refund class="mt-2 text-sm text-info">
                                                        Dana dikembalikan {{ $formatRupiah((int) $bayar['refund']['jumlah_dikembalikan']) }}
                                                        pada {{ $formatWaktu($bayar['refund']['dikembalikan_pada']) }}
                                                    </p>
                                                @endif

                                                @if ($bayar['bisa_unduh_bukti'])
                                                    <a
                                                        data-unduh-bukti
                                                        href="{{ route('riwayat-pembayaran.bukti', $bayar['id']) }}"
                                                        class="mt-2 inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-maroon underline underline-offset-4 transition-colors duration-200 ease-out hover:text-maroon-hover"
                                                    >
                                                        <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                        Unduh Bukti Bayar
                                                    </a>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif
                        </div>

                        {{-- Ringkasan biaya + aksi, sticky di desktop. --}}
                        <aside class="lg:col-span-1">
                            <div class="space-y-4 lg:sticky lg:top-24">
                                <div
                                    data-ringkasan-pesanan
                                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                >
                                    <h2 class="font-heading text-xl font-medium text-maroon">
                                        Ringkasan Biaya
                                    </h2>

                                    <dl class="mt-4 space-y-2 text-sm">
                                        <div class="flex items-center justify-between gap-3">
                                            <dt class="text-text-muted">Subtotal</dt>
                                            <dd class="font-medium text-text">{{ $formatRupiah($pesanan['subtotal_barang']) }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <dt class="text-text-muted">Ongkir</dt>
                                            <dd class="font-medium text-text">{{ $formatRupiah($pesanan['ongkir']) }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <dt class="text-text-muted">Diskon</dt>
                                            <dd class="font-medium text-text">-{{ $formatRupiah($pesanan['diskon_voucher']) }}</dd>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between gap-3 border-t border-border pt-3">
                                            <dt class="text-base font-semibold text-text">Total</dt>
                                            <dd class="text-lg font-semibold text-maroon">{{ $formatRupiah($pesanan['total']) }}</dd>
                                        </div>
                                    </dl>
                                </div>

                                @if ($pesanan['status'] === 'menunggu_pembayaran' && ! $permohonanMenunggu)
                                    @php
                                        $timer = \App\Support\HitungMundurPembayaran::untuk($pesanan['kadaluwarsa_pada']);
                                        $warnaTimer = match ($timer['status']) {
                                            'mendesak' => 'text-warning',
                                            'kedaluwarsa' => 'text-danger',
                                            default => 'text-maroon',
                                        };
                                    @endphp

                                    {{-- CMP-17: timer batas bayar + aksi pembayaran. --}}
                                    <div
                                        data-aksi-pembayaran
                                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                    >
                                        <div
                                            data-countdown-pembayaran
                                            data-kadaluwarsa="{{ $pesanan['kadaluwarsa_pada'] }}"
                                            data-status-countdown="{{ $timer['status'] }}"
                                            class="flex items-start gap-3"
                                        >
                                            <span
                                                data-ikon-countdown
                                                class="mt-0.5 shrink-0 {{ $warnaTimer }}"
                                                aria-hidden="true"
                                            >
                                                <i data-lucide="{{ $timer['ikon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                                            </span>

                                            <div class="min-w-0 flex-1">
                                                <p
                                                    data-teks-countdown
                                                    class="font-heading text-xl leading-snug font-semibold {{ $warnaTimer }}"
                                                >
                                                    <span data-label-countdown>{{ $timer['label'] }}</span>
                                                    <span data-angka-countdown @if ($timer['sisa'] === null) hidden @endif>{{ $timer['sisa'] }}</span>
                                                </p>

                                                <p
                                                    data-label-status-countdown
                                                    @if ($timer['status'] !== 'mendesak') hidden @endif
                                                    class="mt-1 text-xs font-semibold text-warning"
                                                >
                                                    Segera berakhir
                                                </p>

                                                <p data-tenggat-countdown class="mt-1 text-sm text-text-muted">
                                                    {{ $timer['tenggat'] }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="mt-4 space-y-2">
                                            <button
                                                type="button"
                                                data-bayar-sekarang
                                                data-varian="primary"
                                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                            >
                                                <i data-lucide="credit-card" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                <span data-label-bayar>Bayar Sekarang</span>
                                            </button>

                                            <button
                                                type="button"
                                                data-cek-status-pembayaran
                                                data-varian="secondary"
                                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                            >
                                                <i data-lucide="refresh-cw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                <span data-label-cek>Cek Status Pembayaran</span>
                                            </button>
                                        </div>

                                        <p
                                            data-pesan-pembayaran
                                            role="alert"
                                            hidden
                                            class="mt-3 rounded-input border border-danger/30 bg-danger/5 px-3 py-2 text-sm text-danger"
                                        ></p>
                                    </div>
                                @endif

                                @if ($permohonanMenunggu)
                                    {{-- FR-ORDR-02 #2: banner mengunci aksi yang bertentangan. --}}
                                    <div
                                        data-banner-permohonan
                                        role="status"
                                        class="flex items-start gap-3 rounded-card border border-warning bg-warning/10 p-4 text-sm text-text"
                                    >
                                        <i data-lucide="clock" class="mt-0.5 h-5 w-5 shrink-0 text-warning" aria-hidden="true"></i>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-maroon">
                                                Permohonan pembatalan menunggu persetujuan Admin
                                            </p>
                                            @if (filled($pembatalan['permohonan']['alasan'] ?? null))
                                                <p class="mt-1 text-text-muted">
                                                    Alasan: {{ $pembatalan['permohonan']['alasan'] }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if ($adaAksiPesanan)
                                    <div
                                        data-aksi-pesanan
                                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                    >
                                        <h2 class="font-heading text-xl font-medium text-maroon">
                                            Aksi Pesanan
                                        </h2>

                                        <div class="mt-4 space-y-2">
                                            @if ($tampilkanRevisiUtama)
                                                <a
                                                    data-aksi="revisi"
                                                    data-varian="primary"
                                                    href="{{ $tautanRevisiUtama }}"
                                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                >
                                                    <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Revisi Desain
                                                </a>
                                            @endif

                                            @if ($tampilkanTerima)
                                                <button
                                                    type="button"
                                                    data-konfirmasi-diterima
                                                    data-varian="primary"
                                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    <i data-lucide="circle-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    <span data-label-terima>Konfirmasi Diterima</span>
                                                </button>
                                            @endif

                                            @if ($tampilkanLacak)
                                                <a
                                                    data-aksi="lacak"
                                                    data-varian="secondary"
                                                    href="{{ $pesanan['tautan_lacak'] }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                >
                                                    <i data-lucide="external-link" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Lacak Paket
                                                </a>
                                            @endif

                                            @if ($tampilkanUlasan)
                                                <a
                                                    data-aksi="ulasan"
                                                    data-varian="primary"
                                                    href="#ulasan-pesanan"
                                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                >
                                                    <i data-lucide="star" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    {{ $labelUlasan }}
                                                </a>
                                            @endif

                                            @if ($modePembatalan !== null)
                                                <button
                                                    type="button"
                                                    data-buka-pembatalan="{{ $modePembatalan }}"
                                                    data-varian="destructive"
                                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-danger px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    <i data-lucide="{{ $modePembatalan === 'batalkan' ? 'trash-2' : 'message-circle' }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    {{ $modePembatalan === 'batalkan' ? 'Batalkan Pesanan' : 'Ajukan Pembatalan' }}
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </aside>
                    </div>
                </div>

                @if ($modePembatalan !== null)
                    {{-- CMP-09: modal alasan pembatalan / permohonan pembatalan. --}}
                    <dialog
                        data-dialog-pembatalan
                        data-mode="{{ $modePembatalan }}"
                        aria-labelledby="judul-pembatalan"
                        class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card bg-white p-0 text-text shadow-card backdrop:bg-maroon/40"
                    >
                        <form data-form-pembatalan novalidate class="p-6">
                            <div class="flex items-start justify-between gap-4">
                                <h2 id="judul-pembatalan" class="font-heading text-[28px] leading-tight font-medium text-maroon">
                                    {{ $modePembatalan === 'batalkan' ? 'Batalkan Pesanan?' : 'Ajukan Pembatalan?' }}
                                </h2>
                                <button
                                    type="button"
                                    data-tutup-pembatalan
                                    aria-label="Tutup"
                                    class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                                </button>
                            </div>

                            <p class="mt-2 text-sm text-text-muted">
                                @if ($modePembatalan === 'batalkan')
                                    Pesanan akan dibatalkan dan stok yang sempat direservasi dilepas.
                                @else
                                    Permohonan akan ditinjau Admin sebelum pesanan dibatalkan.
                                @endif
                            </p>

                            <p class="mt-4 text-sm text-text-muted">* wajib diisi</p>

                            <label for="alasan-pembatalan" class="mt-2 block text-sm font-semibold text-text">
                                Alasan Pembatalan <span class="text-maroon" aria-hidden="true">*</span>
                            </label>
                            <textarea
                                id="alasan-pembatalan"
                                name="alasan"
                                data-alasan-pembatalan
                                required
                                maxlength="500"
                                rows="4"
                                class="mt-1.5 min-h-[120px] w-full rounded-input border border-border bg-white px-4 py-3 text-base text-text transition-colors duration-200 ease-out focus:border-maroon focus:ring-2 focus:ring-maroon/20 focus:outline-none"
                            ></textarea>

                            <p
                                data-error-pembatalan
                                role="alert"
                                hidden
                                class="mt-2 flex items-start gap-2 text-sm text-danger"
                            >
                                <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span data-teks-error-pembatalan></span>
                            </p>

                            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    data-tutup-pembatalan
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    data-kirim-pembatalan
                                    data-varian="destructive"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-danger px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <i data-lucide="{{ $modePembatalan === 'batalkan' ? 'trash-2' : 'message-circle' }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-label-kirim-pembatalan>
                                        {{ $modePembatalan === 'batalkan' ? 'Ya, Batalkan' : 'Ya, Ajukan' }}
                                    </span>
                                </button>
                            </div>
                        </form>
                    </dialog>
                @endif
            </div>
        </div>
    </main>

    <x-storefront-footer />
@endsection
