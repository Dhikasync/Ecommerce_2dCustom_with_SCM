@extends('layouts.admin')

@section('title', 'Kurir & Ongkir — Nichibag.id')

@section('bagian', 'Kurir & Ongkir')

@section('content')
    <div
        data-halaman-kurir
        data-url-lokasi="{{ route('lokasi.cari') }}"
        data-url-login="{{ route('login') }}"
        class="mx-auto max-w-7xl"
    >
        <header>
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Kurir &amp; Ongkir
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Kelola layanan kurir yang ditawarkan saat checkout dan alamat asal pengiriman toko.
            </p>
        </header>

        @if ($jumlahAktif === 0)
            <div
                data-banner-kurir-kosong
                role="alert"
                class="mt-6 flex flex-col gap-3 rounded-card border border-warning/30 bg-warning/10 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-warning" aria-hidden="true"></i>
                    <div>
                        <p class="font-semibold text-text">Tidak ada layanan kurir aktif</p>
                        <p class="mt-0.5 text-sm text-text-muted">
                            Checkout diblokir sampai minimal satu layanan kurir diaktifkan.
                        </p>
                    </div>
                </div>

                <a
                    href="#daftar-kurir"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    <i data-lucide="truck" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Aktifkan Kurir
                </a>
            </div>
        @endif

        <section aria-labelledby="judul-layanan-kurir" class="mt-8">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="judul-layanan-kurir" class="font-heading text-2xl font-medium text-maroon">
                        Layanan Kurir
                    </h2>
                    <p class="mt-1 text-sm text-text-muted">
                        Aktifkan layanan agar muncul sebagai pilihan kurir pada checkout berikutnya.
                    </p>
                </div>
            </div>

            @if ($daftar === [])
                <div data-kurir-kosong>
                    <x-empty-state
                        judul="Belum ada layanan kurir"
                        pesan="Layanan kurir yang tersedia dari sinkronisasi layanan akan muncul di sini."
                    />
                </div>
            @else
                {{-- CMP-11: skeleton tabel CMP-14 saat halaman dimuat ulang setelah perubahan status. --}}
                <div data-kurir-skeleton hidden>
                    <x-skeleton type="tabel" :jumlah="4" label="Memuat daftar layanan kurir" />
                </div>

                <div
                    id="daftar-kurir"
                    data-tabel-kurir-wrapper
                    class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card"
                >
                    {{-- relative menjaga overflow tabel tetap di dalam region scroll pada viewport sempit. --}}
                    <div
                        class="relative overflow-x-auto"
                        role="region"
                        aria-label="Tabel layanan kurir"
                        tabindex="0"
                    >
                        <table class="w-full min-w-[720px] text-left text-sm" data-tabel-kurir>
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Kurir</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Layanan</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($daftar as $item)
                                    <tr
                                        data-baris-kurir="{{ $item['id'] }}"
                                        data-kurir-aktif="{{ $item['is_aktif'] ? 'true' : 'false' }}"
                                        class="bg-white align-middle"
                                    >
                                        <td class="px-4 py-3">
                                            <span class="block font-medium text-text">{{ $item['nama'] }}</span>
                                            <span class="mt-0.5 block text-xs font-medium uppercase tracking-wide text-text-muted">
                                                {{ $item['kode'] }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3 text-text">
                                            {{ $item['layanan'] }}
                                        </td>

                                        <td class="px-4 py-3">
                                            <span
                                                data-status-kurir
                                                data-status="{{ $item['is_aktif'] ? 'aktif' : 'nonaktif' }}"
                                                class="inline-flex h-7 items-center gap-1.5 rounded-pill border px-3 text-xs font-semibold {{ $item['is_aktif'] ? 'border-success/30 bg-success/10 text-success' : 'border-border bg-border/30 text-text-muted' }}"
                                            >
                                                <i
                                                    data-lucide="{{ $item['is_aktif'] ? 'circle-check' : 'circle-x' }}"
                                                    class="h-4 w-4 shrink-0"
                                                    aria-hidden="true"
                                                ></i>
                                                <span class="sr-only">Status layanan:</span>
                                                <span>{{ $item['is_aktif'] ? 'Aktif' : 'Nonaktif' }}</span>
                                            </span>
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            @if ($item['is_aktif'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('kurir.nonaktif', $item['id']) }}"
                                                    data-form-kurir
                                                    data-form-kurir-nonaktif
                                                    data-kurir-nama="{{ $item['nama'] }}"
                                                    data-kurir-layanan="{{ $item['layanan'] }}"
                                                    data-kurir-terakhir="{{ $jumlahAktif === 1 ? 'true' : 'false' }}"
                                                    class="inline-flex"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                    <button
                                                        type="submit"
                                                        aria-label="Nonaktifkan layanan {{ $item['nama'] }} {{ $item['layanan'] }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-4 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light disabled:cursor-not-allowed disabled:border-border disabled:text-text-muted"
                                                    >
                                                        <span data-button-idle class="inline-flex items-center gap-2">
                                                            <i data-lucide="x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                            <span data-button-label>Nonaktifkan</span>
                                                        </span>
                                                        <span data-button-loading hidden class="inline-flex items-center gap-2">
                                                            <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                                            Memproses...
                                                        </span>
                                                    </button>
                                                </form>
                                            @else
                                                <form
                                                    method="POST"
                                                    action="{{ route('kurir.aktif', $item['id']) }}"
                                                    data-form-kurir
                                                    data-form-kurir-aktif
                                                    class="inline-flex"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                    <button
                                                        type="submit"
                                                        aria-label="Aktifkan layanan {{ $item['nama'] }} {{ $item['layanan'] }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                                    >
                                                        <span data-button-idle class="inline-flex items-center gap-2">
                                                            <i data-lucide="circle-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                            <span data-button-label>Aktifkan</span>
                                                        </span>
                                                        <span data-button-loading hidden class="inline-flex items-center gap-2">
                                                            <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                                            Memproses...
                                                        </span>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- CMP-09: modal konfirmasi menonaktifkan layanan / peringatan layanan terakhir. --}}
                <dialog
                    data-dialog-kurir
                    aria-labelledby="judul-dialog-kurir"
                    class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,32rem)] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
                >
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2
                                    id="judul-dialog-kurir"
                                    data-judul-dialog-kurir
                                    class="font-heading text-2xl font-medium text-maroon"
                                >
                                    Nonaktifkan layanan kurir?
                                </h2>
                                <p data-pesan-dialog-kurir class="mt-1 text-sm text-text-muted"></p>
                            </div>

                            <button
                                type="button"
                                data-tutup-dialog-kurir
                                aria-label="Tutup"
                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                            >
                                <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div data-konten-konfirmasi-kurir class="mt-4">
                            <p class="text-sm leading-relaxed text-text">
                                Layanan ini tidak muncul lagi pada checkout baru. Pesanan yang sudah memakai layanan ini tidak berubah.
                            </p>

                            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    data-batal-dialog-kurir
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    data-konfirmasi-nonaktif-kurir
                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                                >
                                    <i data-lucide="x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Nonaktifkan
                                </button>
                            </div>
                        </div>

                        <div data-konten-terakhir-kurir hidden class="mt-4">
                            <div class="flex items-start gap-3 rounded-input border border-warning/30 bg-warning/10 p-3">
                                <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-warning" aria-hidden="true"></i>
                                <div class="text-sm">
                                    <p class="font-semibold text-text">Minimal satu layanan kurir harus aktif</p>
                                    <p class="mt-1 text-text-muted">
                                        Aktifkan layanan kurir lain terlebih dahulu sebelum menonaktifkan layanan ini.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-6 flex justify-end">
                                <button
                                    type="button"
                                    data-tutup-dialog-kurir
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                                >
                                    Mengerti
                                </button>
                            </div>
                        </div>
                    </div>
                </dialog>
            @endif
        </section>

        {{-- FR-CKOT-04 #1 + FR-PROF-01 #11/#12: alamat asal toko, lokasi hanya dari hasil pencarian (CMP-02). --}}
        @php
            $galatJalan = $errors->first('alamat_jalan');
            $galatKode = $errors->first('kode_lokasi');
            $kodeTerpilih = old('kode_lokasi', $alamatAsal['kode_lokasi'] ?? '');
            $labelTerpilih = $kodeTerpilih === '' ? '' : old('label_lokasi', $alamatAsal['label_lokasi'] ?? '');
        @endphp

        <section
            id="alamat-asal"
            data-alamat-asal
            aria-labelledby="judul-alamat-asal"
            class="mt-10 border-t border-border pt-8"
        >
            <div>
                <h2 id="judul-alamat-asal" class="font-heading text-2xl font-medium text-maroon">
                    Alamat Asal Pengiriman
                </h2>
                <p class="mt-1 text-sm text-text-muted">
                    Alamat ini menjadi titik awal perhitungan ongkir saat checkout.
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('pengaturan-pengiriman.simpan') }}"
                data-form-alamat-asal
                novalidate
                class="mt-4 rounded-card border border-border bg-white p-5 shadow-card sm:p-6"
            >
                @csrf
                @method('PUT')

                <p class="text-sm text-text-muted">
                    Tanda <span class="text-maroon" aria-hidden="true">*</span> wajib diisi.
                </p>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="kurir-alamat-jalan" class="text-sm font-semibold text-text">
                            Alamat Jalan <span class="text-maroon" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="kurir-alamat-jalan"
                            name="alamat_jalan"
                            rows="3"
                            required
                            aria-describedby="kurir-galat-alamat-jalan"
                            class="mt-1.5 w-full rounded-input border border-border bg-white px-4 py-3 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                        >{{ old('alamat_jalan', $alamatAsal['alamat_jalan'] ?? '') }}</textarea>
                        <p
                            id="kurir-galat-alamat-jalan"
                            data-galat-alamat="alamat_jalan"
                            role="alert"
                            @if (blank($galatJalan)) hidden @endif
                            class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-galat>{{ $galatJalan }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="kurir-cari-lokasi" class="text-sm font-semibold text-text">
                            Cari lokasi (kecamatan/kelurahan) <span class="text-maroon" aria-hidden="true">*</span>
                        </label>
                        <div class="relative mt-1.5">
                            <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-text-muted" aria-hidden="true"></i>
                            <input
                                id="kurir-cari-lokasi"
                                type="search"
                                data-cari-lokasi
                                autocomplete="off"
                                placeholder="Contoh: Gubeng, Surabaya"
                                aria-describedby="kurir-galat-kode-lokasi"
                                value="{{ $labelTerpilih }}"
                                class="h-12 min-h-[44px] w-full rounded-pill border border-border bg-white pr-4 pl-11 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                            >
                        </div>
                        <p
                            id="kurir-galat-kode-lokasi"
                            data-galat-alamat="kode_lokasi"
                            role="alert"
                            @if (blank($galatKode)) hidden @endif
                            class="mt-1 flex items-center gap-1.5 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-galat>{{ $galatKode }}</span>
                        </p>
                        <ul
                            id="kurir-hasil-lokasi"
                            data-hasil-lokasi
                            role="listbox"
                            aria-label="Hasil pencarian lokasi"
                            hidden
                            class="mt-2 max-h-56 space-y-1 overflow-y-auto rounded-input border border-border bg-white p-1"
                        ></ul>
                        <p data-pesan-lokasi role="status" hidden class="mt-1 text-sm text-text-muted"></p>
                        <input
                            type="hidden"
                            name="kode_lokasi"
                            data-kode-lokasi-terpilih
                            value="{{ $kodeTerpilih }}"
                        >
                        <input
                            type="hidden"
                            name="label_lokasi"
                            data-label-lokasi-input
                            value="{{ $labelTerpilih }}"
                        >
                        <div
                            data-lokasi-terpilih
                            @if ($kodeTerpilih === '' || $labelTerpilih === '') hidden @endif
                            class="mt-2 flex items-start gap-2 rounded-input border border-success/40 bg-success/10 p-3 text-sm text-text"
                        >
                            <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-success" aria-hidden="true"></i>
                            <span data-label-lokasi-terpilih>{{ $labelTerpilih }}</span>
                        </div>
                        <p class="mt-1 text-sm text-text-muted">
                            Pilih satu lokasi dari daftar hasil pencarian. Lokasi tidak dapat diketik bebas.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button
                        type="submit"
                        data-simpan-alamat-asal
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span data-button-idle class="inline-flex items-center gap-2">
                            <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-label-simpan-alamat-asal>Simpan Alamat Asal</span>
                        </span>
                        <span data-button-loading hidden class="inline-flex items-center gap-2">
                            <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                            <span>Menyimpan...</span>
                        </span>
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
