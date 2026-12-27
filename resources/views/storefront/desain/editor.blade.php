@extends('layouts.storefront')

@section('title', 'Editor Desain — '.$produk['nama'].' — Nichibag.id')

@section('content')
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory pb-20 lg:pb-0">
        @php
            $labelVarian = $varian === null
                ? 'Varian belum dipilih'
                : collect([$varian['ukuran'], $varian['warna'], $varian['ketebalan']])
                    ->filter(fn ($nilai) => filled($nilai))
                    ->implode(' / ');
            $labelVarian = $labelVarian !== '' ? $labelVarian : ($varian['sku'] ?? 'Varian belum dipilih');

            $kanvasLebar = max(1, (int) $template['lebar_kanvas']);
            $kanvasTinggi = max(1, (int) $template['tinggi_kanvas']);
            $areaX = (int) ($template['area_x'] ?? 0);
            $areaY = (int) ($template['area_y'] ?? 0);
            $areaLebar = (int) ($template['area_lebar'] ?? $kanvasLebar);
            $areaTinggi = (int) ($template['area_tinggi'] ?? $kanvasTinggi);
            $persen = function (int $nilai, int $total): string {
                $angka = rtrim(rtrim(number_format(($nilai / max(1, $total)) * 100, 4, '.', ''), '0'), '.');

                return $angka === '' ? '0' : $angka;
            };
            $moqTampil = $varian === null ? null : max(1, (int) $varian['moq']);
            $elemenLapisan = collect($draft['data_desain']['elemen'] ?? [])
                ->map(fn ($item, $indeks) => ['elemen' => $item, 'indeks' => $indeks])
                ->sortByDesc(fn ($baris) => (int) ($baris['elemen']['z'] ?? 0))
                ->values();

            // S-ADM-E-03 + FR-ORDR-03 #4: mode Admin memakai editor yang sama,
            // tetapi menyimpan lewat endpoint desain pesanan.
            $modeAdmin = $modeAdmin ?? false;
            $kembaliUrl = $kembaliUrl ?? route('katalog.show', $produk['id']);
            $kembaliLabel = $kembaliLabel ?? 'Kembali ke Detail Produk';
            $simpanUrl = $simpanUrl ?? route('desain.store');
            $ubahUrl = $ubahUrl ?? (($draft['id'] ?? null) ? route('desain.update', $draft['id']) : '');
            $previewUrl = $previewUrl ?? (($draft['id'] ?? null) ? route('desain.preview', $draft['id']) : '');
        @endphp

        <div class="mx-auto w-full max-w-[1440px] px-4 py-6 md:px-6 lg:px-8">
            <div
                data-editor-desain
                @if ($modeAdmin) data-mode="admin" @endif
                data-produk-id="{{ $produk['id'] }}"
                data-varian-id="{{ $varian['id'] ?? '' }}"
                data-jumlah="{{ $jumlah ?? '' }}"
                data-moq="{{ $moqTampil ?? '' }}"
                data-sla-hari="{{ $produk['sla_hari'] ?? '' }}"
                data-template-id="{{ $template['id'] }}"
                data-lebar-kanvas="{{ $template['lebar_kanvas'] }}"
                data-tinggi-kanvas="{{ $template['tinggi_kanvas'] }}"
                data-sudah-login="{{ auth()->check() ? '1' : '0' }}"
                data-draft-id="{{ $draft['id'] ?? '' }}"
                data-url-produk="{{ route('katalog.show', $produk['id']) }}"
                data-url-simpan="{{ $simpanUrl }}"
                data-url-ubah="{{ $ubahUrl }}"
                data-url-login="{{ route('login') }}"
                data-url-unggah="{{ route('unggahan.store') }}"
                data-url-daftar-unggahan="{{ route('unggahan.index') }}"
                data-url-preview="{{ $previewUrl }}"
            >
                {{-- CMP-11 state loading editor: tersembunyi, ditampilkan saat kanvas dimuat ulang. --}}
                <div data-editor-skeleton hidden>
                    <x-skeleton type="editor" />
                </div>

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <a
                        href="{{ $kembaliUrl }}"
                        class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon hover:text-maroon-hover"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                        {{ $kembaliLabel }}
                    </a>
                </div>

                {{-- Header editor hanya-baca: varian dan jumlah tidak bisa diubah di sini. --}}
                <header
                    data-editor-header
                    aria-label="Informasi produk (hanya-baca)"
                    class="rounded-card border border-border bg-white p-4 shadow-card md:p-5"
                >
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">Editor Desain 2D</p>
                            <h1 class="mt-1 font-heading text-2xl leading-tight font-medium text-maroon md:text-[28px]">
                                {{ $produk['nama'] }}
                            </h1>
                        </div>

                        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-3 lg:flex lg:flex-wrap lg:items-start lg:gap-6">
                            <div class="min-w-0">
                                <dt class="text-text-muted">Varian</dt>
                                <dd data-editor-varian class="font-semibold text-text">{{ $labelVarian }}</dd>
                                @if ($varian !== null && filled($varian['sku'] ?? null))
                                    <dd class="text-xs text-text-muted">{{ $varian['sku'] }}</dd>
                                @endif
                            </div>

                            <div>
                                <dt class="text-text-muted">Jumlah</dt>
                                <dd data-editor-jumlah class="font-semibold text-text">
                                    {{ $jumlah !== null ? $jumlah.' pcs' : '-' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-text-muted">MOQ</dt>
                                <dd data-editor-moq class="font-semibold text-text">
                                    {{ $moqTampil !== null ? 'MOQ '.$moqTampil.' pcs' : '-' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <p
                        data-editor-sla
                        class="mt-3 flex items-start gap-2 rounded-input bg-blush-light px-3 py-2 text-sm leading-relaxed text-text"
                    >
                        <i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                        <span>
                            Estimasi Waktu Produksi: {{ $produk['sla_hari'] ?? '-' }} hari kerja setelah status desain Disetujui DAN status pembayaran Lunas
                        </span>
                    </p>
                </header>

                @if ($varian === null)
                    <div
                        data-editor-tanpa-varian
                        class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 rounded-input border border-warning bg-warning/10 p-4 text-sm text-text"
                        role="status"
                    >
                        <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0 text-warning" aria-hidden="true"></i>
                        <span>
                            Varian belum dipilih. Kembali ke
                            <a href="{{ route('katalog.show', $produk['id']) }}" class="font-semibold text-maroon underline hover:text-maroon-hover">Detail Produk</a>
                            untuk memilih varian dan jumlah.
                        </span>
                    </div>
                @endif

                {{-- CMP-22: desktop 280 / canvas / 280, tablet 240 / canvas / 300. --}}
                <div
                    data-editor-layout
                    class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[240px_minmax(0,1fr)_300px] xl:grid-cols-[280px_minmax(0,1fr)_280px]"
                >
                    <aside
                        id="panel-alat"
                        data-editor-toolbar
                        aria-label="Panel alat desain"
                        class="hidden flex-col gap-3 rounded-card border border-border bg-white p-4 shadow-card lg:order-1 lg:flex"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-heading text-xl font-medium text-maroon">Alat</h2>
                            <button
                                type="button"
                                data-tutup-sheet
                                aria-label="Tutup panel"
                                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-input text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon lg:hidden"
                            >
                                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                data-tool-tambah-teks
                                class="inline-flex min-h-[44px] min-w-[44px] flex-col items-center justify-center gap-1 rounded-input border border-border bg-ivory px-2 py-2 text-xs font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                            >
                                <i data-lucide="type" class="h-5 w-5" aria-hidden="true"></i>
                                <span>Tambah Teks</span>
                            </button>

                            <button
                                type="button"
                                data-tool-unggah-gambar
                                class="inline-flex min-h-[44px] min-w-[44px] flex-col items-center justify-center gap-1 rounded-input border border-border bg-ivory px-2 py-2 text-xs font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                            >
                                <i data-lucide="upload" class="h-5 w-5" aria-hidden="true"></i>
                                <span>Unggah Gambar</span>
                            </button>

                            <button
                                type="button"
                                data-tool-template
                                data-tool-toggle="template"
                                aria-expanded="true"
                                aria-controls="panel-template"
                                class="inline-flex min-h-[44px] min-w-[44px] flex-col items-center justify-center gap-1 rounded-input border border-border bg-ivory px-2 py-2 text-xs font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                            >
                                <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
                                <span>Template</span>
                            </button>

                            <button
                                type="button"
                                data-tool-lapisan
                                data-tool-toggle="lapisan"
                                aria-expanded="true"
                                aria-controls="panel-lapisan"
                                class="inline-flex min-h-[44px] min-w-[44px] flex-col items-center justify-center gap-1 rounded-input border border-border bg-ivory px-2 py-2 text-xs font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                            >
                                <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
                                <span>Lapisan</span>
                            </button>
                        </div>

                        <p class="text-xs text-text-muted">Unggah Gambar: JPG/PNG maks 5 MB</p>

                        <input
                            type="file"
                            data-input-unggah
                            accept="image/jpeg,image/png"
                            class="sr-only"
                            tabindex="-1"
                            aria-hidden="true"
                        >

                        <div
                            data-progres-unggah
                            hidden
                            role="progressbar"
                            aria-label="Progres unggah gambar"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="0"
                            class="h-2 w-full overflow-hidden rounded-pill bg-blush"
                        >
                            <div
                                data-progres-unggah-bar
                                class="h-full w-0 rounded-pill bg-maroon transition-[width] duration-200 ease-out"
                            ></div>
                        </div>

                        <section
                            id="panel-template"
                            data-tool-panel="template"
                            data-editor-panel-template
                            aria-label="Panel template"
                            class="rounded-input border border-border bg-ivory p-3"
                        >
                            <h3 class="text-sm font-semibold text-maroon">Template</h3>
                            @if ($modeAdmin)
                                <p class="mt-2 flex min-h-[44px] items-center justify-between gap-2 rounded-input border border-maroon bg-white px-2 py-1 text-sm font-semibold text-maroon">
                                    <span class="min-w-0 truncate">{{ $template['nama'] }}</span>
                                    <span class="shrink-0 text-xs font-normal text-text-muted">
                                        {{ $template['lebar_kanvas'] }} &times; {{ $template['tinggi_kanvas'] }}
                                    </span>
                                </p>
                            @else
                                <ul class="mt-2 space-y-1">
                                    @foreach ($daftarTemplate as $pilihan)
                                        <li>
                                            <a
                                                href="{{ route('desain.editor', array_filter([
                                                    'product' => $produk['id'],
                                                    'variant_id' => $varian['id'] ?? null,
                                                    'quantity' => $jumlah,
                                                    'template_id' => $pilihan['id'],
                                                ], fn ($nilai) => $nilai !== null && $nilai !== '')) }}"
                                                data-template-pilihan="{{ $pilihan['id'] }}"
                                                @if ($pilihan['id'] === $template['id']) aria-current="true" @endif
                                                class="flex min-h-[44px] items-center justify-between gap-2 rounded-input border px-2 py-1 text-sm transition-colors duration-200 ease-out {{ $pilihan['id'] === $template['id'] ? 'border-maroon bg-white font-semibold text-maroon' : 'border-transparent text-text hover:bg-white hover:text-maroon' }}"
                                            >
                                                <span class="min-w-0 truncate">{{ $pilihan['nama'] }}</span>
                                                <span class="shrink-0 text-xs text-text-muted">
                                                    {{ $pilihan['lebar_kanvas'] }} &times; {{ $pilihan['tinggi_kanvas'] }}
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>

                        <section
                            id="panel-lapisan"
                            data-tool-panel="lapisan"
                            data-editor-layers
                            aria-label="Panel lapisan"
                            class="rounded-input border border-border bg-ivory p-3"
                        >
                            <h3 class="text-sm font-semibold text-maroon">Lapisan</h3>

                            @if ($elemenLapisan->isEmpty())
                                <p data-lapisan-kosong class="mt-2 text-sm text-text-muted">Belum ada elemen</p>
                            @else
                                <ul class="mt-2 space-y-1">
                                    @foreach ($elemenLapisan as $baris)
                                        @php
                                            $elemen = $baris['elemen'];
                                            $indeks = $baris['indeks'];
                                            $tipeLapisan = ($elemen['tipe'] ?? 'teks') === 'gambar' ? 'gambar' : 'teks';
                                            $namaLapisan = trim((string) ($elemen['nama'] ?? ''));
                                            if ($namaLapisan === '') {
                                                $namaLapisan = $tipeLapisan === 'gambar'
                                                    ? (basename((string) ($elemen['berkas'] ?? '')) ?: 'Gambar')
                                                    : (trim((string) ($elemen['isi'] ?? '')) ?: 'Teks');
                                            }
                                            $ikonLapisan = $tipeLapisan === 'gambar' ? 'image' : 'type';
                                        @endphp
                                        <li
                                            data-lapisan-item
                                            data-lapisan-indeks="{{ $indeks }}"
                                            data-lapisan-tipe="{{ $tipeLapisan }}"
                                            data-lapisan-terlihat="1"
                                            class="flex items-center gap-2 rounded-input border border-border bg-white px-2 py-1"
                                        >
                                            <button
                                                type="button"
                                                data-lapisan-pilih
                                                class="inline-flex min-h-[44px] min-w-0 flex-1 items-center gap-2 rounded-input px-1 text-left text-sm text-text transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon"
                                            >
                                                <i data-lucide="{{ $ikonLapisan }}" class="h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                                <span data-lapisan-nama class="min-w-0 flex-1 truncate">{{ $namaLapisan }}</span>
                                            </button>
                                            <button
                                                type="button"
                                                data-lapisan-ubah-nama
                                                aria-label="Ubah nama {{ $namaLapisan }}"
                                                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-input text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4" aria-hidden="true"></i>
                                            </button>
                                            <button
                                                type="button"
                                                data-lapisan-mata
                                                aria-label="Sembunyikan {{ $namaLapisan }}"
                                                aria-pressed="false"
                                                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-input text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon"
                                            >
                                                <i data-lucide="eye" class="h-4 w-4" aria-hidden="true"></i>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    </aside>

                    <section
                        data-editor-canvas
                        aria-label="Kanvas desain"
                        class="order-1 min-w-0 rounded-card bg-blush-light p-4 max-lg:min-h-[60vh] md:p-6 lg:order-2"
                    >
                        {{-- FR-CDSN-05 #4/#7, S-CDSN-01: catatan revisi Admin di atas canvas. --}}
                        @if (($draft['status'] ?? null) === 'perlu_revisi' && filled($draft['catatan_revisi'] ?? null))
                            <div
                                data-editor-revisi
                                role="status"
                                class="mb-3 flex items-start gap-3 rounded-input border border-warning bg-warning/10 p-3 text-sm text-text"
                            >
                                <i data-lucide="message-circle" class="mt-0.5 h-4 w-4 shrink-0 text-warning" aria-hidden="true"></i>
                                <div class="min-w-0">
                                    <p class="font-semibold text-maroon">Revisi ke-{{ $draft['versi'] }}</p>
                                    <p class="mt-1 leading-relaxed">{{ $draft['catatan_revisi'] }}</p>
                                </div>
                            </div>
                        @endif

                        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="font-heading text-xl font-medium text-maroon">Kanvas</h2>
                            <span class="text-xs text-text-muted">
                                {{ $template['nama'] }} &middot; {{ $kanvasLebar }} &times; {{ $kanvasTinggi }} px
                            </span>
                        </div>

                        {{-- Frame putih radius 24 px; Konva.js dipasang di sini pada step kanvas. --}}
                        <div data-kanvas-frame class="rounded-lg border border-border bg-white p-3 shadow-card">
                            <div
                                class="relative mx-auto w-full overflow-hidden rounded-input bg-blush-light"
                                style="aspect-ratio: {{ $kanvasLebar }} / {{ $kanvasTinggi }};"
                            >
                                {{-- Fallback HTML: tetap terlihat sebelum Konva siap, disembunyikan setelah stage tampil. --}}
                                <div data-kanvas-fallback class="absolute inset-0">
                                    <img
                                        src="{{ $template['file_url'] }}"
                                        alt="Template {{ $template['nama'] }}"
                                        data-template-gambar
                                        class="absolute inset-0 h-full w-full object-contain"
                                    >

                                    <div
                                        data-area-cetak
                                        data-area-x="{{ $areaX }}"
                                        data-area-y="{{ $areaY }}"
                                        data-area-lebar="{{ $areaLebar }}"
                                        data-area-tinggi="{{ $areaTinggi }}"
                                        style="left: {{ $persen($areaX, $kanvasLebar) }}%; top: {{ $persen($areaY, $kanvasTinggi) }}%; width: {{ $persen($areaLebar, $kanvasLebar) }}%; height: {{ $persen($areaTinggi, $kanvasTinggi) }}%;"
                                        class="absolute border-2 border-dashed border-maroon bg-white/20"
                                    >
                                        <span class="absolute left-1 top-1 rounded-sm bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold text-maroon">
                                            Area Cetak Desain
                                        </span>
                                    </div>
                                </div>

                                <div
                                    data-konva-stage
                                    role="application"
                                    tabindex="0"
                                    aria-label="Kanvas desain interaktif"
                                    aria-describedby="keterangan-area-cetak"
                                    aria-keyshortcuts="ArrowUp ArrowDown ArrowLeft ArrowRight Delete Control+Z Control+S"
                                    class="absolute inset-0 touch-none"
                                ></div>
                            </div>
                        </div>

                        <p id="keterangan-area-cetak" class="mt-2 text-xs leading-relaxed text-text-muted">
                            Area Cetak Aman: {{ $areaLebar }} &times; {{ $areaTinggi }} px.
                            Elemen di luar area cetak dikembalikan ke posisi valid terakhir.
                            Papan ketik: Panah untuk menggeser (Shift + panah 10 px), Delete untuk menghapus, Ctrl+Z untuk membatalkan, Ctrl+S untuk menyimpan draft.
                        </p>
                    </section>

                    <div class="order-first flex min-w-0 flex-col gap-3 lg:order-3">
                        <div
                            data-editor-aksi
                            class="flex flex-wrap gap-2 rounded-card border border-border bg-white p-3 shadow-card lg:flex-col"
                        >
                            @if ($modeAdmin)
                                <button
                                    type="button"
                                    data-simpan-draft
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                                >
                                    <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Simpan Perubahan
                                </button>
                            @else
                                <button
                                    type="button"
                                    data-simpan-draft
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                >
                                    <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Simpan sebagai Draft
                                </button>

                                <button
                                    type="button"
                                    data-preview-desain
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                                >
                                    <i data-lucide="eye" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Preview Desain
                                </button>
                            @endif
                        </div>

                        <aside
                            id="panel-properti"
                            data-editor-properties
                            aria-label="Panel properti elemen"
                            class="hidden flex-1 rounded-card border border-border bg-white p-4 shadow-card lg:block"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-heading text-xl font-medium text-maroon">Properti Elemen</h2>
                                <button
                                    type="button"
                                    data-tutup-sheet
                                    aria-label="Tutup panel"
                                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-input text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon lg:hidden"
                                >
                                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p data-properti-kosong class="mt-2 text-sm leading-relaxed text-text-muted">
                                Pilih elemen di kanvas untuk melihat posisi, ukuran, warna, font, rotasi, dan lapisan.
                            </p>

                            <div data-properti-form class="mt-3 space-y-3">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="properti-x" class="text-xs font-medium text-text-muted">X</label>
                                        <input
                                            id="properti-x"
                                            type="number"
                                            inputmode="numeric"
                                            data-properti-x
                                            value="0"
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                    <div>
                                        <label for="properti-y" class="text-xs font-medium text-text-muted">Y</label>
                                        <input
                                            id="properti-y"
                                            type="number"
                                            inputmode="numeric"
                                            data-properti-y
                                            value="0"
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                    <div>
                                        <label for="properti-lebar" class="text-xs font-medium text-text-muted">Lebar</label>
                                        <input
                                            id="properti-lebar"
                                            type="number"
                                            inputmode="numeric"
                                            min="1"
                                            data-properti-lebar
                                            value="0"
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                    <div>
                                        <label for="properti-tinggi" class="text-xs font-medium text-text-muted">Tinggi</label>
                                        <input
                                            id="properti-tinggi"
                                            type="number"
                                            inputmode="numeric"
                                            min="1"
                                            data-properti-tinggi
                                            value="0"
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                </div>

                                <div>
                                    <label for="properti-isi" class="text-xs font-medium text-text-muted">Teks</label>
                                    <input
                                        id="properti-isi"
                                        type="text"
                                        data-properti-isi
                                        value=""
                                        disabled
                                        class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                </div>

                                <div data-properti-perataan-grup role="group" aria-label="Perataan teks">
                                    <p class="text-xs font-medium text-text-muted">Perataan Teks</p>
                                    <div class="mt-1 grid grid-cols-4 gap-2">
                                        <button
                                            type="button"
                                            data-properti-perataan="kiri"
                                            aria-label="Rata kiri"
                                            aria-pressed="false"
                                            disabled
                                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-input border border-border bg-ivory text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon disabled:cursor-not-allowed disabled:opacity-60 aria-pressed:border-maroon aria-pressed:bg-maroon aria-pressed:text-white"
                                        >
                                            <i data-lucide="align-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        </button>
                                        <button
                                            type="button"
                                            data-properti-perataan="tengah"
                                            aria-label="Rata tengah"
                                            aria-pressed="false"
                                            disabled
                                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-input border border-border bg-ivory text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon disabled:cursor-not-allowed disabled:opacity-60 aria-pressed:border-maroon aria-pressed:bg-maroon aria-pressed:text-white"
                                        >
                                            <i data-lucide="align-center" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        </button>
                                        <button
                                            type="button"
                                            data-properti-perataan="kanan"
                                            aria-label="Rata kanan"
                                            aria-pressed="false"
                                            disabled
                                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-input border border-border bg-ivory text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon disabled:cursor-not-allowed disabled:opacity-60 aria-pressed:border-maroon aria-pressed:bg-maroon aria-pressed:text-white"
                                        >
                                            <i data-lucide="align-right" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        </button>
                                        <button
                                            type="button"
                                            data-properti-perataan="justify"
                                            aria-label="Justify"
                                            aria-pressed="false"
                                            disabled
                                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-input border border-border bg-ivory text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon disabled:cursor-not-allowed disabled:opacity-60 aria-pressed:border-maroon aria-pressed:bg-maroon aria-pressed:text-white"
                                        >
                                            <i data-lucide="align-justify" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="properti-ukuran" class="text-xs font-medium text-text-muted">Ukuran Huruf</label>
                                        <input
                                            id="properti-ukuran"
                                            type="number"
                                            inputmode="numeric"
                                            min="1"
                                            data-properti-ukuran
                                            value="24"
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                    <div>
                                        <label for="properti-warna" class="text-xs font-medium text-text-muted">Warna</label>
                                        <input
                                            id="properti-warna"
                                            type="color"
                                            data-properti-warna
                                            disabled
                                            class="mt-1 min-h-[44px] w-full cursor-pointer rounded-input border border-border bg-ivory px-1 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="properti-font" class="text-xs font-medium text-text-muted">Font</label>
                                        <select
                                            id="properti-font"
                                            data-properti-font
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <option value="Fraunces" selected>Fraunces</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="properti-rotasi" class="text-xs font-medium text-text-muted">Rotasi</label>
                                        <input
                                            id="properti-rotasi"
                                            type="number"
                                            inputmode="numeric"
                                            data-properti-rotasi
                                            value="0"
                                            disabled
                                            class="mt-1 min-h-[44px] w-full rounded-input border border-border bg-ivory px-2 text-sm text-text disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                    </div>
                                </div>

                                <p class="text-xs text-text-muted">Daftar font menunggu keputusan TBD-06</p>

                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        data-properti-naik
                                        disabled
                                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-2 rounded-input border border-border px-2 text-xs font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <i data-lucide="arrow-up" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Bawa ke Depan
                                    </button>
                                    <button
                                        type="button"
                                        data-properti-turun
                                        disabled
                                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-2 rounded-input border border-border px-2 text-xs font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <i data-lucide="arrow-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Kirim ke Belakang
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    data-properti-hapus
                                    disabled
                                    class="inline-flex min-h-[44px] min-w-[44px] w-full items-center justify-center gap-2 rounded-input border border-danger px-3 text-sm font-medium text-danger transition-colors duration-200 ease-out hover:bg-danger/10 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Hapus Elemen
                                </button>
                            </div>
                        </aside>
                    </div>
                </div>

                {{-- RESPONSIVE-GUIDELINES editor mobile: tools dan properti jadi bottom sheet. --}}
                <div
                    data-sheet-backdrop
                    hidden
                    class="fixed inset-0 z-30 bg-maroon-deep/40 lg:hidden"
                ></div>

                <nav
                    data-editor-bottom-bar
                    aria-label="Panel editor mobile"
                    class="fixed inset-x-0 bottom-0 z-30 flex gap-2 border-t border-border bg-white p-2 shadow-card lg:hidden"
                >
                    <button
                        type="button"
                        data-buka-sheet="alat"
                        aria-controls="panel-alat"
                        aria-expanded="false"
                        class="inline-flex min-h-[44px] min-w-[44px] flex-1 items-center justify-center gap-2 rounded-input border border-border bg-ivory px-3 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                    >
                        <i data-lucide="layers" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Alat
                    </button>

                    <button
                        type="button"
                        data-buka-sheet="properti"
                        aria-controls="panel-properti"
                        aria-expanded="false"
                        class="inline-flex min-h-[44px] min-w-[44px] flex-1 items-center justify-center gap-2 rounded-input border border-border bg-ivory px-3 text-sm font-medium text-text transition-colors duration-200 ease-out hover:border-maroon hover:text-maroon"
                    >
                        <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Properti
                    </button>
                </nav>

                <p
                    data-editor-status
                    role="status"
                    aria-live="polite"
                    class="sr-only"
                ></p>

                <script type="application/json" data-editor-data>@json($dataEditor, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
            </div>
        </div>

        <x-ui.toast />
    </main>

    <x-storefront-footer />
@endsection
