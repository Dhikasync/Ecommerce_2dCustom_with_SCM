@extends('layouts.storefront')

@section('title', $produk['nama'].' — Nichibag.id')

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
            $pilihan = $pilihan ?? ['varian_id' => null, 'jumlah' => null];
            $varianTerpilih = $pilihan['varian_id'] !== null
                ? collect($produk['varian'])->firstWhere('id', $pilihan['varian_id'])
                : null;
            $hargaTampil = $varianTerpilih ? $varianTerpilih['harga'] : $produk['harga_mulai'];
            $pakaiMulai = ! $varianTerpilih && ($produk['is_custom'] || ($produk['harga_bervariasi'] ?? false));
            $labelHarga = ($pakaiMulai ? 'Mulai ' : '').'Rp '.number_format($hargaTampil, 0, ',', '.');
            $moqTampil = $varianTerpilih ? $varianTerpilih['moq'] : $produk['moq_mulai'];
            $gambarUtama = $produk['galeri'][0] ?? null;
            $stokTotal = collect($produk['varian'])->sum('stok_tersedia');
            $stokTampil = $varianTerpilih ? $varianTerpilih['stok_tersedia'] : $stokTotal;
            $semuaHabis = collect($produk['varian'])->every(fn (array $varian) => $varian['stok_tersedia'] <= 0);
            $labelCtaAktif = $produk['is_custom'] ? 'Kustomisasi Desain' : 'Tambah ke Keranjang';
            $labelCta = $semuaHabis ? 'Stok Habis' : $labelCtaAktif;
            $moqAwal = $varianTerpilih
                ? max(1, (int) $varianTerpilih['moq'])
                : max(1, (int) ($produk['moq_mulai'] ?? 1));
            $jumlahAwal = $varianTerpilih
                ? (int) $pilihan['jumlah']
                : ($stokTotal > 0 ? min($moqAwal, $stokTotal) : $moqAwal);
            $minusNonaktif = $jumlahAwal <= $moqAwal;
            $plusNonaktif = $stokTampil <= 0 || $jumlahAwal >= $stokTampil;
            $ctaAktif = $varianTerpilih !== null && $stokTampil > 0 && $jumlahAwal >= $moqAwal;
        @endphp

        <div
            class="mx-auto w-full max-w-[1280px] px-4 pb-20 pt-6 md:px-6 lg:px-8 lg:py-10"
            data-detail-produk
            data-produk-id="{{ $produk['id'] }}"
            data-is-custom="{{ $produk['is_custom'] ? '1' : '0' }}"
            data-sudah-login="{{ auth()->check() ? '1' : '0' }}"
            data-url-keranjang="{{ route('keranjang.item.store') }}"
            data-url-keranjang-index="{{ route('keranjang.index') }}"
            data-url-login="{{ route('login') }}"
            data-url-produk="{{ route('katalog.show', $produk['id']) }}"
            data-url-editor="{{ route('desain.editor', $produk['id']) }}"
            data-template-id="{{ $produk['template_id'] ?? '' }}"
        >
            {{-- CMP-11 state loading detail: tersembunyi, ditampilkan saat konten detail dimuat ulang. --}}
            <div data-detail-skeleton hidden>
                <x-skeleton type="detail" />
            </div>

            <a
                href="{{ route('home') }}"
                data-kembali-katalog
                class="mb-2 inline-flex min-h-[44px] items-center gap-2 rounded-pill pr-3 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
            >
                <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Kembali ke Katalog
            </a>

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
                    <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">{{ $produk['nama'] }}</li>
                </ol>
            </nav>

            <div class="mt-4 grid grid-cols-1 gap-8 lg:grid-cols-5 lg:gap-10">
                <section class="lg:col-span-3 lg:sticky lg:top-24 lg:self-start" aria-label="Galeri produk">
                    <div class="relative overflow-hidden rounded-card border border-border bg-white">
                        @if ($gambarUtama)
                            <img
                                src="{{ $gambarUtama }}"
                                alt="{{ $produk['nama'] }}"
                                data-galeri-utama
                                class="aspect-square w-full object-cover"
                            >
                        @else
                            {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                            <div
                                role="img"
                                aria-label="Gambar produk tidak tersedia"
                                data-gambar-kosong
                                class="aspect-square w-full bg-border"
                            ></div>
                        @endif

                        @if ($produk['is_custom'])
                            <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-sm bg-maroon px-2.5 py-1.5 text-xs font-semibold text-white">
                                <i data-lucide="gift" class="h-4 w-4" aria-hidden="true"></i>
                                Custom
                            </span>
                        @endif
                    </div>

                    @if (count($produk['galeri']) > 1)
                        <div class="mt-3 flex flex-wrap gap-3" data-galeri-thumbnails>
                            @foreach ($produk['galeri'] as $urutan => $gambar)
                                <button
                                    type="button"
                                    data-galeri-thumbnail
                                    data-gambar-url="{{ $gambar }}"
                                    aria-label="Lihat foto {{ $urutan + 1 }}"
                                    class="h-16 w-16 min-h-[44px] min-w-[44px] overflow-hidden rounded-sm border-2 transition-colors duration-200 ease-out hover:border-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon @if ($urutan === 0) border-maroon @else border-border @endif"
                                    aria-pressed="{{ $urutan === 0 ? 'true' : 'false' }}"
                                >
                                    <img src="{{ $gambar }}" alt="" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="lg:col-span-2 lg:sticky lg:top-24 lg:self-start" aria-label="Informasi produk">
                    <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                        {{ $produk['nama'] }}
                    </h1>

                    @if ($produk['rating'] !== null)
                        <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-text-muted">
                            <i data-lucide="star" class="h-4 w-4 text-gold" aria-hidden="true"></i>
                            <span class="font-semibold text-text">{{ number_format($produk['rating'], 1, ',', '.') }}</span>
                            <span>({{ $produk['jumlah_ulasan'] }} ulasan)</span>
                        </p>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <p
                            data-harga-produk
                            aria-live="polite"
                            class="inline-flex items-center rounded-pill bg-white px-4 py-2 text-lg font-semibold text-maroon shadow-card"
                        >
                            {{ $labelHarga }}
                        </p>
                        @if ($moqTampil !== null)
                            <span data-moq-produk class="text-sm text-text-muted">MOQ {{ $moqTampil }} pcs</span>
                        @endif
                    </div>

                    @if ($produk['varian'] !== [])
                        <fieldset class="mt-6">
                            <legend class="text-sm font-semibold text-text">Pilih Varian</legend>
                            <div class="mt-3 flex flex-wrap gap-2" role="radiogroup" aria-label="Varian produk">
                                @foreach ($produk['varian'] as $varian)
                                    @php
                                        $habis = $varian['stok_tersedia'] <= 0;
                                        $labelVarian = collect([$varian['warna'], $varian['ukuran'], $varian['ketebalan']])
                                            ->filter()
                                            ->implode(' · ');
                                        if ($labelVarian === '') {
                                            $labelVarian = $varian['sku'];
                                        }
                                    @endphp
                                    <label class="inline-flex">
                                        <input
                                            type="radio"
                                            name="varian_id"
                                            value="{{ $varian['id'] }}"
                                            data-varian-produk
                                            data-varian-id="{{ $varian['id'] }}"
                                            data-sku="{{ $varian['sku'] }}"
                                            data-harga="{{ $varian['harga'] }}"
                                            data-moq="{{ $varian['moq'] }}"
                                            data-stok-tersedia="{{ $varian['stok_tersedia'] }}"
                                            aria-label="{{ $labelVarian }}{{ $habis ? ' — Stok habis' : '' }}"
                                            @checked($varianTerpilih !== null && $varianTerpilih['id'] === $varian['id'])
                                            @disabled($habis)
                                            class="peer sr-only"
                                        >
                                        <span class="varian-pilihan inline-flex min-h-[44px] items-center gap-1.5 rounded-pill border border-border bg-white px-4 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon peer-checked:border-maroon peer-checked:ring-2 peer-checked:ring-maroon peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-maroon peer-disabled:cursor-not-allowed peer-disabled:text-text-muted peer-disabled:line-through">
                                            <i data-lucide="check" class="ikon-cek h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                            {{ $labelVarian }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <div class="mt-5">
                        <label for="jumlah-produk" class="text-sm font-semibold text-text">Jumlah</label>
                        <div
                            class="mt-2 inline-flex items-center overflow-hidden rounded-input border border-border bg-white"
                            data-stepper-jumlah
                        >
                            <button
                                type="button"
                                data-jumlah-kurang
                                aria-label="Kurangi jumlah"
                                @disabled($minusNonaktif)
                                class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:text-text-muted disabled:hover:bg-transparent"
                            >
                                <i data-lucide="minus" class="h-4 w-4" aria-hidden="true"></i>
                            </button>
                            <input
                                type="number"
                                id="jumlah-produk"
                                data-jumlah-produk
                                value="{{ $jumlahAwal }}"
                                min="{{ $moqAwal }}"
                                max="{{ $stokTampil }}"
                                inputmode="numeric"
                                aria-describedby="peringatan-moq"
                                class="h-11 w-14 border-0 bg-transparent p-0 text-center text-base font-semibold text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-maroon [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                            >
                            <button
                                type="button"
                                data-jumlah-tambah
                                aria-label="Tambah jumlah"
                                @disabled($plusNonaktif)
                                class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:text-text-muted disabled:hover:bg-transparent"
                            >
                                <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p
                            id="peringatan-moq"
                            data-peringatan-moq
                            role="alert"
                            hidden
                            class="mt-2 flex items-start gap-2 text-sm font-medium text-warning"
                        >
                            <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-peringatan-moq>Minimal pemesanan untuk varian ini adalah {{ $moqAwal }} pcs</span>
                        </p>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 text-sm text-text" aria-live="polite">
                        <span class="font-medium">Stok Tersedia:</span>
                        <span data-stok-produk>
                            <span data-stok-tersedia="{{ $stokTampil }}" class="font-semibold">{{ $stokTampil }}</span>
                        </span>
                        <span
                            data-chip-stok
                            @if ($stokTampil > 0) hidden @endif
                            class="inline-flex items-center gap-1 rounded-pill bg-danger/10 px-3 py-1 text-xs font-semibold text-danger"
                        >
                            <i data-lucide="circle-x" class="h-4 w-4" aria-hidden="true"></i>
                            Habis
                        </span>
                    </div>

                    @if ($produk['is_custom'] && $produk['sla_hari'] !== null)
                        <p
                            data-sla-produk
                            class="mt-4 flex items-start gap-2 rounded-input border border-border bg-blush-light px-4 py-3 text-sm text-text"
                        >
                            <i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                            <span>Estimasi Waktu Produksi: {{ $produk['sla_hari'] }} hari kerja setelah status desain Disetujui DAN status pembayaran Lunas</span>
                        </p>
                    @endif

                    <div class="mt-6">
                        <button
                            type="button"
                            data-cta-produk
                            data-label-aktif="{{ $labelCtaAktif }}"
                            @disabled(! $ctaAktif)
                            class="inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill px-6 text-base font-medium transition-colors duration-200 ease-out @if ($ctaAktif) cursor-pointer bg-maroon text-white hover:bg-maroon-hover @else cursor-not-allowed bg-border text-text-muted @endif"
                        >
                            @if ($semuaHabis)
                                <i data-lucide="circle-x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            @elseif ($produk['is_custom'])
                                <i data-lucide="pencil" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            @else
                                <i data-lucide="shopping-cart" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            @endif
                            <span data-cta-label>{{ $labelCta }}</span>
                        </button>
                    </div>
                </section>
            </div>

            {{-- CMP-13 Tabs: Deskripsi / Detail / Pengiriman, pindah tanpa reload. --}}
            <section class="mt-10 rounded-card border border-border bg-white p-5 md:p-6" data-tabs>
                <div
                    role="tablist"
                    aria-label="Informasi produk"
                    class="flex flex-wrap items-center gap-1 border-b border-border"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-deskripsi"
                        aria-controls="panel-deskripsi"
                        aria-selected="true"
                        tabindex="0"
                        data-tab="deskripsi"
                        class="inline-flex min-h-[44px] items-center border-b-2 border-maroon px-4 text-base font-semibold text-maroon transition-colors duration-200 ease-out"
                    >
                        Deskripsi
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-detail"
                        aria-controls="panel-detail"
                        aria-selected="false"
                        tabindex="-1"
                        data-tab="detail"
                        class="inline-flex min-h-[44px] items-center border-b-2 border-transparent px-4 text-base font-medium text-text-muted transition-colors duration-200 ease-out hover:text-maroon"
                    >
                        Detail
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-pengiriman"
                        aria-controls="panel-pengiriman"
                        aria-selected="false"
                        tabindex="-1"
                        data-tab="pengiriman"
                        class="inline-flex min-h-[44px] items-center border-b-2 border-transparent px-4 text-base font-medium text-text-muted transition-colors duration-200 ease-out hover:text-maroon"
                    >
                        Pengiriman
                    </button>
                </div>

                <div
                    role="tabpanel"
                    id="panel-deskripsi"
                    aria-labelledby="tab-deskripsi"
                    data-tab-panel="deskripsi"
                    class="pt-4"
                >
                    @if (trim((string) $produk['deskripsi']) !== '')
                        <p class="text-base leading-[26px] text-text">{{ $produk['deskripsi'] }}</p>
                    @else
                        <x-empty-state judul="Belum ada deskripsi untuk produk ini" />
                    @endif
                </div>

                <div
                    role="tabpanel"
                    id="panel-detail"
                    aria-labelledby="tab-detail"
                    data-tab-panel="detail"
                    hidden
                    class="pt-4"
                >
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="font-medium text-text-muted">Kategori</dt>
                            <dd class="mt-1 text-base text-text">{{ $produk['kategori']['nama'] ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-text-muted">Jenis Produk</dt>
                            <dd class="mt-1 text-base text-text">
                                {{ $produk['is_custom'] ? 'Produk Custom' : 'Produk Jadi' }}
                            </dd>
                        </div>
                    </dl>

                    @if ($produk['varian'] !== [])
                        <div class="mt-6 space-y-4">
                            @foreach ($produk['varian'] as $varian)
                                @php
                                    $labelVarian = collect([$varian['warna'], $varian['ukuran'], $varian['ketebalan']])
                                        ->filter()
                                        ->implode(' — ');
                                    if ($labelVarian === '') {
                                        $labelVarian = $varian['sku'];
                                    }
                                @endphp
                                <article class="rounded-input border border-border bg-ivory p-4">
                                    <h3 class="text-base font-semibold text-text">{{ $labelVarian }}</h3>
                                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-3">
                                        <div>
                                            <dt class="text-text-muted">SKU</dt>
                                            <dd class="font-medium text-text">{{ $varian['sku'] }}</dd>
                                        </div>
                                        @if ($varian['ukuran'])
                                            <div>
                                                <dt class="text-text-muted">Ukuran</dt>
                                                <dd class="font-medium text-text">{{ $varian['ukuran'] }}</dd>
                                            </div>
                                        @endif
                                        @if ($varian['warna'])
                                            <div>
                                                <dt class="text-text-muted">Warna</dt>
                                                <dd class="font-medium text-text">{{ $varian['warna'] }}</dd>
                                            </div>
                                        @endif
                                        @if ($varian['ketebalan'])
                                            <div>
                                                <dt class="text-text-muted">Ketebalan</dt>
                                                <dd class="font-medium text-text">{{ $varian['ketebalan'] }}</dd>
                                            </div>
                                        @endif
                                        <div>
                                            <dt class="text-text-muted">Berat</dt>
                                            <dd class="font-medium text-text">{{ $varian['berat'] }} gram</dd>
                                        </div>
                                        <div>
                                            <dt class="text-text-muted">MOQ</dt>
                                            <dd class="font-medium text-text">{{ $varian['moq'] }} pcs</dd>
                                        </div>
                                    </dl>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <x-empty-state judul="Belum ada varian untuk produk ini" />
                    @endif
                </div>

                <div
                    role="tabpanel"
                    id="panel-pengiriman"
                    aria-labelledby="tab-pengiriman"
                    data-tab-panel="pengiriman"
                    hidden
                    class="space-y-4 pt-4 text-base leading-[26px] text-text"
                >
                    @if ($pengiriman)
                        <div>
                            <h3 class="text-sm font-semibold text-text">Alamat Asal Pengiriman</h3>
                            <p class="mt-1">{{ $pengiriman->alamat_jalan }}</p>
                            <p class="text-text-muted">{{ $pengiriman->label_lokasi }}</p>
                        </div>
                    @endif
                    <p>
                        Ongkir dihitung saat checkout berdasarkan berat total, alamat tujuan, dan layanan kurir yang dipilih.
                    </p>
                </div>
            </section>

            {{-- FR-ORDR-05: ulasan produk beserta nama User, rating, komentar, dan tanda diedit. --}}
            <section class="mt-8 rounded-card border border-border bg-white p-5 md:p-6" data-ulasan aria-labelledby="judul-ulasan">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="judul-ulasan" class="font-heading text-2xl font-medium text-maroon">Ulasan</h2>
                    @if ($produk['rating'] !== null)
                        <p class="inline-flex items-center gap-1.5 text-sm text-text-muted">
                            <i data-lucide="star" class="h-4 w-4 text-gold" aria-hidden="true"></i>
                            <span class="font-semibold text-text">{{ number_format($produk['rating'], 1, ',', '.') }}</span>
                            <span>dari 5 · {{ $produk['jumlah_ulasan'] }} ulasan</span>
                        </p>
                    @endif
                </div>

                @if ($produk['ulasan'] === [])
                    <p class="mt-3 text-base text-text-muted">Belum ada ulasan untuk produk ini.</p>
                @else
                    <ul class="mt-4 space-y-4">
                        @foreach ($produk['ulasan'] as $ulasan)
                            <li class="rounded-input border border-border bg-ivory p-4" data-ulasan-item>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-text">{{ $ulasan['user']['name'] ?? 'Pengguna' }}</p>
                                    <p
                                        class="inline-flex items-center gap-0.5"
                                        aria-label="Rating {{ $ulasan['rating'] }} dari 5"
                                    >
                                        @for ($bintang = 1; $bintang <= 5; $bintang++)
                                            <i
                                                data-lucide="star"
                                                class="h-4 w-4 {{ $bintang <= $ulasan['rating'] ? 'fill-gold text-gold' : 'text-border' }}"
                                                aria-hidden="true"
                                            ></i>
                                        @endfor
                                    </p>
                                </div>
                                <p class="mt-2 text-base leading-[26px] text-text">{{ $ulasan['komentar'] }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-text-muted">
                                    @if ($ulasan['is_edited'])
                                        <span class="inline-flex items-center rounded-pill bg-blush-light px-2.5 py-1 font-semibold text-maroon">Diedit</span>
                                    @endif
                                    @if ($ulasan['dibuat_pada'])
                                        <time datetime="{{ $ulasan['dibuat_pada'] }}">
                                            {{ \Illuminate\Support\Carbon::parse($ulasan['dibuat_pada'])->format('d/m/Y') }}
                                        </time>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- CTA bar sticky mobile 64 px: harga + tombol utama (RESPONSIVE-GUIDELINES). --}}
            <aside
                data-cta-bar
                aria-label="Aksi cepat produk"
                class="fixed inset-x-0 bottom-0 z-30 flex h-16 items-center gap-3 border-t border-border bg-white px-4 shadow-card lg:hidden"
            >
                <p data-harga-sticky class="min-w-0 flex-1 truncate text-base font-semibold text-maroon">
                    {{ $labelHarga }}
                </p>
                <button
                    type="button"
                    data-cta-produk-sticky
                    data-label-aktif="{{ $labelCtaAktif }}"
                    @disabled(! $ctaAktif)
                    class="inline-flex h-11 min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill px-5 text-sm font-medium transition-colors duration-200 ease-out @if ($ctaAktif) cursor-pointer bg-maroon text-white hover:bg-maroon-hover @else cursor-not-allowed bg-border text-text-muted @endif"
                >
                    @if ($semuaHabis)
                        <i data-lucide="circle-x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    @elseif ($produk['is_custom'])
                        <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    @else
                        <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    @endif
                    <span data-cta-label-sticky>{{ $labelCta }}</span>
                </button>
            </aside>
        </div>

        <x-ui.toast />
    </main>

    <x-storefront-footer />
@endsection
