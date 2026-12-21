@extends('layouts.storefront')

@section('title', 'Preview Desain — '.($produk['nama'] ?? 'Produk Custom').' — Nichibag.id')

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
            $labelVarian = $varian === null
                ? 'Varian belum dipilih'
                : collect([$varian['ukuran'], $varian['warna'], $varian['ketebalan']])
                    ->filter(fn ($nilai) => filled($nilai))
                    ->implode(' / ');
            $labelVarian = $labelVarian !== '' ? $labelVarian : ($varian['sku'] ?? 'Varian belum dipilih');
            $kanvasLebar = max(1, (int) ($dataPreview['kanvas']['lebar'] ?? 800));
            $kanvasTinggi = max(1, (int) ($dataPreview['kanvas']['tinggi'] ?? 600));
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">
            @if ($gagal)
                <div
                    data-preview-gagal
                    role="alert"
                    class="mx-auto max-w-xl rounded-card border border-border bg-white p-6 text-center shadow-card md:p-10"
                >
                    <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-pill bg-blush-light text-maroon">
                        <i data-lucide="triangle-alert" class="h-7 w-7" aria-hidden="true"></i>
                    </span>
                    <h1 class="mt-4 font-heading text-[28px] leading-tight font-medium text-maroon md:text-[32px]">
                        Preview Gagal Dimuat
                    </h1>
                    <p class="mt-2 text-base text-text-muted">{{ $pesanGagal }}</p>

                    <a
                        href="{{ $editUrl }}"
                        class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Edit Lagi
                    </a>
                </div>
            @else
                <div
                    data-preview-desain
                    data-design-id="{{ $desain['id'] }}"
                    data-sudah-login="1"
                    data-variant-id="{{ $varian['id'] ?? '' }}"
                    data-jumlah="{{ $jumlah ?? '' }}"
                    data-url-simpan-preview="{{ route('desain.preview.store', $desain['id']) }}"
                    data-url-keranjang="{{ route('keranjang.item.store') }}"
                    data-url-keranjang-index="{{ route('keranjang.index') }}"
                    data-edit-url="{{ $editUrl }}"
                >
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">Beranda</a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">Katalog</a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">Preview Desain</li>
                        </ol>
                    </nav>

                    <header class="mt-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">S-CDSN-02</p>
                        <h1 class="mt-1 font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                            Preview Desain
                        </h1>
                        <p class="mt-1 text-base text-text-muted">{{ $produk['nama'] ?? 'Produk Custom' }}</p>
                    </header>

                    {{-- CMP-11: skeleton frame yang sama saat preview dirender, bukan spinner. --}}
                    <div data-preview-skeleton class="mt-6">
                        <x-skeleton type="preview" />
                    </div>

                    <div data-preview-konten hidden class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-5">
                        <section aria-label="Render preview desain" class="lg:col-span-3">
                            <div class="rounded-lg border border-border bg-white p-4 shadow-card md:p-6">
                                <div
                                    data-preview-kanvas
                                    class="relative w-full overflow-hidden rounded-card bg-white"
                                    style="aspect-ratio: {{ $kanvasLebar }} / {{ $kanvasTinggi }};"
                                ></div>
                                <p class="mt-3 text-xs leading-relaxed text-text-muted">
                                    Render ini menggabungkan template dan elemen desain sedekat mungkin dengan hasil cetak.
                                </p>
                            </div>
                        </section>

                        <aside aria-label="Detail produk custom" class="lg:col-span-2">
                            <div class="rounded-card border border-border bg-white p-5 shadow-card md:p-6">
                                <h2 class="font-heading text-2xl font-medium text-maroon">
                                    {{ $produk['nama'] ?? 'Produk Custom' }}
                                </h2>

                                <dl class="mt-4 space-y-3 text-sm">
                                    <div>
                                        <dt class="text-text-muted">Varian</dt>
                                        <dd class="font-semibold text-text">{{ $labelVarian }}</dd>
                                        @if ($varian !== null && filled($varian['sku'] ?? null))
                                            <dd class="text-xs text-text-muted">{{ $varian['sku'] }}</dd>
                                        @endif
                                    </div>
                                    <div>
                                        <dt class="text-text-muted">Jumlah</dt>
                                        <dd class="font-semibold text-text">
                                            {{ $jumlah !== null ? $jumlah.' pcs' : '-' }}
                                        </dd>
                                    </div>
                                    @if ($varian !== null)
                                        <div>
                                            <dt class="text-text-muted">MOQ</dt>
                                            <dd class="font-semibold text-text">MOQ {{ $varian['moq'] }} pcs</dd>
                                        </div>
                                        <div>
                                            <dt class="text-text-muted">Harga</dt>
                                            <dd class="font-semibold text-text">
                                                Rp {{ number_format($varian['harga'], 0, ',', '.') }}
                                                <span class="text-xs font-normal text-text-muted">/ pcs</span>
                                            </dd>
                                        </div>
                                    @endif
                                </dl>

                                @if ($produk !== null)
                                    <p class="mt-4 flex items-start gap-2 rounded-input border border-border bg-blush-light px-4 py-3 text-sm text-text">
                                        <i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                        <span>Estimasi Waktu Produksi: {{ $produk['sla_hari'] }} hari kerja setelah status desain Disetujui DAN status pembayaran Lunas</span>
                                    </p>
                                @endif

                                <div class="mt-6 flex flex-col gap-2">
                                    <button
                                        type="button"
                                        data-tambah-keranjang
                                        @disabled($varian === null)
                                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill px-4 text-sm font-medium transition-colors duration-200 ease-out @if ($varian === null) cursor-not-allowed bg-border text-text-muted @else bg-maroon text-white hover:bg-maroon-hover @endif"
                                    >
                                        <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        <span data-tambah-keranjang-label>Tambahkan ke Keranjang</span>
                                    </button>

                                    <a
                                        href="{{ $editUrl }}"
                                        data-edit-lagi
                                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                    >
                                        <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Edit Lagi
                                    </a>
                                </div>

                                @if ($varian === null)
                                    <p class="mt-2 text-xs leading-relaxed text-text-muted">
                                        Pilih varian di halaman produk terlebih dahulu sebelum menambahkan desain ke keranjang.
                                    </p>
                                @endif
                            </div>
                        </aside>
                    </div>

                    <div
                        data-preview-gagal
                        role="alert"
                        hidden
                        class="mx-auto mt-6 max-w-xl rounded-card border border-border bg-white p-6 text-center shadow-card md:p-10"
                    >
                        <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-pill bg-blush-light text-maroon">
                            <i data-lucide="triangle-alert" class="h-7 w-7" aria-hidden="true"></i>
                        </span>
                        <h2 class="mt-4 font-heading text-2xl font-medium text-maroon">Preview Gagal Dimuat</h2>
                        <p class="mt-2 text-base text-text-muted">Preview gagal dimuat, periksa kembali elemen desain</p>
                        <a
                            href="{{ $editUrl }}"
                            class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                        >
                            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Edit Lagi
                        </a>
                    </div>

                    <script type="application/json" data-preview-data>@json($dataPreview, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
                </div>
            @endif
        </div>

        <x-ui.toast />
    </main>

    <x-storefront-footer />
@endsection
