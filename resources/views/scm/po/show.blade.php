@extends('layouts.admin')

@section('title', $po['nomor_po'].' — Purchase Order Nichibag.id')

@section('bagian', 'Detail Purchase Order')

@section('content')
    @php
        $formatWaktu = fn (?string $iso): string => $iso === null || $iso === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->format('d/m/Y H:i').' WIB';

        $formatTanggal = fn (?string $tanggal): string => $tanggal === null || $tanggal === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y');

        $formatRupiah = fn (int $nilai): string => 'Rp'.number_format($nilai, 0, ',', '.');

        $bisaKirim = $po['status'] === 'dibuat';
        $bisaKonfirmasi = $po['status'] === 'dikirim';
        $bisaBatal = in_array($po['status'], ['dibuat', 'dikirim', 'diproses_distributor'], true);
        $butuhPersetujuan = in_array($po['status'], ['dikirim', 'diproses_distributor'], true);
        $bisaBarangMasuk = in_array($po['status'], ['dikirim', 'diproses_distributor'], true);

        $formLama = $errors->any() ? (string) old('_form') : '';
        $bukaKonfirmasi = $formLama === 'po-konfirmasi';
        $bukaCatatan = $formLama === 'po-catatan';
        $bukaBatal = $formLama === 'po-batal';
        $bukaMasuk = $formLama === 'po-masuk';

        $galatKonfirmasi = $bukaKonfirmasi && $errors->has('estimasi_tanggal_kirim');
        $galatCatatan = $bukaCatatan && $errors->has('catatan');
        $galatAlasan = $bukaBatal && $errors->has('alasan_pembatalan');
        $galatPersetujuan = $bukaBatal && $errors->has('persetujuan_distributor');
        $galatTanggalTerima = $bukaMasuk && $errors->has('tanggal_terima');
        $galatItemsMasuk = $bukaMasuk && $errors->has('items');
    @endphp

    <div data-halaman-po-detail class="mx-auto max-w-6xl">
        <a
            href="{{ route('admin.purchase-order.index') }}"
            data-po-kembali
            class="inline-flex min-h-[44px] items-center gap-2 rounded-pill px-2 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            <span>Kembali ke Purchase Order</span>
        </a>

        <header class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    {{ $po['nomor_po'] }}
                </h1>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <x-status-chip domain="po" :status="$po['status']" />
                    <span class="text-sm text-text-muted">
                        Dibuat {{ $formatWaktu($po['dibuat_pada']) }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($bisaBarangMasuk)
                    <button
                        type="button"
                        data-po-masuk-buka
                        aria-controls="dialog-po-masuk"
                        aria-expanded="false"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                    >
                        <i data-lucide="package" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>Catat Barang Masuk</span>
                    </button>
                @endif

                @if ($bisaKirim)
                    <button
                        type="button"
                        data-po-kirim-buka
                        aria-controls="dialog-po-kirim"
                        aria-expanded="false"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                    >
                        <i data-lucide="send" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>Kirim ke Distributor</span>
                    </button>
                @endif

                @if ($bisaKonfirmasi)
                    <button
                        type="button"
                        data-po-konfirmasi-buka
                        aria-controls="dialog-po-konfirmasi"
                        aria-expanded="false"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                    >
                        <i data-lucide="clipboard-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>Konfirmasi Distributor</span>
                    </button>
                @endif

                <button
                    type="button"
                    data-po-catatan-buka
                    aria-controls="dialog-po-catatan"
                    aria-expanded="false"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                >
                    <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Tambah Catatan</span>
                </button>

                @if ($bisaBatal)
                    <button
                        type="button"
                        data-po-batal-buka
                        aria-controls="dialog-po-batal"
                        aria-expanded="false"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-danger bg-white px-5 text-sm font-semibold text-danger transition-colors duration-200 ease-out hover:bg-danger/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger"
                    >
                        <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span>Batalkan PO</span>
                    </button>
                @endif
            </div>
        </header>

        {{-- Ringkasan PO. --}}
        <section class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3" aria-label="Ringkasan purchase order">
            <div class="rounded-card border border-border bg-white p-5 shadow-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">Distributor</p>
                <div data-po-distributor class="mt-2">
                    <p class="font-semibold text-text">{{ $po['distributor']['nama_toko'] }}</p>
                    <p class="mt-0.5 text-sm text-text-muted tabular-nums">
                        WhatsApp: {{ $po['distributor']['no_hp'] }}
                    </p>
                </div>
            </div>

            <div class="rounded-card border border-border bg-white p-5 shadow-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">Waktu</p>
                <p data-po-tanggal-dibuat class="mt-2 text-sm font-medium text-text tabular-nums">
                    {{ $formatWaktu($po['dibuat_pada']) }}
                </p>
                <p data-po-estimasi class="mt-1 text-sm text-text-muted tabular-nums">
                    Estimasi tanggal kirim:
                    {{ $po['estimasi_tanggal_kirim'] !== null ? $formatTanggal($po['estimasi_tanggal_kirim']) : 'Belum ada' }}
                </p>
            </div>

            <div class="rounded-card border border-border bg-white p-5 shadow-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">Total Biaya</p>
                <p data-po-total-biaya class="mt-2 font-heading text-2xl font-semibold text-maroon tabular-nums">
                    {{ $formatRupiah($po['total_biaya']) }}
                </p>
            </div>
        </section>

        @if ($po['alasan_pembatalan'] !== null && $po['alasan_pembatalan'] !== '')
            <section
                data-alasan-pembatalan
                class="mt-6 rounded-card border border-danger/30 bg-danger/5 p-5 text-sm text-text"
                aria-label="Alasan pembatalan"
            >
                <p class="font-semibold text-danger">Alasan Pembatalan</p>
                <p class="mt-1 whitespace-pre-line">{{ $po['alasan_pembatalan'] }}</p>
            </section>
        @endif

        {{-- Daftar item PO. --}}
        <section class="mt-8" aria-labelledby="judul-item-po">
            <h2 id="judul-item-po" class="font-heading text-2xl font-medium text-maroon">
                Item Purchase Order
            </h2>

            <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                <div
                    class="relative overflow-x-auto"
                    role="region"
                    aria-label="Tabel item purchase order"
                    tabindex="0"
                >
                    <table class="w-full min-w-[760px] text-left text-sm" data-tabel-item-po>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Produk</th>
                                <th scope="col" class="px-4 py-3 font-semibold">SKU</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Jumlah</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Harga Beli</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Subtotal</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($po['items'] as $item)
                                <tr
                                    data-item-po="{{ $item['id'] }}"
                                    class="bg-white align-middle transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                >
                                    <td class="px-4 py-3">
                                        <span class="block font-semibold text-text">{{ $item['nama_produk'] }}</span>
                                        @if ($item['nama_varian'] !== null && $item['nama_varian'] !== '')
                                            <span class="mt-0.5 block text-xs text-text-muted">
                                                {{ $item['nama_varian'] }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-text tabular-nums">{{ $item['sku'] }}</td>
                                    <td class="px-4 py-3 text-right text-text tabular-nums">{{ $item['quantity'] }}</td>
                                    <td class="px-4 py-3 text-right text-text tabular-nums">
                                        {{ $formatRupiah($item['harga_beli']) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                        {{ $formatRupiah($item['subtotal']) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-text tabular-nums">
                                        <span data-item-diterima>{{ $item['jumlah_diterima'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Riwayat barang masuk. --}}
        <section class="mt-8" aria-labelledby="judul-barang-masuk">
            <h2 id="judul-barang-masuk" class="font-heading text-2xl font-medium text-maroon">
                Barang Masuk
            </h2>

            @if ($po['barang_masuk'] === [])
                <div
                    data-barang-masuk-kosong
                    class="mt-4 rounded-card border border-border bg-white p-6 text-sm text-text-muted shadow-card"
                >
                    Belum ada barang masuk untuk Purchase Order ini.
                </div>
            @else
                <div class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card">
                    <div
                        class="relative overflow-x-auto"
                        role="region"
                        aria-label="Tabel barang masuk purchase order"
                        tabindex="0"
                    >
                        <table class="w-full min-w-[680px] text-left text-sm" data-tabel-barang-masuk>
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal Terima</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Produk</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">SKU</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Jumlah Diterima</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Catatan Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($po['barang_masuk'] as $terima)
                                    <tr
                                        data-baris-barang-masuk
                                        class="bg-white align-top transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                    >
                                        <td class="whitespace-nowrap px-4 py-3 text-text tabular-nums">
                                            {{ $formatTanggal($terima['tanggal_terima']) }}
                                        </td>
                                        <td class="px-4 py-3 font-medium text-text">{{ $terima['nama_produk'] }}</td>
                                        <td class="px-4 py-3 text-text tabular-nums">{{ $terima['sku'] }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-text tabular-nums">
                                            {{ $terima['jumlah_diterima'] }}
                                        </td>
                                        <td class="px-4 py-3 text-text-muted">
                                            {{ $terima['catatan_selisih'] ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        {{-- Catatan komunikasi PO. --}}
        <section class="mt-8" aria-labelledby="judul-catatan-po">
            <h2 id="judul-catatan-po" class="font-heading text-2xl font-medium text-maroon">
                Catatan
            </h2>

            <div
                data-po-catatan
                class="mt-4 rounded-card border border-border bg-white p-5 text-sm text-text shadow-card"
            >
                @if ($po['catatan'] !== null && $po['catatan'] !== '')
                    <p class="whitespace-pre-line">{{ $po['catatan'] }}</p>
                @else
                    <p class="text-text-muted">Belum ada catatan.</p>
                @endif
            </div>
        </section>

        {{-- CMP-09: dialog Kirim via WhatsApp (PO berstatus Dibuat). --}}
        @if ($bisaKirim)
            <dialog
                id="dialog-po-kirim"
                data-dialog-po-kirim
                data-terbuka="false"
                aria-labelledby="judul-dialog-po-kirim"
                class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,640px)] max-w-[640px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
            >
                <div class="p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-dialog-po-kirim" class="font-heading text-2xl font-medium text-maroon">
                                Kirim via WhatsApp
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Buka WhatsApp, kirim ringkasan PO ke distributor, lalu tandai sudah terkirim.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tutup-dialog-po
                            aria-label="Tutup"
                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                        >
                            <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="mt-4 rounded-input border border-border bg-ivory/60 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-text-muted">
                            Ringkasan Pesan
                        </p>
                        <pre data-wa-pesan class="mt-2 whitespace-pre-wrap font-sans text-sm text-text">{{ $waPesan }}</pre>
                    </div>

                    <form method="POST" action="{{ route('admin.purchase-order.kirim', $po['id']) }}" data-form-po-kirim class="mt-6">
                        @csrf

                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-tutup-dialog-po
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                Batal
                            </button>

                            <a
                                href="{{ $waTautan }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                data-wa-tautan
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                <i data-lucide="external-link" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span>Buka WhatsApp</span>
                            </a>

                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span data-button-idle class="inline-flex items-center gap-2">
                                    <i data-lucide="send" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Ya, Tandai Sudah Dikirim
                                </span>
                                <span data-button-loading hidden class="inline-flex items-center gap-2">
                                    <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif

        {{-- CMP-09: dialog Konfirmasi Distributor (PO berstatus Dikirim). --}}
        @if ($bisaKonfirmasi)
            <dialog
                id="dialog-po-konfirmasi"
                data-dialog-po-konfirmasi
                data-terbuka="{{ $bukaKonfirmasi ? 'true' : 'false' }}"
                @if ($bukaKonfirmasi) open @endif
                aria-labelledby="judul-dialog-po-konfirmasi"
                class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
            >
                <div class="p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-dialog-po-konfirmasi" class="font-heading text-2xl font-medium text-maroon">
                                Konfirmasi Distributor
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Catat estimasi tanggal kirim setelah distributor mengonfirmasi PO lewat WhatsApp.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tutup-dialog-po
                            aria-label="Tutup"
                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                        >
                            <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.purchase-order.konfirmasi-distributor', $po['id']) }}"
                        data-form-po-konfirmasi
                        class="mt-5"
                    >
                        @csrf
                        <input type="hidden" name="_form" value="po-konfirmasi">

                        <label for="po-estimasi-tanggal" class="mb-1.5 block text-sm font-medium text-text">
                            Estimasi Tanggal Kirim <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="po-estimasi-tanggal"
                            name="estimasi_tanggal_kirim"
                            type="date"
                            required
                            aria-required="true"
                            aria-describedby="galat-po-estimasi-tanggal"
                            @if ($galatKonfirmasi) aria-invalid="true" @endif
                            value="{{ $bukaKonfirmasi ? old('estimasi_tanggal_kirim') : '' }}"
                            class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatKonfirmasi ? 'border-danger' : 'border-border' }}"
                        >
                        <p
                            id="galat-po-estimasi-tanggal"
                            data-galat-po="estimasi_tanggal_kirim"
                            role="alert"
                            @if (! $galatKonfirmasi) hidden @endif
                            class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-galat>{{ $galatKonfirmasi ? $errors->first('estimasi_tanggal_kirim') : '' }}</span>
                        </p>

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-tutup-dialog-po
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span data-button-idle class="inline-flex items-center gap-2">
                                    <i data-lucide="clipboard-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Simpan Konfirmasi
                                </span>
                                <span data-button-loading hidden class="inline-flex items-center gap-2">
                                    <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif

        {{-- CMP-09: dialog Tambah Catatan komunikasi. --}}
        <dialog
            id="dialog-po-catatan"
            data-dialog-po-catatan
            data-terbuka="{{ $bukaCatatan ? 'true' : 'false' }}"
            @if ($bukaCatatan) open @endif
            aria-labelledby="judul-dialog-po-catatan"
            class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="judul-dialog-po-catatan" class="font-heading text-2xl font-medium text-maroon">
                            Tambah Catatan
                        </h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Catatan baru ditambahkan ke histori PO dengan waktu WIB; catatan lama tidak dihapus.
                        </p>
                    </div>

                    <button
                        type="button"
                        data-tutup-dialog-po
                        aria-label="Tutup"
                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                    >
                        <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.purchase-order.catatan', $po['id']) }}"
                    data-form-po-catatan
                    class="mt-5"
                >
                    @csrf
                    <input type="hidden" name="_form" value="po-catatan">

                    <label for="po-catatan-detail" class="mb-1.5 block text-sm font-medium text-text">
                        Catatan <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="po-catatan-detail"
                        name="catatan"
                        rows="4"
                        required
                        aria-required="true"
                        aria-describedby="galat-po-catatan-detail"
                        @if ($galatCatatan) aria-invalid="true" @endif
                        placeholder="Contoh: Nego harga Rp9.500, estimasi kirim 3 hari."
                        class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatCatatan ? 'border-danger' : 'border-border' }}"
                    >{{ $bukaCatatan ? old('catatan') : '' }}</textarea>
                    <p
                        id="galat-po-catatan-detail"
                        data-galat-po="catatan"
                        role="alert"
                        @if (! $galatCatatan) hidden @endif
                        class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-teks-galat>{{ $galatCatatan ? $errors->first('catatan') : '' }}</span>
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            data-tutup-dialog-po
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span data-button-idle class="inline-flex items-center gap-2">
                                <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                Simpan Catatan
                            </span>
                            <span data-button-loading hidden class="inline-flex items-center gap-2">
                                <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                Memproses...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        {{-- CMP-09: modal destruktif Batalkan PO. --}}
        @if ($bisaBatal)
            <dialog
                id="dialog-po-batal"
                data-dialog-po-batal
                data-terbuka="{{ $bukaBatal ? 'true' : 'false' }}"
                @if ($bukaBatal) open @endif
                aria-labelledby="judul-dialog-po-batal"
                class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
            >
                <div class="p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-dialog-po-batal" class="font-heading text-2xl font-medium text-maroon">
                                Batalkan Purchase Order?
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Purchase Order yang dibatalkan tidak menambah stok dan tidak mencatat biaya. Tindakan ini tidak dapat diurungkan.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tutup-dialog-po
                            aria-label="Tutup"
                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                        >
                            <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.purchase-order.batal', $po['id']) }}"
                        data-form-po-batal
                        class="mt-5"
                    >
                        @csrf
                        <input type="hidden" name="_form" value="po-batal">

                        <label for="po-alasan-pembatalan" class="mb-1.5 block text-sm font-medium text-text">
                            Alasan Pembatalan <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="po-alasan-pembatalan"
                            name="alasan_pembatalan"
                            rows="3"
                            required
                            aria-required="true"
                            aria-describedby="galat-po-alasan-pembatalan"
                            @if ($galatAlasan) aria-invalid="true" @endif
                            placeholder="Contoh: Distributor tidak punya stok."
                            class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatAlasan ? 'border-danger' : 'border-border' }}"
                        >{{ $bukaBatal ? old('alasan_pembatalan') : '' }}</textarea>
                        <p
                            id="galat-po-alasan-pembatalan"
                            data-galat-po="alasan_pembatalan"
                            role="alert"
                            @if (! $galatAlasan) hidden @endif
                            class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-galat>{{ $galatAlasan ? $errors->first('alasan_pembatalan') : '' }}</span>
                        </p>

                        @if ($butuhPersetujuan)
                            <div class="mt-4">
                                <label
                                    for="po-persetujuan-distributor"
                                    class="flex cursor-pointer items-start gap-3 rounded-input border border-border bg-ivory/60 px-3 py-3 text-sm text-text"
                                >
                                    <input
                                        id="po-persetujuan-distributor"
                                        name="persetujuan_distributor"
                                        type="checkbox"
                                        value="1"
                                        @if ($bukaBatal && old('persetujuan_distributor')) checked @endif
                                        @if ($galatPersetujuan) aria-invalid="true" @endif
                                        aria-describedby="galat-po-persetujuan-distributor"
                                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-border text-maroon focus:ring-2 focus:ring-maroon/30"
                                    >
                                    <span>Distributor sudah menyetujui pembatalan PO ini</span>
                                </label>
                                <p
                                    id="galat-po-persetujuan-distributor"
                                    data-galat-po="persetujuan_distributor"
                                    role="alert"
                                    @if (! $galatPersetujuan) hidden @endif
                                    class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                >
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat>{{ $galatPersetujuan ? $errors->first('persetujuan_distributor') : '' }}</span>
                                </p>
                            </div>
                        @endif

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-tutup-dialog-po
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-danger px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span data-button-idle class="inline-flex items-center gap-2">
                                    <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Ya, Batalkan PO
                                </span>
                                <span data-button-loading hidden class="inline-flex items-center gap-2">
                                    <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif

        {{-- CMP-09: dialog Catat Barang Masuk (PO berstatus Dikirim / Diproses Distributor). --}}
        @if ($bisaBarangMasuk)
            <dialog
                id="dialog-po-masuk"
                data-dialog-po-masuk
                data-terbuka="{{ $bukaMasuk ? 'true' : 'false' }}"
                @if ($bukaMasuk) open @endif
                aria-labelledby="judul-dialog-po-masuk"
                class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,720px)] max-w-[720px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
            >
                <div class="p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-dialog-po-masuk" class="font-heading text-2xl font-medium text-maroon">
                                Catat Barang Masuk
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Isi jumlah aktual yang diterima di gudang per SKU. Stok Fisik bertambah sesuai jumlah aktual, bukan jumlah pesanan.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tutup-dialog-po
                            aria-label="Tutup"
                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                        >
                            <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.purchase-order.barang-masuk', $po['id']) }}"
                        data-form-po-masuk
                        class="mt-5"
                    >
                        @csrf
                        <input type="hidden" name="_form" value="po-masuk">

                        <div>
                            <label for="po-tanggal-terima" class="mb-1.5 block text-sm font-medium text-text">
                                Tanggal Terima <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="po-tanggal-terima"
                                name="tanggal_terima"
                                type="date"
                                required
                                aria-required="true"
                                aria-describedby="galat-po-tanggal-terima"
                                @if ($galatTanggalTerima) aria-invalid="true" @endif
                                value="{{ $bukaMasuk ? old('tanggal_terima') : '' }}"
                                class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatTanggalTerima ? 'border-danger' : 'border-border' }}"
                            >
                            <p
                                id="galat-po-tanggal-terima"
                                data-galat-po="tanggal_terima"
                                role="alert"
                                @if (! $galatTanggalTerima) hidden @endif
                                class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                            >
                                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span data-teks-galat>{{ $galatTanggalTerima ? $errors->first('tanggal_terima') : '' }}</span>
                            </p>
                        </div>

                        <p
                            data-galat-po="items"
                            role="alert"
                            @if (! $galatItemsMasuk) hidden @endif
                            class="mt-4 flex items-center gap-1.5 rounded-input border border-danger/30 bg-danger/5 px-3 py-2 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-galat>{{ $galatItemsMasuk ? $errors->first('items') : '' }}</span>
                        </p>

                        <div class="mt-4 space-y-4">
                            @foreach ($po['items'] as $i => $item)
                                @php
                                    $galatJumlah = $bukaMasuk && $errors->has("items.{$i}.jumlah_diterima");
                                    $galatCatatan = $bukaMasuk && $errors->has("items.{$i}.catatan_selisih");
                                    $nilaiJumlah = $bukaMasuk ? old("items.{$i}.jumlah_diterima") : '';
                                    $nilaiCatatan = $bukaMasuk ? old("items.{$i}.catatan_selisih") : '';
                                @endphp

                                <div
                                    data-item-masuk="{{ $item['id'] }}"
                                    class="rounded-input border border-border bg-ivory/50 p-4"
                                >
                                    <input type="hidden" name="items[{{ $i }}][purchase_order_item_id]" value="{{ $item['id'] }}">

                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-text">{{ $item['nama_produk'] }}</p>
                                            <p class="mt-0.5 text-sm text-text-muted">
                                                @if ($item['nama_varian'] !== null && $item['nama_varian'] !== '')
                                                    {{ $item['nama_varian'] }} &middot;
                                                @endif
                                                <span class="tabular-nums">{{ $item['sku'] }}</span>
                                            </p>
                                        </div>
                                        <p class="text-sm text-text-muted">
                                            Jumlah PO:
                                            <span data-qty-po class="font-semibold text-text tabular-nums">{{ $item['quantity'] }}</span>
                                        </p>
                                    </div>

                                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="po-item-{{ $i }}-jumlah" class="mb-1.5 block text-sm font-medium text-text">
                                                Jumlah Aktual Diterima <span class="text-danger" aria-hidden="true">*</span>
                                            </label>
                                            <input
                                                id="po-item-{{ $i }}-jumlah"
                                                name="items[{{ $i }}][jumlah_diterima]"
                                                type="number"
                                                min="0"
                                                step="1"
                                                inputmode="numeric"
                                                required
                                                aria-required="true"
                                                aria-describedby="galat-po-item-{{ $i }}-jumlah"
                                                @if ($galatJumlah) aria-invalid="true" @endif
                                                value="{{ $nilaiJumlah }}"
                                                class="h-12 w-full rounded-input border bg-white px-4 text-base text-text tabular-nums focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatJumlah ? 'border-danger' : 'border-border' }}"
                                            >
                                            <p
                                                id="galat-po-item-{{ $i }}-jumlah"
                                                data-galat-po="items.{{ $i }}.jumlah_diterima"
                                                role="alert"
                                                @if (! $galatJumlah) hidden @endif
                                                class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                            >
                                                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                <span data-teks-galat>{{ $galatJumlah ? $errors->first("items.{$i}.jumlah_diterima") : '' }}</span>
                                            </p>
                                        </div>

                                        <div>
                                            <label for="po-item-{{ $i }}-catatan" class="mb-1.5 block text-sm font-medium text-text">
                                                Catatan Selisih
                                            </label>
                                            <textarea
                                                id="po-item-{{ $i }}-catatan"
                                                name="items[{{ $i }}][catatan_selisih]"
                                                rows="2"
                                                aria-describedby="galat-po-item-{{ $i }}-catatan"
                                                @if ($galatCatatan) aria-invalid="true" @endif
                                                placeholder="Wajib diisi bila jumlah diterima berbeda dari PO"
                                                class="w-full rounded-input border bg-white px-4 py-2.5 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatCatatan ? 'border-danger' : 'border-border' }}"
                                            >{{ $nilaiCatatan }}</textarea>
                                            <p
                                                id="galat-po-item-{{ $i }}-catatan"
                                                data-galat-po="items.{{ $i }}.catatan_selisih"
                                                role="alert"
                                                @if (! $galatCatatan) hidden @endif
                                                class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                                            >
                                                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                <span data-teks-galat>{{ $galatCatatan ? $errors->first("items.{$i}.catatan_selisih") : '' }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-tutup-dialog-po
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span data-button-idle class="inline-flex items-center gap-2">
                                    <i data-lucide="package" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Simpan Barang Masuk
                                </span>
                                <span data-button-loading hidden class="inline-flex items-center gap-2">
                                    <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif
    </div>
@endsection
