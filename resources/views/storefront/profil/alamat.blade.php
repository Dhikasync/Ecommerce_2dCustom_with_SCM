@extends('layouts.storefront')

@section('title', 'Daftar Alamat — Nichibag.id')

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
            $jumlahAlamat = count($alamat);
        @endphp

        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10">
            <div
                data-halaman-alamat
                data-url-login="{{ route('login') }}"
                data-url-store="{{ route('alamat.store') }}"
                data-url-lokasi="{{ route('lokasi.cari') }}"
            >
                {{-- CMP-11: skeleton tersembunyi, ditampilkan saat halaman daftar alamat dimuat ulang. --}}
                <div data-alamat-skeleton hidden>
                    <x-skeleton type="alamat" />
                </div>

                <div data-alamat-konten>
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Beranda
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li>
                                <a href="{{ route('profil.tampil') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Profil Saya
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                                Daftar Alamat
                            </li>
                        </ol>
                    </nav>

                    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                                Daftar Alamat
                            </h1>
                            <p class="mt-2 max-w-xl text-base text-text-muted">
                                Kelola alamat pengiriman yang tersimpan di akun Anda.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tambah-alamat
                            data-varian="primary"
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                        >
                            <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Tambah Alamat Baru
                        </button>
                    </header>

                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">
                        <aside aria-label="Menu profil" class="min-w-0">
                            @include('storefront.profil._navigasi', ['aktif' => 'alamat'])
                        </aside>

                        <div class="min-w-0 space-y-4">
                            @if ($jumlahAlamat === 0)
                                <div data-alamat-kosong>
                                    <x-empty-state
                                        judul="Belum ada alamat"
                                        pesan="Tambahkan alamat pengiriman pertama Anda agar pesanan dapat dikirim."
                                    />
                                </div>
                            @else
                                @foreach ($alamat as $item)
                                    <article
                                        data-kartu-alamat
                                        data-id="{{ $item['id'] }}"
                                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                    >
                                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h2 class="font-heading text-xl font-medium text-maroon">
                                                        {{ $item['nama_penerima'] }}
                                                    </h2>
                                                    @if ($item['is_utama'])
                                                        <span
                                                            data-badge-utama
                                                            class="inline-flex items-center rounded-pill bg-blush-light px-3 py-1 text-xs font-semibold text-maroon"
                                                        >
                                                            Utama
                                                        </span>
                                                    @endif
                                                </div>

                                                <p class="mt-1 text-sm font-medium text-text">
                                                    {{ $item['no_hp'] }}
                                                </p>

                                                <p class="mt-3 text-base text-text">
                                                    {{ $item['alamat_lengkap'] }}
                                                </p>

                                                <p class="mt-1 flex items-start gap-2 text-sm text-text-muted">
                                                    <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-maroon" aria-hidden="true"></i>
                                                    <span>{{ $item['label_lokasi'] }}</span>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="mt-5 flex flex-wrap gap-2 border-t border-border pt-4">
                                            @if (! $item['is_utama'])
                                                <button
                                                    type="button"
                                                    data-jadikan-utama
                                                    data-url="{{ route('alamat.utama', $item['id']) }}"
                                                    data-varian="secondary"
                                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    <i data-lucide="star" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Jadikan Alamat Utama
                                                </button>
                                            @endif

                                            <button
                                                type="button"
                                                data-ubah-alamat
                                                data-url="{{ route('alamat.update', $item['id']) }}"
                                                data-nama-penerima="{{ $item['nama_penerima'] }}"
                                                data-no-hp="{{ $item['no_hp'] }}"
                                                data-alamat-lengkap="{{ $item['alamat_lengkap'] }}"
                                                data-kode-lokasi="{{ $item['kode_lokasi'] }}"
                                                data-label-lokasi="{{ $item['label_lokasi'] }}"
                                                data-varian="secondary"
                                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill border border-maroon px-5 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                Ubah
                                            </button>

                                            @if ($jumlahAlamat > 1)
                                                <button
                                                    type="button"
                                                    data-hapus-alamat
                                                    data-url="{{ route('alamat.destroy', $item['id']) }}"
                                                    data-nama="{{ $item['nama_penerima'] }}"
                                                    data-varian="destructive"
                                                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-danger px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>

                {{-- CMP-09/CMP-02: modal tambah & ubah alamat dengan autocomplete lokasi. --}}
                <dialog
                    data-dialog-alamat
                    aria-labelledby="judul-form-alamat"
                    class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card bg-white p-0 text-text shadow-card backdrop:bg-maroon/40"
                >
                    <form data-form-alamat novalidate class="max-h-[90vh] overflow-y-auto p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 id="judul-form-alamat" data-judul-form-alamat class="font-heading text-[28px] leading-tight font-medium text-maroon">
                                    Tambah Alamat Baru
                                </h2>
                                <p class="mt-1 text-xs text-text-muted">* wajib diisi</p>
                            </div>
                            <button
                                type="button"
                                data-tutup-form-alamat
                                aria-label="Tutup form alamat"
                                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div
                            data-pesan-form-alamat
                            role="alert"
                            hidden
                            class="mt-4 rounded-input border border-danger/30 bg-white p-3 text-sm text-danger"
                        ></div>

                        <div class="mt-4 space-y-4">
                            <div>
                                <label for="profil-alamat-nama-penerima" class="text-sm font-semibold text-text">
                                    Nama Penerima <span class="text-maroon" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="profil-alamat-nama-penerima"
                                    name="nama_penerima"
                                    type="text"
                                    required
                                    maxlength="255"
                                    autocomplete="name"
                                    aria-describedby="profil-galat-nama-penerima"
                                    class="mt-1.5 h-12 min-h-[44px] w-full rounded-input border border-border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                >
                                <p id="profil-galat-nama-penerima" data-galat-alamat="nama_penerima" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat></span>
                                </p>
                            </div>

                            <div>
                                <label for="profil-alamat-no-hp" class="text-sm font-semibold text-text">
                                    Nomor Telepon <span class="text-maroon" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="profil-alamat-no-hp"
                                    name="no_hp"
                                    type="tel"
                                    required
                                    autocomplete="tel"
                                    placeholder="+628123456789"
                                    aria-describedby="profil-galat-no-hp"
                                    class="mt-1.5 h-12 min-h-[44px] w-full rounded-input border border-border bg-white px-4 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                >
                                <p id="profil-galat-no-hp" data-galat-alamat="no_hp" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat></span>
                                </p>
                            </div>

                            <div>
                                <label for="profil-alamat-lengkap" class="text-sm font-semibold text-text">
                                    Alamat Lengkap <span class="text-maroon" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="profil-alamat-lengkap"
                                    name="alamat_lengkap"
                                    rows="3"
                                    required
                                    aria-describedby="profil-galat-alamat-lengkap"
                                    class="mt-1.5 w-full rounded-input border border-border bg-white px-4 py-3 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                ></textarea>
                                <p id="profil-galat-alamat-lengkap" data-galat-alamat="alamat_lengkap" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
                                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    <span data-teks-galat></span>
                                </p>
                            </div>

                            <div>
                                <label for="profil-alamat-cari-lokasi" class="text-sm font-semibold text-text">
                                    Cari lokasi (kecamatan/kelurahan) <span class="text-maroon" aria-hidden="true">*</span>
                                </label>
                                <div class="relative mt-1.5">
                                    <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-text-muted" aria-hidden="true"></i>
                                    <input
                                        id="profil-alamat-cari-lokasi"
                                        type="search"
                                        data-cari-lokasi
                                        autocomplete="off"
                                        placeholder="Contoh: Gubeng, Surabaya"
                                        aria-describedby="profil-galat-kode-lokasi"
                                        class="h-12 min-h-[44px] w-full rounded-pill border border-border bg-white pr-4 pl-11 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30"
                                    >
                                </div>
                                <p id="profil-galat-kode-lokasi" data-galat-alamat="kode_lokasi" role="alert" hidden class="mt-1 flex items-center gap-1.5 text-sm text-danger">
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
                        </div>

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-tutup-form-alamat
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                data-simpan-alamat
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span data-label-simpan-alamat>Simpan Alamat</span>
                            </button>
                        </div>
                    </form>
                </dialog>

                {{-- CMP-09: modal konfirmasi hapus alamat. --}}
                <dialog
                    data-dialog-hapus-alamat
                    aria-labelledby="judul-hapus-alamat"
                    class="m-auto w-[calc(100%-2rem)] max-w-[480px] rounded-card bg-white p-0 text-text shadow-card backdrop:bg-maroon/40"
                >
                    <form data-form-hapus-alamat novalidate class="p-6">
                        <div class="flex items-start justify-between gap-4">
                            <h2 id="judul-hapus-alamat" class="font-heading text-[28px] leading-tight font-medium text-maroon">
                                Hapus Alamat?
                            </h2>
                            <button
                                type="button"
                                data-tutup-hapus-alamat
                                aria-label="Tutup"
                                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                        </div>

                        <p class="mt-2 text-sm text-text-muted">
                            Alamat atas nama
                            <span data-nama-hapus-alamat class="font-semibold text-text"></span>
                            akan dihapus permanen dan tidak dapat dikembalikan.
                        </p>

                        <p
                            data-error-hapus-alamat
                            role="alert"
                            hidden
                            class="mt-4 flex items-start gap-2 rounded-input border border-danger/30 bg-danger/5 p-3 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-error-hapus-alamat></span>
                        </p>

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-batal-hapus-alamat
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                data-konfirmasi-hapus-alamat
                                data-varian="destructive"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-danger px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span data-label-hapus-alamat>Ya, Hapus</span>
                            </button>
                        </div>
                    </form>
                </dialog>
            </div>
        </div>
    </main>

    <x-ui.toast />

    <x-storefront-footer />
@endsection
