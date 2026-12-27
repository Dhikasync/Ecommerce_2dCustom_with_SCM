@extends('layouts.admin')

@section('title', 'Detail Validasi Desain — Nichibag.id')

@section('bagian', 'Detail Validasi')

@section('content')
    @php
        $item = $detail;
        $kanvasLebar = max(1, (int) ($viewer['kanvas']['lebar'] ?? 800));
        $kanvasTinggi = max(1, (int) ($viewer['kanvas']['tinggi'] ?? 600));
    @endphp

    <div data-halaman-detail-validasi class="mx-auto max-w-7xl">
        <a
            href="{{ route('validasi.index') }}"
            class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            Kembali ke Antrean Validasi
        </a>

        <header class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-medium text-text-muted">Validasi Desain Custom</p>
                <h1 class="mt-1 font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Detail Validasi Desain
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    Periksa render final sebelum menyetujui atau meminta revisi.
                </p>
            </div>

            <div class="flex shrink-0 flex-col items-start gap-1.5 sm:items-end">
                <x-status-chip domain="desain" :status="$item['status']" />

                @if ($item['terlambat'])
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-warning">
                        <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Terlambat Divalidasi
                    </span>
                @endif
            </div>
        </header>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <section
                aria-label="Viewer desain custom"
                data-validasi-viewer
                class="min-w-0 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
            >
                <div data-validasi-viewer-skeleton>
                    <x-skeleton type="viewer" />
                </div>

                <div data-validasi-viewer-konten hidden>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-heading text-xl font-medium text-maroon">Render Final Desain</h2>
                            <p class="mt-0.5 text-sm text-text-muted">
                                {{ $viewer['template']['nama'] ?? 'Template tidak tersedia' }}
                            </p>
                        </div>

                        <div
                            role="group"
                            aria-label="Kontrol zoom desain"
                            class="flex shrink-0 items-center gap-2"
                        >
                            <button
                                type="button"
                                data-zoom-out
                                aria-label="Perkecil desain"
                                title="Perkecil"
                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill border border-border bg-white text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <i data-lucide="zoom-out" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                            <span
                                data-zoom-level
                                aria-live="polite"
                                class="min-w-14 text-center text-sm font-semibold text-text"
                            >
                                100%
                            </span>
                            <button
                                type="button"
                                data-zoom-in
                                aria-label="Perbesar desain"
                                title="Perbesar"
                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill border border-border bg-white text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <i data-lucide="zoom-in" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div
                        data-validasi-viewer-viewport
                        class="mt-4 max-h-[70vh] overflow-auto rounded-card border border-border bg-blush-light p-3 md:p-4"
                    >
                        <div data-validasi-stage class="mx-auto" style="width: 100%; max-width: {{ $kanvasLebar }}px;">
                            <div
                                data-validasi-kanvas
                                data-lebar="{{ $kanvasLebar }}"
                                data-tinggi="{{ $kanvasTinggi }}"
                                class="relative w-full overflow-hidden rounded-input bg-white"
                                style="aspect-ratio: {{ $kanvasLebar }} / {{ $kanvasTinggi }};"
                            ></div>
                        </div>
                    </div>

                    @if ($viewer['preview_gambar'])
                        <img
                            data-validasi-preview
                            src="{{ $viewer['preview_gambar'] }}"
                            alt="Pratinjau desain {{ $item['user_nama'] }}"
                            hidden
                            class="mt-4 w-full rounded-card border border-border bg-white object-contain"
                        >
                    @endif

                    <div
                        data-validasi-viewer-gagal
                        role="alert"
                        hidden
                        class="mt-4 flex items-start gap-3 rounded-input border border-danger bg-danger/5 p-4 text-sm leading-relaxed text-text"
                    >
                        <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-danger" aria-hidden="true"></i>
                        <p>Preview desain gagal dimuat, periksa kembali elemen desain.</p>
                    </div>

                    <p class="mt-3 text-xs leading-relaxed text-text-muted">
                        Render menggabungkan template dan elemen desain sesuai data terakhir yang diajukan User.
                    </p>

                    <script type="application/json" data-validasi-data>@json($viewer, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
                </div>
            </section>

            <div class="min-w-0 space-y-6">
                <section
                    data-panel-keputusan
                    aria-labelledby="judul-panel-keputusan"
                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                >
                    <h2 id="judul-panel-keputusan" class="font-heading text-xl font-medium text-maroon">
                        Keputusan Validasi
                    </h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                            <dt class="text-text-muted">Produk</dt>
                            <dd class="font-semibold text-text sm:text-right">{{ $item['produk_nama'] }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                            <dt class="text-text-muted">Varian</dt>
                            <dd class="sm:text-right">
                                <span class="block font-semibold text-text">{{ $item['varian_label'] }}</span>
                                @if ($item['varian_sku'])
                                    <span class="mt-0.5 block text-xs text-text-muted">{{ $item['varian_sku'] }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                            <dt class="text-text-muted">Jumlah</dt>
                            <dd class="font-semibold text-text sm:text-right">
                                {{ $item['jumlah'] !== null ? $item['jumlah'].' pcs' : '—' }}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                            <dt class="text-text-muted">User</dt>
                            <dd class="font-semibold text-text sm:text-right">{{ $item['user_nama'] }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                            <dt class="text-text-muted">Waktu Submit</dt>
                            <dd class="whitespace-nowrap font-semibold text-text sm:text-right">{{ $item['waktu_submit'] }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                            <dt class="text-text-muted">Putaran Revisi</dt>
                            <dd class="font-semibold text-text sm:text-right">Putaran ke-{{ $item['versi'] }}</dd>
                        </div>
                    </dl>

                    @if ($item['bisa_memutuskan'])
                        <div class="mt-6 space-y-3 border-t border-border pt-5">
                            <form
                                method="POST"
                                action="{{ route('validasi.setujui', $item['id']) }}"
                                data-form-setujui
                            >
                                @csrf
                                <x-ui.button type="submit" icon="circle-check" loadingLabel="Memproses...">
                                    Setujui
                                </x-ui.button>
                            </form>

                            <button
                                type="button"
                                data-buka-dialog-revisi
                                class="inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                <i data-lucide="message-circle" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                Minta Revisi
                            </button>
                        </div>
                    @else
                        <p class="mt-6 flex items-start gap-2 rounded-input border border-border bg-blush-light p-4 text-sm text-text">
                            <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                            <span>Desain ini tidak sedang menunggu validasi.</span>
                        </p>
                    @endif

                    @if ($item['bisa_edit'])
                        <div class="{{ $item['bisa_memutuskan'] ? 'mt-3' : 'mt-4' }}">
                            <a
                                href="{{ route('validasi.editor', $item['id']) }}"
                                data-buka-editor-admin
                                class="inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                Buka &amp; Edit di Editor
                            </a>
                        </div>
                    @endif
                </section>

                <section
                    data-riwayat-validasi
                    aria-labelledby="judul-riwayat-validasi"
                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                >
                    <h2 id="judul-riwayat-validasi" class="font-heading text-xl font-medium text-maroon">
                        Riwayat Validasi
                    </h2>

                    @if ($riwayat->isEmpty())
                        <p class="mt-3 text-sm text-text-muted">Belum ada riwayat validasi</p>
                    @else
                        <div
                            class="mt-4 overflow-x-auto"
                            role="region"
                            aria-label="Tabel riwayat validasi desain"
                            tabindex="0"
                        >
                            <table class="w-full min-w-[560px] text-left text-sm" data-tabel-riwayat-validasi>
                                <thead class="bg-blush-light text-maroon">
                                    <tr>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Tanggal</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Versi</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Status</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Catatan Revisi</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Admin</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @foreach ($riwayat as $baris)
                                        <tr data-baris-riwayat="{{ $baris['id'] }}" class="align-top">
                                            <td class="whitespace-nowrap px-3 py-3 text-text">{{ $baris['tanggal'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-text">Versi {{ $baris['versi'] }}</td>
                                            <td class="px-3 py-3">
                                                <x-status-chip domain="desain" :status="$baris['status']" />
                                            </td>
                                            <td class="px-3 py-3 text-text">
                                                {{ $baris['catatan_revisi'] ?? '—' }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-3 text-text">{{ $baris['admin_nama'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        </div>

        @if ($item['bisa_memutuskan'])
            <dialog
                data-dialog-revisi
                aria-labelledby="judul-dialog-revisi"
                @if ($errors->has('catatan_revisi')) data-buka-otomatis @endif
                class="w-[min(100%-2rem,32rem)] rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
            >
                <form
                    method="POST"
                    action="{{ route('validasi.revisi', $item['id']) }}"
                    data-form-revisi
                    class="p-6"
                >
                    @csrf

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-dialog-revisi" class="font-heading text-2xl font-medium text-maroon">
                                Minta Revisi Desain
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Tuliskan bagian desain yang perlu diperbaiki User.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tutup-dialog-revisi
                            aria-label="Tutup dialog"
                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                        >
                            <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="mt-4">
                        <x-ui.textarea
                            label="Catatan Revisi"
                            name="catatan_revisi"
                            :value="old('catatan_revisi')"
                            :error="$errors->first('catatan_revisi')"
                            rows="4"
                            hint="Catatan revisi wajib diisi."
                            required
                        />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            data-tutup-dialog-revisi
                            class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            Batal
                        </button>

                        <x-ui.button
                            type="submit"
                            icon="message-circle"
                            class="sm:w-auto"
                            loadingLabel="Memproses..."
                        >
                            Kirim Permintaan Revisi
                        </x-ui.button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
@endsection
