@extends('layouts.admin')

@section('title', 'Kelola Produk & Varian — Nichibag.id')

@section('bagian', 'Produk & Varian')

@section('content')
    @php
        $galatKategori = $errors->has('nama') || $errors->has('deskripsi');
        $kategoriEditAktif = old('_kategori_id');
        $bukaKategori = $galatKategori;
        $errorTambahKategori = $galatKategori && blank($kategoriEditAktif);
    @endphp

    <div data-halaman-produk>
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Kelola Produk & Varian
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    Katalog operasional produk jadi dan custom.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <button
                    type="button"
                    data-kategori-buka
                    class="inline-flex h-12 min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    <i data-lucide="layers" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Kelola Kategori
                </button>

                <a
                    href="{{ route('produk.create') }}"
                    class="inline-flex h-12 min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                >
                    <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Tambah Produk
                </a>
            </div>
        </header>

        @if ($daftar->isEmpty())
            <x-empty-state
                judul="Belum ada produk"
                pesan="Tambahkan produk pertama untuk mulai mengisi katalog."
            >
                <a
                    href="{{ route('produk.create') }}"
                    class="mt-6 inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                >
                    <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Tambah Produk
                </a>
            </x-empty-state>
        @else
            <div data-produk-skeleton hidden>
                <x-skeleton type="tabel" label="Memuat daftar produk" />
            </div>

            <div data-tabel-produk-wrapper class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card">
                <div
                    class="overflow-x-auto"
                    role="region"
                    aria-label="Tabel daftar produk"
                    tabindex="0"
                >
                    <table class="w-full min-w-[760px] text-left text-sm" data-tabel-produk>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kategori</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Jenis</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Harga</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Stok Tersedia</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                <tr data-baris-produk="{{ $item['id'] }}" class="bg-white align-middle">
                                    <td class="px-4 py-3 font-medium text-text">
                                        {{ $item['nama'] }}
                                    </td>
                                    <td class="px-4 py-3 text-text-muted">
                                        {{ $item['kategori'] }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1.5 text-text">
                                            <i
                                                data-lucide="{{ $item['tipe'] === 'custom' ? 'gift' : 'package' }}"
                                                class="h-4 w-4 shrink-0 text-maroon"
                                                aria-hidden="true"
                                            ></i>
                                            {{ $item['tipe'] === 'custom' ? 'Custom' : 'Produk Jadi' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-text">
                                        {{ $item['harga_teks'] }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-text">
                                        {{ $item['stok_tersedia'] }} pcs
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($item['is_aktif'])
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
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-1">
                                            <a
                                                href="{{ route('produk.show', $item['id']) }}"
                                                aria-label="Lihat {{ $item['nama'] }}"
                                                title="Lihat"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                            >
                                                <i data-lucide="eye" class="h-5 w-5" aria-hidden="true"></i>
                                            </a>

                                            <a
                                                href="{{ route('produk.edit', $item['id']) }}"
                                                aria-label="Ubah {{ $item['nama'] }}"
                                                title="Ubah"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                            >
                                                <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                            </a>

                                            <form
                                                method="POST"
                                                action="{{ route('produk.destroy', $item['id']) }}"
                                                data-form-hapus-produk
                                                data-nama-produk="{{ $item['nama'] }}"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    aria-label="Hapus {{ $item['nama'] }}"
                                                    title="Hapus"
                                                    class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-danger transition-colors duration-200 ease-out hover:bg-danger/10"
                                                >
                                                    <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <dialog
            data-dialog-kategori
            @if ($bukaKategori) data-buka-awal="true" @endif
            aria-labelledby="judul-kategori"
            class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card border border-border bg-white p-6 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="judul-kategori" class="font-heading text-2xl font-medium text-maroon">
                        Kelola Kategori
                    </h2>
                    <p class="mt-1 text-sm text-text-muted">
                        Kelompokkan produk agar lebih mudah ditemukan di katalog.
                    </p>
                </div>

                <button
                    type="button"
                    data-tutup-dialog-kategori
                    aria-label="Tutup dialog"
                    class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                >
                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>

            <div data-daftar-kategori class="mt-4 max-h-[50vh] overflow-y-auto">
                @if ($kategori->isEmpty())
                    <div
                        data-kategori-kosong
                        class="flex flex-col items-center gap-2 rounded-input border border-dashed border-border bg-blush-light p-6 text-center"
                    >
                        <i data-lucide="layers" class="h-6 w-6 text-text-muted" aria-hidden="true"></i>
                        <p class="font-heading text-xl font-medium text-maroon">Belum ada kategori</p>
                        <p class="text-sm text-text-muted">
                            Tambahkan kategori pertama untuk mulai mengelompokkan produk.
                        </p>
                    </div>
                @else
                    <ul class="divide-y divide-border rounded-input border border-border bg-white">
                        @foreach ($kategori as $item)
                            @php
                                $bukaUbah = (string) $kategoriEditAktif === (string) $item->id;
                                $galatNamaUbah = $bukaUbah ? $errors->first('nama') : null;
                                $galatDeskripsiUbah = $bukaUbah ? $errors->first('deskripsi') : null;
                                $nilaiNamaUbah = $bukaUbah ? old('nama', $item->nama) : $item->nama;
                                $nilaiDeskripsiUbah = $bukaUbah ? old('deskripsi', $item->deskripsi) : $item->deskripsi;
                            @endphp

                            <li data-baris-kategori="{{ $item->id }}" class="p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-medium text-text">{{ $item->nama }}</p>
                                        <p class="mt-0.5 text-sm text-text-muted">{{ $item->deskripsi ?: '—' }}</p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <button
                                            type="button"
                                            data-kategori-ubah="{{ $item->id }}"
                                            aria-controls="ubah-kategori-{{ $item->id }}"
                                            aria-expanded="{{ $bukaUbah ? 'true' : 'false' }}"
                                            aria-label="Ubah {{ $item->nama }}"
                                            title="Ubah"
                                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                        >
                                            <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('kategori.destroy', $item->id) }}"
                                            data-form-hapus-kategori
                                            data-nama-kategori="{{ $item->nama }}"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                aria-label="Hapus {{ $item->nama }}"
                                                title="Hapus"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-danger transition-colors duration-200 ease-out hover:bg-danger/10"
                                            >
                                                <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <form
                                    method="POST"
                                    action="{{ route('kategori.update', $item->id) }}"
                                    id="ubah-kategori-{{ $item->id }}"
                                    data-form-ubah-kategori="{{ $item->id }}"
                                    data-terbuka="{{ $bukaUbah ? 'true' : 'false' }}"
                                    @if (! $bukaUbah) hidden @endif
                                    class="mt-3 space-y-3 rounded-input border border-border bg-blush-light p-3"
                                >
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_kategori_id" value="{{ $item->id }}">

                                    <x-ui.input
                                        label="Nama Kategori"
                                        name="nama"
                                        id="kategori-nama-ubah-{{ $item->id }}"
                                        :value="$nilaiNamaUbah"
                                        :error="$galatNamaUbah"
                                        maxlength="255"
                                        required
                                    />

                                    <div class="w-full">
                                        <label
                                            for="kategori-deskripsi-ubah-{{ $item->id }}"
                                            class="mb-1.5 block text-sm font-medium text-text"
                                        >
                                            Deskripsi (opsional)
                                        </label>
                                        <textarea
                                            id="kategori-deskripsi-ubah-{{ $item->id }}"
                                            name="deskripsi"
                                            rows="2"
                                            @if ($galatDeskripsiUbah) aria-invalid="true" aria-describedby="kategori-deskripsi-ubah-{{ $item->id }}-error" @endif
                                            class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon {{ $galatDeskripsiUbah ? 'border-danger' : 'border-border' }}"
                                        >{{ $nilaiDeskripsiUbah }}</textarea>
                                        <p
                                            id="kategori-deskripsi-ubah-{{ $item->id }}-error"
                                            data-field-error="deskripsi"
                                            @if (! $galatDeskripsiUbah) hidden @endif
                                            class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
                                        >
                                            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                                            <span data-field-error-message>{{ $galatDeskripsiUbah }}</span>
                                        </p>
                                    </div>

                                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                        <button
                                            type="button"
                                            data-tutup-ubah-kategori="{{ $item->id }}"
                                            class="inline-flex h-11 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="submit"
                                            class="inline-flex h-11 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-sm font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
                                        >
                                            <span data-button-idle class="inline-flex items-center justify-center gap-2">
                                                <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                <span data-button-label>Simpan Perubahan</span>
                                            </span>
                                            <span data-button-loading hidden class="inline-flex items-center justify-center gap-2">
                                                <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
                                                Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <form
                method="POST"
                action="{{ route('kategori.store') }}"
                data-form-kategori="tambah"
                class="mt-5 rounded-input border border-border bg-blush-light p-4"
            >
                @csrf
                <h3 class="font-heading text-lg font-medium text-maroon">Tambah Kategori</h3>
                <p class="mt-1 text-sm text-text-muted">
                    Kategori baru langsung tersedia saat menambah atau mengubah produk.
                </p>

                <div class="mt-4 space-y-3">
                    <x-ui.input
                        label="Nama Kategori"
                        name="nama"
                        id="kategori-nama-tambah"
                        :value="$errorTambahKategori ? old('nama') : null"
                        :error="$errorTambahKategori ? $errors->first('nama') : null"
                        maxlength="255"
                        required
                    />

                    <div class="w-full">
                        <label
                            for="kategori-deskripsi-tambah"
                            class="mb-1.5 block text-sm font-medium text-text"
                        >
                            Deskripsi (opsional)
                        </label>
                        <textarea
                            id="kategori-deskripsi-tambah"
                            name="deskripsi"
                            rows="2"
                            @if ($errorTambahKategori && $errors->has('deskripsi')) aria-invalid="true" aria-describedby="kategori-deskripsi-tambah-error" @endif
                            class="w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon {{ $errorTambahKategori && $errors->has('deskripsi') ? 'border-danger' : 'border-border' }}"
                        >{{ $errorTambahKategori ? old('deskripsi') : '' }}</textarea>
                        <p
                            id="kategori-deskripsi-tambah-error"
                            data-field-error="deskripsi"
                            @if (! ($errorTambahKategori && $errors->has('deskripsi'))) hidden @endif
                            class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-field-error-message>{{ $errorTambahKategori ? $errors->first('deskripsi') : '' }}</span>
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        data-tutup-dialog-kategori
                        class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        Batal
                    </button>
                    <x-ui.button type="submit" icon="save" class="sm:w-auto" loadingLabel="Memproses...">
                        Simpan Kategori
                    </x-ui.button>
                </div>
            </form>
        </dialog>

        <dialog
            data-dialog-hapus-kategori
            aria-labelledby="judul-hapus-kategori"
            aria-describedby="deskripsi-hapus-kategori"
            class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card border border-border bg-white p-6 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 id="judul-hapus-kategori" class="font-heading text-2xl font-medium text-maroon">
                    Hapus kategori ini?
                </h2>
                <button
                    type="button"
                    data-tutup-dialog-hapus-kategori
                    aria-label="Tutup dialog"
                    class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                >
                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>

            <p id="deskripsi-hapus-kategori" class="mt-2 text-sm text-text-muted">
                Kategori <span data-nama-kategori-hapus class="font-semibold text-text"></span> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
            </p>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    data-batal-hapus-kategori
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Batal
                </button>
                <button
                    type="button"
                    data-konfirmasi-hapus-kategori
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill bg-danger px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-danger/90"
                >
                    Ya, Hapus Kategori
                </button>
            </div>
        </dialog>

        <dialog
            data-dialog-hapus-produk
            aria-labelledby="judul-hapus-produk"
            aria-describedby="deskripsi-hapus-produk"
            class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card border border-border bg-white p-6 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 id="judul-hapus-produk" class="font-heading text-2xl font-medium text-maroon">
                    Hapus produk ini?
                </h2>
                <button
                    type="button"
                    data-tutup-dialog-hapus-produk
                    aria-label="Tutup dialog"
                    class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                >
                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>

            <p id="deskripsi-hapus-produk" class="mt-2 text-sm text-text-muted">
                Produk <span data-nama-produk-hapus class="font-semibold text-text"></span> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan. Produk yang masih berstok atau memiliki pesanan aktif tidak dapat dihapus.
            </p>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    data-batal-hapus-produk
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Batal
                </button>
                <button
                    type="button"
                    data-konfirmasi-hapus-produk
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill bg-danger px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-danger/90"
                >
                    Ya, Hapus Produk
                </button>
            </div>
        </dialog>
    </div>
@endsection
