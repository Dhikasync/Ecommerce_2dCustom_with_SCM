@extends('layouts.storefront')

@section('title', 'Keranjang Belanja — Nichibag.id')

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
            $labelVarian = fn (array $item): string => collect([
                $item['ukuran'] ?? null,
                $item['warna'] ?? null,
                $item['ketebalan'] ?? null,
            ])->filter(fn ($nilai) => filled($nilai))->implode(' / ') ?: ($item['sku'] ?? 'Varian');
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-32 md:px-6 lg:px-8 lg:pt-10 lg:pb-10">
            <div
                data-keranjang
                data-url-item-base="{{ url('/keranjang/item') }}"
                data-url-keranjang="{{ route('keranjang.index') }}"
                data-url-checkout="{{ route('checkout.tampil') }}"
                data-url-login="{{ route('login') }}"
            >
                {{-- CMP-11: skeleton tersembunyi, ditampilkan saat keranjang dimuat ulang. --}}
                <div data-keranjang-skeleton hidden>
                    <x-skeleton type="cart" />
                </div>

                <div data-keranjang-konten>
                @if (session('error'))
                    <div
                        data-flash-error
                        role="alert"
                        class="mb-4 flex items-start gap-2 rounded-card border border-danger/30 bg-white p-4 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <header>
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">Beranda</a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">Keranjang Belanja</li>
                        </ol>
                    </nav>

                    <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                        Keranjang Belanja
                    </h1>
                    <p class="mt-2 max-w-xl text-base text-text-muted">
                        Produk jadi dan produk custom disimpan di dua bagian terpisah dengan checkout masing-masing.
                    </p>
                </header>

                {{-- CMP-12: stepper checkout 2 langkah, langkah Keranjang aktif. --}}
                <nav aria-label="Langkah checkout" data-stepper-checkout class="mt-6">
                    <ol class="flex items-center gap-3">
                        <li aria-current="step" class="flex items-center gap-2.5">
                            <span
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-maroon bg-white text-sm font-semibold text-maroon"
                                aria-hidden="true"
                            >
                                1
                            </span>
                            <span class="text-sm font-semibold text-maroon">Keranjang</span>
                        </li>
                        <li aria-hidden="true" class="h-px min-w-6 flex-1 bg-gold"></li>
                        <li class="flex items-center gap-2.5 text-text-muted">
                            <span
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-border bg-white text-sm font-semibold text-text-muted"
                                aria-hidden="true"
                            >
                                2
                            </span>
                            <span class="text-sm font-medium">Data &amp; Pengiriman</span>
                        </li>
                    </ol>
                </nav>

                @if ($kosong)
                    <div data-keranjang-kosong class="mt-6">
                        <x-empty-state
                            judul="Keranjang masih kosong"
                            pesan="Yuk, cari hadiah yang pas buat orang tersayang."
                        >
                            <a
                                href="{{ route('home') }}"
                                data-jelajahi-katalog
                                class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                            >
                                <i data-lucide="store" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                Jelajahi Katalog
                            </a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[65fr_35fr] lg:items-start">
                        <div class="order-last space-y-6 lg:order-first">
                            @if (count($jadi['items']) > 0)
                                <section
                                    data-bagian-jadi
                                    aria-labelledby="judul-bagian-jadi"
                                    class="rounded-card border border-border bg-white p-4 shadow-card md:p-6"
                                >
                                    <header class="flex items-center gap-2.5">
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-blush-light text-maroon">
                                            <i data-lucide="store" class="h-5 w-5" aria-hidden="true"></i>
                                        </span>
                                        <h2 id="judul-bagian-jadi" class="font-heading text-2xl font-medium text-maroon">
                                            Produk Jadi
                                        </h2>
                                    </header>

                                    <ul class="mt-4 divide-y divide-border">
                                        @foreach ($jadi['items'] as $item)
                                            <li
                                                data-item-keranjang
                                                data-item-id="{{ $item['id'] }}"
                                                data-jenis="jadi"
                                                class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start"
                                            >
                                                <div class="shrink-0">
                                                    @if ($item['gambar_url'])
                                                        <img
                                                            src="{{ $item['gambar_url'] }}"
                                                            alt="{{ $item['nama'] }}"
                                                            data-gambar-item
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
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <h3 class="text-base font-semibold text-text">{{ $item['nama'] }}</h3>
                                                            <p class="mt-0.5 text-sm text-text-muted">{{ $labelVarian($item) }}</p>
                                                        </div>

                                                        <button
                                                            type="button"
                                                            data-hapus-item
                                                            data-item-id="{{ $item['id'] }}"
                                                            aria-label="Hapus {{ $item['nama'] }}"
                                                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-danger"
                                                        >
                                                            <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                                                        </button>
                                                    </div>

                                                    <p class="mt-2 text-sm text-text">
                                                        <span class="font-semibold">{{ $formatRupiah($item['harga_satuan']) }}</span>
                                                        <span class="text-text-muted"> / pcs</span>
                                                    </p>

                                                    <div class="mt-3 flex flex-wrap items-center gap-3">
                                                        <div
                                                            role="group"
                                                            aria-label="Jumlah {{ $item['nama'] }}"
                                                            class="inline-flex items-center rounded-input border border-border bg-white"
                                                        >
                                                            <button
                                                                type="button"
                                                                data-kurang-jumlah
                                                                aria-label="Kurangi jumlah {{ $item['nama'] }}"
                                                                @disabled($item['quantity'] <= $item['moq'])
                                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-l-input text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:text-text-muted disabled:hover:bg-white"
                                                            >
                                                                <i data-lucide="minus" class="h-4 w-4" aria-hidden="true"></i>
                                                            </button>

                                                            <label for="jumlah-item-{{ $item['id'] }}" class="sr-only">
                                                                Jumlah {{ $item['nama'] }}
                                                            </label>
                                                            <input
                                                                id="jumlah-item-{{ $item['id'] }}"
                                                                data-jumlah-item
                                                                type="number"
                                                                inputmode="numeric"
                                                                min="{{ $item['moq'] }}"
                                                                max="{{ $item['stok_tersedia'] }}"
                                                                value="{{ $item['quantity'] }}"
                                                                class="h-11 min-h-[44px] w-14 border-x border-border bg-white text-center text-base font-semibold text-text focus:outline-none"
                                                            >

                                                            <button
                                                                type="button"
                                                                data-tambah-jumlah
                                                                aria-label="Tambah jumlah {{ $item['nama'] }}"
                                                                @disabled($item['stok_tersedia'] <= 0 || $item['quantity'] >= $item['stok_tersedia'])
                                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-r-input text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:text-text-muted disabled:hover:bg-white"
                                                            >
                                                                <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
                                                            </button>
                                                        </div>

                                                        <p class="text-xs text-text-muted">MOQ {{ $item['moq'] }} pcs</p>
                                                    </div>

                                                    <p class="mt-3 text-sm text-text-muted">
                                                        Subtotal:
                                                        <span data-subtotal-item class="font-semibold text-text">{{ $formatRupiah($item['subtotal']) }}</span>
                                                    </p>

                                                    @if ($item['label'] !== null)
                                                        <p
                                                            data-label-masalah
                                                            role="status"
                                                            class="mt-3 inline-flex items-center gap-1.5 rounded-pill border border-warning/40 bg-warning/10 px-3 py-1.5 text-sm font-medium text-text"
                                                        >
                                                            <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0 text-warning" aria-hidden="true"></i>
                                                            <span>{{ $item['label'] }}</span>
                                                        </p>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif

                            @if (count($custom['items']) > 0)
                                <section
                                    data-bagian-custom
                                    aria-labelledby="judul-bagian-custom"
                                    class="rounded-card border border-border bg-white p-4 shadow-card md:p-6"
                                >
                                    <header class="flex items-center gap-2.5">
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-blush-light text-maroon">
                                            <i data-lucide="gift" class="h-5 w-5" aria-hidden="true"></i>
                                        </span>
                                        <h2 id="judul-bagian-custom" class="font-heading text-2xl font-medium text-maroon">
                                            Produk Custom
                                        </h2>
                                    </header>

                                    <ul class="mt-4 divide-y divide-border">
                                        @foreach ($custom['items'] as $item)
                                            <li
                                                data-item-keranjang
                                                data-item-id="{{ $item['id'] }}"
                                                data-jenis="custom"
                                                class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start"
                                            >
                                                <div class="shrink-0">
                                                    @if ($item['preview_url'])
                                                        <img
                                                            src="{{ $item['preview_url'] }}"
                                                            alt="Preview desain {{ $item['nama'] }}"
                                                            data-preview-custom
                                                            class="h-20 w-20 rounded-input border border-border bg-white object-contain"
                                                        >
                                                    @else
                                                        {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                                                        <div
                                                            role="img"
                                                            aria-label="Preview desain tidak tersedia"
                                                            data-gambar-kosong
                                                            class="h-20 w-20 rounded-input bg-border"
                                                        ></div>
                                                    @endif
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <h3 class="text-base font-semibold text-text">{{ $item['nama'] }}</h3>
                                                                <span class="inline-flex items-center gap-1 rounded-sm bg-maroon px-2 py-1 text-xs font-semibold text-white">
                                                                    <i data-lucide="gift" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                                                    Custom
                                                                </span>
                                                            </div>
                                                            <p class="mt-0.5 text-sm text-text-muted">{{ $labelVarian($item) }}</p>
                                                        </div>

                                                        <button
                                                            type="button"
                                                            data-hapus-item
                                                            data-item-id="{{ $item['id'] }}"
                                                            aria-label="Hapus {{ $item['nama'] }}"
                                                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-danger"
                                                        >
                                                            <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                                                        </button>
                                                    </div>

                                                    <p class="mt-2 text-sm text-text">
                                                        <span class="font-semibold">{{ $formatRupiah($item['harga_satuan']) }}</span>
                                                        <span class="text-text-muted"> / pcs</span>
                                                    </p>

                                                    <p class="mt-2 text-sm text-text-muted">
                                                        Jumlah:
                                                        <span class="font-semibold text-text">{{ $item['quantity'] }} pcs</span>
                                                    </p>

                                                    <p class="mt-2 text-sm text-text-muted">
                                                        Subtotal:
                                                        <span data-subtotal-item class="font-semibold text-text">{{ $formatRupiah($item['subtotal']) }}</span>
                                                    </p>

                                                    @if ($item['label'] !== null)
                                                        <p
                                                            data-label-masalah
                                                            role="status"
                                                            class="mt-3 inline-flex items-center gap-1.5 rounded-pill border border-warning/40 bg-warning/10 px-3 py-1.5 text-sm font-medium text-text"
                                                        >
                                                            <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0 text-warning" aria-hidden="true"></i>
                                                            <span>{{ $item['label'] }}</span>
                                                        </p>
                                                    @endif

                                                    @if ($item['edit_url'])
                                                        <a
                                                            href="{{ $item['edit_url'] }}"
                                                            data-edit-desain
                                                            class="mt-3 inline-flex min-h-[44px] items-center gap-1.5 rounded-pill pr-3 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
                                                        >
                                                            <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                            Edit Desain
                                                        </a>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif
                        </div>

                        <aside aria-label="Ringkasan keranjang" class="order-first space-y-4 lg:order-last lg:sticky lg:top-24">
                            @if (count($jadi['items']) > 0)
                                <section
                                    data-ringkasan-jadi
                                    aria-labelledby="judul-ringkasan-jadi"
                                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                >
                                    <h2 id="judul-ringkasan-jadi" class="font-heading text-xl font-medium text-maroon">
                                        Ringkasan Produk Jadi
                                    </h2>

                                    <dl class="mt-4 space-y-2 text-sm">
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-text-muted">Subtotal</dt>
                                            <dd class="font-semibold text-text">{{ $formatRupiah($jadi['total']) }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-text-muted">Ongkir</dt>
                                            <dd class="text-right text-text-muted">Dihitung saat checkout</dd>
                                        </div>
                                    </dl>

                                    <div class="mt-4 border-t border-dashed border-border pt-4">
                                        <div class="flex items-start justify-between gap-4 text-base font-semibold text-maroon">
                                            <span>Total</span>
                                            <span>{{ $formatRupiah($jadi['total']) }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-text-muted">Total belum termasuk ongkir.</p>
                                    </div>

                                    <button
                                        type="button"
                                        data-checkout-jadi
                                        data-checkout-jenis="jadi"
                                        @disabled(! $jadi['bisa_checkout'])
                                        @if (! $jadi['bisa_checkout'])
                                            aria-describedby="petunjuk-checkout-jadi"
                                        @endif
                                        class="mt-4 inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                    >
                                        <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Checkout Produk Jadi
                                    </button>

                                    @if (! $jadi['bisa_checkout'])
                                        <p id="petunjuk-checkout-jadi" class="mt-2 text-xs text-danger">
                                            Hapus atau sesuaikan item bermasalah sebelum melanjutkan checkout.
                                        </p>
                                    @endif
                                </section>
                            @endif

                            @if (count($custom['items']) > 0)
                                <section
                                    data-ringkasan-custom
                                    aria-labelledby="judul-ringkasan-custom"
                                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                >
                                    <h2 id="judul-ringkasan-custom" class="font-heading text-xl font-medium text-maroon">
                                        Ringkasan Produk Custom
                                    </h2>

                                    <dl class="mt-4 space-y-2 text-sm">
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-text-muted">Subtotal</dt>
                                            <dd class="font-semibold text-text">{{ $formatRupiah($custom['total']) }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-text-muted">Ongkir</dt>
                                            <dd class="text-right text-text-muted">Dihitung saat checkout</dd>
                                        </div>
                                    </dl>

                                    <div class="mt-4 border-t border-dashed border-border pt-4">
                                        <div class="flex items-start justify-between gap-4 text-base font-semibold text-maroon">
                                            <span>Total</span>
                                            <span>{{ $formatRupiah($custom['total']) }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-text-muted">Total belum termasuk ongkir.</p>
                                    </div>

                                    <button
                                        type="button"
                                        data-checkout-custom
                                        data-checkout-jenis="custom"
                                        @disabled(! $custom['bisa_checkout'])
                                        @if (! $custom['bisa_checkout'])
                                            aria-describedby="petunjuk-checkout-custom"
                                        @endif
                                        class="mt-4 inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                    >
                                        <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Checkout Produk Custom
                                    </button>

                                    @if (! $custom['bisa_checkout'])
                                        <p id="petunjuk-checkout-custom" class="mt-2 text-xs text-danger">
                                            Hapus atau sesuaikan item bermasalah sebelum melanjutkan checkout.
                                        </p>
                                    @endif
                                </section>
                            @endif
                        </aside>
                    </div>

                    {{-- CTA sticky mobile: tombol checkout terpisah per bagian. --}}
                    <div
                        data-cta-keranjang
                        role="region"
                        aria-label="Aksi checkout"
                        class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-white/95 p-3 shadow-card backdrop-blur lg:hidden"
                    >
                        <div class="mx-auto flex w-full max-w-[1280px] gap-2">
                            @if (count($jadi['items']) > 0)
                                <button
                                    type="button"
                                    data-checkout-jadi
                                    data-checkout-jenis="jadi"
                                    @disabled(! $jadi['bisa_checkout'])
                                    @if (! $jadi['bisa_checkout'])
                                        aria-describedby="petunjuk-checkout-jadi"
                                    @endif
                                    class="inline-flex h-12 min-h-[44px] flex-1 items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                >
                                    <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Checkout Produk Jadi
                                </button>
                            @endif

                            @if (count($custom['items']) > 0)
                                <button
                                    type="button"
                                    data-checkout-custom
                                    data-checkout-jenis="custom"
                                    @disabled(! $custom['bisa_checkout'])
                                    @if (! $custom['bisa_checkout'])
                                        aria-describedby="petunjuk-checkout-custom"
                                    @endif
                                    class="inline-flex h-12 min-h-[44px] flex-1 items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                >
                                    <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Checkout Produk Custom
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
                </div>
            </div>
        </div>
    </main>

    <x-ui.toast />

    <x-storefront-footer />
@endsection
