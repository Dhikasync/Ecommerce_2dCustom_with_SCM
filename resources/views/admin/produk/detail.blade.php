@extends('layouts.admin')

@section('title', 'Detail Produk — Nichibag.id')

@section('bagian', 'Detail Produk')

@section('content')
    @php
        $templateAktif = $produk->templates->firstWhere('is_aktif', true);
    @endphp

    <div data-halaman-detail-produk class="mx-auto max-w-6xl">
        <a
            href="{{ route('produk.index') }}"
            class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            Kembali ke Daftar Produk
        </a>

        <header class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-medium text-text-muted">Detail Produk</p>
                <h1 class="mt-1 font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    {{ $produk->nama }}
                </h1>

                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if ($produk->is_aktif)
                        <span class="inline-flex h-7 items-center gap-1.5 rounded-pill border border-success/30 bg-success/10 px-3 text-xs font-semibold text-success">
                            <i data-lucide="circle-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex h-7 items-center gap-1.5 rounded-pill border border-border bg-border/30 px-3 text-xs font-semibold text-text-muted">
                            <i data-lucide="circle-x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Nonaktif
                        </span>
                    @endif

                    <span class="inline-flex h-7 items-center gap-1.5 rounded-pill border border-maroon/20 bg-blush-light px-3 text-xs font-semibold text-maroon">
                        <i data-lucide="{{ $produk->tipe === 'custom' ? 'gift' : 'package' }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        {{ $produk->tipe === 'custom' ? 'Custom' : 'Produk Jadi' }}
                    </span>
                </div>
            </div>

            <a
                href="{{ route('produk.edit', $produk->id) }}"
                class="inline-flex h-12 min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
            >
                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Ubah Produk
            </a>
        </header>

        <section
            data-bagian-informasi-produk
            class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
        >
            <h2 class="font-heading text-xl font-medium text-maroon">Informasi Produk</h2>

            <div class="mt-4 grid gap-6 md:grid-cols-[220px_minmax(0,1fr)]">
                <div>
                    @if ($produk->gambar)
                        <img
                            src="{{ \App\Support\GambarPublik::url($produk->gambar) }}"
                            alt="Foto utama {{ $produk->nama }}"
                            class="aspect-square w-full rounded-input border border-border object-cover"
                        >
                    @else
                        <div
                            data-gambar-kosong
                            class="flex aspect-square w-full flex-col items-center justify-center gap-2 rounded-input border border-dashed border-border bg-blush-light p-4 text-center"
                        >
                            <i data-lucide="image" class="h-8 w-8 text-text-muted" aria-hidden="true"></i>
                            <p class="text-sm text-text-muted">Belum ada gambar</p>
                        </div>
                    @endif

                    @if ($produk->images->isNotEmpty())
                        <div class="mt-3">
                            <p class="text-sm font-medium text-text">Galeri</p>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                @foreach ($produk->images as $galeri)
                                    <img
                                        src="{{ \App\Support\GambarPublik::url($galeri->gambar) }}"
                                        alt="Galeri {{ $produk->nama }} {{ $loop->iteration }}"
                                        loading="lazy"
                                        class="aspect-square w-full rounded-input border border-border object-cover"
                                    >
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-text-muted">Nama Produk</dt>
                        <dd class="mt-0.5 font-medium text-text">{{ $produk->nama }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm text-text-muted">Kategori</dt>
                        <dd class="mt-0.5 text-text">{{ $produk->category?->nama ?? '—' }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm text-text-muted">Jenis</dt>
                        <dd class="mt-0.5 text-text">{{ $produk->isCustom() ? 'Custom' : 'Produk Jadi' }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm text-text-muted">Harga Dasar</dt>
                        <dd class="mt-0.5 font-medium text-text">
                            Rp {{ number_format($produk->harga_dasar, 0, ',', '.') }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-sm text-text-muted">Deskripsi</dt>
                        <dd class="mt-0.5 whitespace-pre-line text-text">{{ $produk->deskripsi }}</dd>
                    </div>
                </dl>
            </div>

            @if ($produk->isCustom())
                <div
                    data-bagian-custom
                    class="mt-6 grid gap-4 border-t border-border pt-6 md:grid-cols-2"
                >
                    <div class="rounded-input border border-border bg-blush-light p-4">
                        <p class="flex items-center gap-2 text-sm font-semibold text-maroon">
                            <i data-lucide="clock" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            SLA Produksi
                        </p>
                        <p class="mt-1 text-base font-medium text-text">
                            @if ($produk->sla_hari)
                                {{ $produk->sla_hari }} hari kerja
                            @else
                                Belum diatur
                            @endif
                        </p>
                    </div>

                    <div class="rounded-input border border-border bg-blush-light p-4">
                        <p class="flex items-center gap-2 text-sm font-semibold text-maroon">
                            <i data-lucide="layout-template" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Template Desain
                        </p>

                        @if ($templateAktif)
                            <p class="mt-1 text-sm text-text">
                                Template aktif: {{ $templateAktif->nama }}
                            </p>
                        @else
                            <p class="mt-1 flex items-start gap-2 text-sm text-warning">
                                <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span>
                                    Belum ada template aktif. Produk custom belum bisa diaktifkan sampai template desain aktif tersedia.
                                </span>
                            </p>
                        @endif

                        <a
                            href="{{ route('template.index') }}"
                            class="mt-2 inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover"
                        >
                            <i data-lucide="layout-template" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Kelola Template Desain
                        </a>
                    </div>
                </div>
            @endif
        </section>

        <section
            data-bagian-varian
            class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
        >
            <h2 class="font-heading text-xl font-medium text-maroon">Varian Produk</h2>
            <p class="mt-1 text-sm text-text-muted">
                Stok Tersedia hanya-baca dari Admin SCM dan tidak dapat diubah di sini.
            </p>

            @if ($produk->variants->isEmpty())
                <div
                    data-varian-kosong
                    class="mt-4 flex flex-col items-center gap-2 rounded-input border border-dashed border-border bg-blush-light p-6 text-center"
                >
                    <i data-lucide="package" class="h-6 w-6 text-text-muted" aria-hidden="true"></i>
                    <p class="font-heading text-xl font-medium text-maroon">Belum ada varian</p>
                    <p class="text-sm text-text-muted">
                        Varian dapat ditambahkan lewat halaman ubah produk.
                    </p>
                </div>
            @else
                <div
                    class="mt-4 overflow-x-auto"
                    role="region"
                    aria-label="Tabel varian produk"
                    tabindex="0"
                >
                    <table class="w-full min-w-[960px] text-left text-sm" data-tabel-varian-detail>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">SKU</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Ukuran</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Warna</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Ketebalan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Harga</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Berat</th>
                                <th scope="col" class="px-4 py-3 font-semibold">MOQ</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Stok Tersedia</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($produk->variants as $varian)
                                <tr data-baris-varian="{{ $varian->id }}">
                                    <td class="px-4 py-3 font-medium text-text">{{ $varian->sku }}</td>
                                    <td class="px-4 py-3 text-text-muted">{{ $varian->ukuran ?: '—' }}</td>
                                    <td class="px-4 py-3 text-text-muted">{{ $varian->warna ?: '—' }}</td>
                                    <td class="px-4 py-3 text-text-muted">{{ $varian->ketebalan ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-text">
                                        Rp {{ number_format($varian->harga, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-text">{{ $varian->berat }} g</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-text">{{ $varian->moq }} pcs</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-text">
                                        {{ $varian->stok_tersedia }} pcs
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($produk->isCustom())
            <section
                data-bagian-template-produk
                class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="font-heading text-xl font-medium text-maroon">Template Desain</h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Template yang dapat dipakai User saat mengkustomisasi produk ini.
                        </p>
                    </div>

                    <a
                        href="{{ route('template.index') }}"
                        class="inline-flex min-h-[44px] shrink-0 items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
                    >
                        <i data-lucide="layout-template" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Kelola Template Desain
                    </a>
                </div>

                @if ($produk->templates->isEmpty())
                    <div
                        data-template-produk-kosong
                        class="mt-4 flex flex-col items-center gap-2 rounded-input border border-dashed border-border bg-blush-light p-6 text-center"
                    >
                        <i data-lucide="layout-template" class="h-6 w-6 text-text-muted" aria-hidden="true"></i>
                        <p class="font-heading text-xl font-medium text-maroon">Belum ada template desain</p>
                        <p class="text-sm text-text-muted">
                            Tambahkan template agar produk custom dapat diaktifkan.
                        </p>
                    </div>
                @else
                    <div
                        class="mt-4 overflow-x-auto"
                        role="region"
                        aria-label="Tabel template produk"
                        tabindex="0"
                    >
                        <table class="w-full min-w-[720px] text-left text-sm" data-tabel-template-produk>
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Nama Template</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Kanvas</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Area Kustomisasi</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($produk->templates as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-text">{{ $item->nama }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-text">
                                            {{ $item->lebar_kanvas }} x {{ $item->tinggi_kanvas }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-text">
                                            @if ($item->area_x !== null && $item->area_y !== null && $item->area_lebar !== null && $item->area_tinggi !== null)
                                                {{ $item->area_x }}, {{ $item->area_y }} ({{ $item->area_lebar }} x {{ $item->area_tinggi }})
                                            @else
                                                <span class="text-text-muted">Tidak dibatasi</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($item->is_aktif)
                                                <span class="inline-flex h-7 items-center rounded-pill border border-success/30 bg-success/10 px-3 text-xs font-semibold text-success">
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex h-7 items-center rounded-pill border border-border bg-border/30 px-3 text-xs font-semibold text-text-muted">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
