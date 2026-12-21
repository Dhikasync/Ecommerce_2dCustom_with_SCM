@extends('layouts.storefront')

@section('title', 'Checkout — Nichibag.id')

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
            $bagian = $data['bagian'];
            $items = $data['items'];
            $daftarAlamat = $data['alamat']['daftar'];
            $alamatDipilih = $data['alamat']['dipilih'];
            $daftarKurir = $data['kurir'];
            $subtotalBarang = $data['subtotal_barang'];
            $estimasiSla = $data['estimasi_sla'];
            $isCustom = $bagian === 'custom';
            $formatRupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
            $labelVarian = fn (array $item): string => collect([
                $item['ukuran'] ?? null,
                $item['warna'] ?? null,
                $item['ketebalan'] ?? null,
            ])->filter(fn ($nilai) => filled($nilai))->implode(' / ') ?: ($item['sku'] ?? 'Varian');
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-32 md:px-6 lg:px-8 lg:pt-10 lg:pb-10">
            <div
                data-checkout
                data-bagian="{{ $bagian }}"
                data-item-ids="{{ json_encode($itemIds) }}"
                data-subtotal-barang="{{ $subtotalBarang }}"
                data-url-ongkir="{{ route('checkout.ongkir') }}"
                data-url-voucher="{{ route('checkout.voucher') }}"
                data-url-buat="{{ route('checkout.buat') }}"
                data-url-pesanan="{{ route('pesanan.show', '__NOMOR__') }}"
                data-url-lokasi="{{ route('lokasi.cari') }}"
                data-url-alamat="{{ route('alamat.store') }}"
                data-url-alamat-utama="{{ route('alamat.utama', '__ID__') }}"
                data-url-login="{{ route('login') }}"
            >
                {{-- CMP-11: skeleton tersembunyi, ditampilkan saat checkout dimuat ulang. --}}
                <div data-checkout-skeleton hidden>
                    <x-skeleton type="checkout" />
                </div>

                <div data-checkout-konten>
                    <a
                        href="{{ route('keranjang.index') }}"
                        data-kembali-keranjang
                        class="mb-2 inline-flex min-h-[44px] items-center gap-2 rounded-pill pr-3 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        Kembali ke Keranjang
                    </a>

                    <header>
                        <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                            <ol class="flex flex-wrap items-center gap-1.5">
                                <li>
                                    <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">Beranda</a>
                                </li>
                                <li aria-hidden="true">/</li>
                                <li>
                                    <a href="{{ route('keranjang.index') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">Keranjang</a>
                                </li>
                                <li aria-hidden="true">/</li>
                                <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">Checkout</li>
                            </ol>
                        </nav>

                        <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                            Checkout
                        </h1>
                        <p class="mt-2 max-w-xl text-base text-text-muted">
                            Pilih alamat pengiriman dan layanan kurir untuk melihat rincian biaya sebelum membuat pesanan.
                        </p>
                    </header>

                    {{-- CMP-12: stepper checkout 2 langkah, langkah Data & Pengiriman aktif. --}}
                    <nav aria-label="Langkah checkout" data-stepper-checkout class="mt-6">
                        <ol class="flex items-center gap-3">
                            <li>
                                <a
                                    href="{{ route('keranjang.index') }}"
                                    class="inline-flex min-h-[44px] items-center gap-2.5 rounded-pill pr-2 transition-colors duration-200 ease-out hover:text-maroon-hover"
                                >
                                    <span
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-maroon text-white"
                                        aria-hidden="true"
                                    >
                                        <i data-lucide="check" class="h-4 w-4" aria-hidden="true"></i>
                                    </span>
                                    <span class="text-sm font-semibold text-maroon">Keranjang</span>
                                </a>
                            </li>
                            <li aria-hidden="true" class="h-px min-w-6 flex-1 bg-gold"></li>
                            <li aria-current="step" class="flex items-center gap-2.5">
                                <span
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-maroon bg-white text-sm font-semibold text-maroon"
                                    aria-hidden="true"
                                >
                                    2
                                </span>
                                <span class="text-sm font-semibold text-maroon">Data &amp; Pengiriman</span>
                            </li>
                        </ol>
                    </nav>

                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[65fr_35fr] lg:items-start">
                        <div class="order-last space-y-6 lg:order-first">
                            {{-- Alamat pengiriman --}}
                            <section
                                data-bagian-alamat
                                aria-labelledby="judul-bagian-alamat"
                                class="rounded-card border border-border bg-white p-4 shadow-card md:p-6"
                            >
                                <header class="flex items-center gap-2.5">
                                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-blush-light text-maroon">
                                        <i data-lucide="map-pin" class="h-5 w-5" aria-hidden="true"></i>
                                    </span>
                                    <h2 id="judul-bagian-alamat" class="font-heading text-2xl font-medium text-maroon">
                                        Alamat Pengiriman
                                    </h2>
                                </header>

                                @if (count($daftarAlamat) === 0)
                                    <p data-alamat-kosong class="mt-4 rounded-input border border-dashed border-border p-4 text-sm text-text-muted">
                                        Belum ada alamat tersimpan. Tambahkan alamat untuk melanjutkan checkout.
                                    </p>
                                @endif

                                <ul data-daftar-alamat class="mt-4 space-y-3 empty:hidden">
                                    @foreach ($daftarAlamat as $satuAlamat)
                                            @php $bisaDipakai = (bool) $satuAlamat['bisa_dipakai']; @endphp
                                            <li>
                                                <label
                                                    class="flex cursor-pointer items-start gap-3 rounded-input border border-border p-4 transition-colors duration-200 ease-out has-[:checked]:border-maroon has-[:checked]:bg-blush-light/40 {{ $bisaDipakai ? 'hover:border-maroon/50' : 'cursor-not-allowed opacity-70' }}"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="address_id"
                                                        value="{{ $satuAlamat['id'] }}"
                                                        data-pilih-alamat
                                                        @checked($alamatDipilih === $satuAlamat['id'])
                                                        @disabled(! $bisaDipakai)
                                                        class="mt-1 h-4 w-4 shrink-0 accent-maroon"
                                                    >
                                                    <span class="min-w-0 flex-1 text-sm">
                                                        <span class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-text">{{ $satuAlamat['nama_penerima'] }}</span>
                                                            <span class="text-text-muted">{{ $satuAlamat['no_hp'] }}</span>
                                                            @if ($satuAlamat['is_utama'])
                                                                <span class="inline-flex items-center rounded-pill bg-maroon px-2 py-0.5 text-xs font-semibold text-white">
                                                                    Utama
                                                                </span>
                                                            @endif
                                                        </span>
                                                        <span class="mt-1 block text-text">{{ $satuAlamat['alamat_lengkap'] }}</span>
                                                        @if ($satuAlamat['label_lokasi'])
                                                            <span class="mt-0.5 block text-xs text-text-muted">{{ $satuAlamat['label_lokasi'] }}</span>
                                                        @endif
                                                        @if ($satuAlamat['catatan'])
                                                            <span class="mt-2 inline-flex items-center gap-1.5 rounded-pill border border-warning/40 bg-warning/10 px-2.5 py-1 text-xs font-medium text-text">
                                                                <i data-lucide="triangle-alert" class="h-3.5 w-3.5 shrink-0 text-warning" aria-hidden="true"></i>
                                                                {{ $satuAlamat['catatan'] }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                </label>
                                            </li>
                                        @endforeach
                                    </ul>

                                <button
                                    type="button"
                                    data-tambah-alamat
                                    class="mt-4 inline-flex min-h-[44px] items-center gap-2 rounded-pill border border-maroon px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                >
                                    <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Tambah Alamat Baru
                                </button>

                                {{-- Form singkat di dalam modal (CMP-02, CMP-06): FR-PROF-01 #4/#11/#12. --}}
                                <div
                                    data-form-alamat
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="judul-form-alamat"
                                    hidden
                                    class="fixed inset-0 z-40 flex items-end justify-center bg-text/40 p-4 sm:items-center"
                                >
                                    <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-card border border-border bg-white p-5 shadow-card md:p-6">
                                        <div class="flex items-start justify-between gap-4">
                                            <div>
                                                <h3 id="judul-form-alamat" class="font-heading text-2xl font-medium text-maroon">
                                                    Tambah Alamat Baru
                                                </h3>
                                                <p class="mt-1 text-xs text-text-muted">* wajib diisi</p>
                                            </div>
                                            <button
                                                type="button"
                                                data-tutup-form-alamat
                                                aria-label="Tutup form alamat"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon"
                                            >
                                                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                                            </button>
                                        </div>

                                        <form data-form-alamat-elemen class="mt-4 space-y-4" novalidate>
                                            <div
                                                data-pesan-form-alamat
                                                role="alert"
                                                hidden
                                                class="rounded-input border border-danger/30 bg-white p-3 text-sm text-danger"
                                            ></div>

                                            <div>
                                                <label for="alamat-nama-penerima" class="text-sm font-semibold text-text">
                                                    Nama Penerima <span class="text-maroon" aria-hidden="true">*</span>
                                                </label>
                                                <input
                                                    id="alamat-nama-penerima"
                                                    name="nama_penerima"
                                                    type="text"
                                                    required
                                                    maxlength="255"
                                                    autocomplete="name"
                                                    aria-describedby="galat-nama-penerima"
                                                    class="mt-1.5 h-12 min-h-[44px] w-full rounded-input border border-border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                                >
                                                <p id="galat-nama-penerima" data-galat-alamat="nama_penerima" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    <span data-teks-galat></span>
                                                </p>
                                            </div>

                                            <div>
                                                <label for="alamat-no-hp" class="text-sm font-semibold text-text">
                                                    Nomor Telepon <span class="text-maroon" aria-hidden="true">*</span>
                                                </label>
                                                <input
                                                    id="alamat-no-hp"
                                                    name="no_hp"
                                                    type="tel"
                                                    required
                                                    autocomplete="tel"
                                                    aria-describedby="galat-no-hp"
                                                    class="mt-1.5 h-12 min-h-[44px] w-full rounded-input border border-border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                                >
                                                <p id="galat-no-hp" data-galat-alamat="no_hp" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    <span data-teks-galat></span>
                                                </p>
                                            </div>

                                            <div>
                                                <label for="alamat-lengkap" class="text-sm font-semibold text-text">
                                                    Alamat Lengkap <span class="text-maroon" aria-hidden="true">*</span>
                                                </label>
                                                <textarea
                                                    id="alamat-lengkap"
                                                    name="alamat_lengkap"
                                                    rows="3"
                                                    required
                                                    aria-describedby="galat-alamat-lengkap"
                                                    class="mt-1.5 w-full rounded-input border border-border bg-white px-4 py-3 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                                ></textarea>
                                                <p id="galat-alamat-lengkap" data-galat-alamat="alamat_lengkap" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    <span data-teks-galat></span>
                                                </p>
                                            </div>

                                            <div>
                                                <label for="alamat-cari-lokasi" class="text-sm font-semibold text-text">
                                                    Cari lokasi (kecamatan/kelurahan) <span class="text-maroon" aria-hidden="true">*</span>
                                                </label>
                                                <div class="relative mt-1.5">
                                                    <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-text-muted" aria-hidden="true"></i>
                                                    <input
                                                        id="alamat-cari-lokasi"
                                                        type="search"
                                                        data-cari-lokasi
                                                        autocomplete="off"
                                                        placeholder="Contoh: Gubeng, Surabaya"
                                                        aria-describedby="galat-kode-lokasi"
                                                        class="h-12 min-h-[44px] w-full rounded-pill border border-border bg-white pr-4 pl-11 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                                    >
                                                </div>
                                                <p id="galat-kode-lokasi" data-galat-alamat="kode_lokasi" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    <span data-teks-galat></span>
                                                </p>
                                                <ul
                                                    data-hasil-lokasi
                                                    role="listbox"
                                                    aria-label="Hasil pencarian lokasi"
                                                    hidden
                                                    class="mt-2 max-h-56 space-y-1 overflow-y-auto rounded-input border border-border bg-white p-1"
                                                ></ul>
                                                <p data-pesan-lokasi role="status" hidden class="mt-1 text-sm text-text-muted"></p>
                                                <input type="hidden" name="kode_lokasi" data-kode-lokasi-terpilih value="">
                                                <div
                                                    data-lokasi-terpilih
                                                    hidden
                                                    class="mt-2 flex items-start gap-2 rounded-input border border-success/40 bg-success/10 p-3 text-sm text-text"
                                                >
                                                    <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-success" aria-hidden="true"></i>
                                                    <span data-label-lokasi-terpilih></span>
                                                </div>
                                            </div>

                                            <label class="flex items-start gap-3 text-sm text-text">
                                                <input
                                                    type="checkbox"
                                                    name="jadikan_utama"
                                                    value="1"
                                                    data-jadikan-utama
                                                    class="mt-1 h-4 w-4 accent-maroon"
                                                >
                                                <span>Jadikan alamat utama</span>
                                            </label>

                                            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                                                <button
                                                    type="button"
                                                    data-tutup-form-alamat
                                                    class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-border px-5 text-sm font-medium text-text transition-colors duration-200 ease-out hover:bg-blush-light"
                                                >
                                                    Batal
                                                </button>
                                                <button
                                                    type="submit"
                                                    data-simpan-alamat
                                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                                >
                                                    <span data-label-simpan-alamat>Simpan Alamat</span>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </section>

                            {{-- Layanan kurir --}}
                            <section
                                data-bagian-kurir
                                aria-labelledby="judul-bagian-kurir"
                                class="rounded-card border border-border bg-white p-4 shadow-card md:p-6"
                            >
                                <header class="flex items-center gap-2.5">
                                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-blush-light text-maroon">
                                        <i data-lucide="truck" class="h-5 w-5" aria-hidden="true"></i>
                                    </span>
                                    <h2 id="judul-bagian-kurir" class="font-heading text-2xl font-medium text-maroon">
                                        Layanan Kurir
                                    </h2>
                                </header>

                                @if (count($daftarKurir) === 0)
                                    <p class="mt-4 rounded-input border border-dashed border-border p-4 text-sm text-text-muted">
                                        Belum ada layanan kurir aktif. Checkout belum dapat dilanjutkan.
                                    </p>
                                @else
                                    <ul class="mt-4 space-y-3">
                                        @foreach ($daftarKurir as $satuKurir)
                                            <li>
                                                <label
                                                    class="flex cursor-pointer items-start gap-3 rounded-input border border-border p-4 transition-colors duration-200 ease-out hover:border-maroon/50 has-[:checked]:border-maroon has-[:checked]:bg-blush-light/40"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="courier_id"
                                                        value="{{ $satuKurir['id'] }}"
                                                        data-pilih-kurir
                                                        class="mt-1 h-4 w-4 shrink-0 accent-maroon"
                                                    >
                                                    <span class="min-w-0 flex-1 text-sm">
                                                        <span class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-text">{{ $satuKurir['nama'] }}</span>
                                                            <span class="inline-flex items-center rounded-pill bg-blush-light px-2 py-0.5 text-xs font-semibold text-maroon">
                                                                {{ $satuKurir['layanan'] }}
                                                            </span>
                                                        </span>
                                                        <span class="mt-1 block text-xs text-text-muted">
                                                            Ongkir dihitung setelah alamat dan kurir dipilih.
                                                        </span>
                                                    </span>
                                                </label>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>

                            {{-- Voucher (FR-CKOT-02, OPSIONAL) --}}
                            <section
                                data-bagian-voucher
                                aria-labelledby="judul-bagian-voucher"
                                class="rounded-card border border-border bg-white p-4 shadow-card md:p-6"
                            >
                                <header class="flex items-center gap-2.5">
                                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-blush-light text-maroon">
                                        <i data-lucide="ticket" class="h-5 w-5" aria-hidden="true"></i>
                                    </span>
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <h2 id="judul-bagian-voucher" class="font-heading text-2xl font-medium text-maroon">
                                            Kode Voucher
                                        </h2>
                                        <span class="text-xs text-text-muted">Opsional</span>
                                    </div>
                                </header>

                                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                                    <div class="min-w-0 flex-1">
                                        <label for="kode-voucher" class="sr-only">Kode Voucher</label>
                                        <input
                                            id="kode-voucher"
                                            type="text"
                                            name="kode_voucher"
                                            data-input-voucher
                                            autocomplete="off"
                                            placeholder="Masukkan kode voucher"
                                            class="h-11 min-h-[44px] w-full rounded-input border border-border bg-white px-4 text-sm text-text placeholder:text-text-muted focus:border-maroon focus:outline-none"
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        data-pakai-voucher
                                        class="inline-flex h-11 min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                    >
                                        Pakai
                                    </button>
                                </div>

                                <div data-voucher-terpakai hidden class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-input border border-success/40 bg-success/10 px-3 py-2 text-sm">
                                    <span class="inline-flex items-center gap-1.5 font-medium text-text">
                                        <i data-lucide="circle-check" class="h-4 w-4 shrink-0 text-success" aria-hidden="true"></i>
                                        <span data-voucher-kode></span>
                                    </span>
                                    <button
                                        type="button"
                                        data-hapus-voucher
                                        aria-label="Hapus voucher"
                                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-white hover:text-danger"
                                    >
                                        <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <p data-pesan-voucher hidden role="alert" class="mt-2 text-sm text-danger"></p>
                            </section>
                        </div>

                        <aside aria-label="Ringkasan pesanan" class="order-first lg:order-last lg:sticky lg:top-24">
                            <section
                                data-ringkasan-checkout
                                aria-labelledby="judul-ringkasan-checkout"
                                class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 id="judul-ringkasan-checkout" class="font-heading text-xl font-medium text-maroon">
                                        Ringkasan Pesanan
                                    </h2>
                                    @if ($isCustom)
                                        <span class="inline-flex items-center gap-1 rounded-sm bg-maroon px-2 py-1 text-xs font-semibold text-white">
                                            <i data-lucide="gift" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                            Custom
                                        </span>
                                    @endif
                                </div>

                                <ul class="mt-4 divide-y divide-border">
                                    @foreach ($items as $item)
                                        <li data-item-checkout class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                            <div class="shrink-0">
                                                @if ($item['gambar_url'])
                                                    <img
                                                        src="{{ $item['gambar_url'] }}"
                                                        alt="{{ $item['nama'] }}"
                                                        data-gambar-checkout
                                                        class="h-14 w-14 rounded-input border border-border object-cover"
                                                    >
                                                @else
                                                    {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                                                    <div
                                                        role="img"
                                                        aria-label="Gambar produk tidak tersedia"
                                                        data-gambar-kosong
                                                        class="h-14 w-14 rounded-input bg-border"
                                                    ></div>
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1 text-sm">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p class="font-semibold text-text">{{ $item['nama'] }}</p>
                                                    @if ($isCustom)
                                                        <span class="inline-flex items-center rounded-sm bg-maroon px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                                            Custom
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="mt-0.5 text-xs text-text-muted">{{ $labelVarian($item) }}</p>
                                                <p class="mt-1 text-xs text-text-muted">
                                                    {{ $item['quantity'] }} x {{ $formatRupiah($item['harga_satuan']) }}
                                                </p>
                                            </div>
                                            <div class="shrink-0 text-right text-sm font-semibold text-text">
                                                {{ $formatRupiah($item['subtotal']) }}
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>

                                <dl class="mt-4 space-y-2 border-t border-dashed border-border pt-4 text-sm">
                                    <div class="flex items-start justify-between gap-4">
                                        <dt class="text-text-muted">Subtotal</dt>
                                        <dd class="font-semibold text-text">{{ $formatRupiah($subtotalBarang) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-4">
                                        <dt class="text-text-muted">Ongkir</dt>
                                        <dd data-ongkir-nilai aria-live="polite" class="text-right text-text-muted">
                                            Dihitung setelah alamat dan kurir dipilih
                                        </dd>
                                    </div>
                                    <div data-baris-diskon hidden class="flex items-start justify-between gap-4">
                                        <dt class="text-text-muted">Diskon Voucher</dt>
                                        <dd data-diskon-nilai class="font-semibold text-success">Rp 0</dd>
                                    </div>
                                </dl>

                                <div class="mt-4 border-t border-dashed border-border pt-4">
                                    <div class="flex items-start justify-between gap-4 text-base font-semibold text-maroon">
                                        <span>Total</span>
                                        <span data-total-nilai aria-live="polite">{{ $formatRupiah($subtotalBarang) }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-text-muted">Total belum termasuk ongkir.</p>
                                </div>

                                @if ($estimasiSla)
                                    <div
                                        data-estimasi-sla
                                        class="mt-4 flex items-start gap-2 rounded-input border border-gold/50 bg-blush-light/50 p-3 text-xs text-text"
                                    >
                                        <i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                        <span>{{ $estimasiSla }}</span>
                                    </div>
                                @endif

                                <button
                                    type="button"
                                    data-buat-pesanan
                                    disabled
                                    class="mt-4 inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                >
                                    <span data-label-buat>Buat Pesanan</span>
                                    <i data-lucide="arrow-right" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                </button>

                                <div
                                    data-pesan-pesanan
                                    role="alert"
                                    hidden
                                    class="mt-3 rounded-input border border-danger/30 bg-white p-3 text-sm text-danger"
                                >
                                    <p data-teks-pesan-pesanan></p>
                                    <ul data-masalah-pesanan hidden class="mt-1 list-disc pl-4"></ul>
                                    <a
                                        data-tautan-keranjang
                                        href="{{ route('keranjang.index') }}"
                                        hidden
                                        class="mt-2 inline-flex min-h-[44px] items-center text-sm font-semibold text-maroon underline underline-offset-4 hover:text-maroon-hover"
                                    >
                                        Periksa Keranjang
                                    </a>
                                </div>

                                <p data-petunjuk-checkout class="mt-2 text-xs text-text-muted">
                                    Pilih alamat dan kurir untuk melanjutkan.
                                </p>

                                <div
                                    data-ongkir-error
                                    role="alert"
                                    hidden
                                    class="mt-3 rounded-input border border-danger/30 bg-white p-3 text-sm text-danger"
                                >
                                    <p data-pesan-ongkir>Ongkir belum dapat dihitung, silakan coba lagi</p>
                                    <button
                                        type="button"
                                        data-coba-ongkir
                                        class="mt-2 inline-flex min-h-[44px] items-center gap-1.5 rounded-pill border border-maroon px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                    >
                                        <i data-lucide="refresh-cw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Coba Lagi
                                    </button>
                                </div>
                            </section>
                        </aside>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <x-ui.toast />

    <x-storefront-footer />
@endsection
