@extends('layouts.admin')

@section('title', ($produk ? 'Ubah Produk' : 'Tambah Produk').' — Nichibag.id')

@section('bagian', $produk ? 'Ubah Produk' : 'Tambah Produk')

@php
    $modeUbah = $produk !== null;
    $tipeTerpilih = old('tipe', $produk?->tipe ?? 'jadi');
    $aktifTerpilih = filter_var(
        old('is_aktif', $produk?->is_aktif ?? ($tipeTerpilih === 'jadi')),
        FILTER_VALIDATE_BOOLEAN,
    );
    $templateAktif = $produk?->templates?->firstWhere('is_aktif', true);
    $opsiKategori = $kategori->pluck('nama', 'id')->all();
    $pesanGambar = null;

    foreach ($errors->getBag('default')->getMessages() as $kunci => $pesan) {
        if ($kunci === 'gambar' || str_starts_with($kunci, 'gambar.')) {
            $pesanGambar = $pesan[0] ?? null;
            break;
        }
    }
@endphp

@section('content')
    <div data-halaman-form-produk class="mx-auto max-w-4xl">
        <a
            href="{{ route('produk.index') }}"
            class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            Kembali ke Daftar Produk
        </a>

        <header class="mt-2">
            <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                {{ $modeUbah ? 'Ubah Produk' : 'Tambah Produk' }}
            </h1>
            <p class="mt-1 text-base text-text-muted">
                {{ $modeUbah
                    ? 'Perbarui informasi produk, gambar, dan pengaturan custom.'
                    : 'Lengkapi informasi produk baru untuk katalog toko.' }}
            </p>
        </header>

        <form
            method="POST"
            action="{{ $modeUbah ? route('produk.update', $produk->id) : route('produk.store') }}"
            enctype="multipart/form-data"
            data-form-produk
            class="mt-6 space-y-6"
        >
            @csrf
            @if ($modeUbah)
                @method('PUT')
            @endif

            <p class="text-sm text-text-muted">* wajib diisi</p>

            @if ($errors->any())
                <x-ui.alert variant="error" message="Periksa kembali isian form." />
            @endif

            <section class="rounded-card border border-border bg-white p-5 shadow-card md:p-6">
                <h2 class="font-heading text-xl font-medium text-maroon">Informasi Produk</h2>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <x-ui.input
                            label="Nama Produk"
                            name="nama"
                            :value="old('nama', $produk?->nama)"
                            :error="$errors->first('nama')"
                            maxlength="255"
                            required
                        />
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.textarea
                            label="Deskripsi"
                            name="deskripsi"
                            :value="old('deskripsi', $produk?->deskripsi)"
                            :error="$errors->first('deskripsi')"
                            rows="4"
                            required
                        />
                    </div>

                    <x-ui.select
                        label="Kategori"
                        name="category_id"
                        :options="$opsiKategori"
                        :selected="old('category_id', $produk?->category_id)"
                        :error="$errors->first('category_id')"
                        placeholder="Pilih kategori"
                        required
                    />

                    <x-ui.select
                        label="Jenis"
                        name="tipe"
                        :options="['jadi' => 'Produk Jadi', 'custom' => 'Custom']"
                        :selected="$tipeTerpilih"
                        :error="$errors->first('tipe')"
                        required
                    />

                    <x-ui.input
                        label="Harga Dasar (Rp)"
                        name="harga_dasar"
                        type="number"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        :value="old('harga_dasar', $produk?->harga_dasar)"
                        :error="$errors->first('harga_dasar')"
                        hint="Harga varian dapat diatur di bagian varian."
                        required
                    />

                    <div class="md:col-span-2">
                        <label
                            for="is_aktif"
                            class="flex items-start gap-3 rounded-input border border-border p-4"
                        >
                            <input type="hidden" name="is_aktif" value="0">
                            <input
                                id="is_aktif"
                                name="is_aktif"
                                type="checkbox"
                                value="1"
                                @checked($aktifTerpilih)
                                @if ($errors->has('is_aktif')) aria-invalid="true" aria-describedby="is_aktif-error" @endif
                                class="mt-0.5 h-5 w-5 rounded border-border text-maroon focus:ring-maroon"
                            >
                            <span>
                                <span class="block text-sm font-semibold text-text">
                                    Tampilkan di katalog (Aktif)
                                </span>
                                <span id="is_aktif-hint" class="mt-1 block text-sm text-text-muted">
                                    Produk nonaktif tidak muncul di katalog.
                                </span>
                            </span>
                        </label>

                        <p
                            id="is_aktif-error"
                            data-field-error="is_aktif"
                            @if (! $errors->has('is_aktif')) hidden @endif
                            class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-field-error-message>{{ $errors->first('is_aktif') }}</span>
                        </p>
                    </div>
                </div>
            </section>

            <section class="rounded-card border border-border bg-white p-5 shadow-card md:p-6">
                <h2 class="font-heading text-xl font-medium text-maroon">Gambar Produk</h2>
                <p class="mt-1 text-sm text-text-muted">
                    Format JPG atau PNG, maksimal 2 MB per gambar. Gambar pertama menjadi foto utama, sisanya galeri.
                </p>

                @if ($produk?->gambar)
                    <div class="mt-4">
                        <p class="text-sm font-medium text-text">Foto utama saat ini</p>
                        <img
                            src="{{ \App\Support\GambarPublik::url($produk->gambar) }}"
                            alt="Foto utama {{ $produk->nama }}"
                            class="mt-2 h-32 w-32 rounded-input border border-border object-cover"
                        >
                    </div>
                @endif

                <div class="mt-4">
                    <label for="gambar" class="mb-1.5 block text-sm font-medium text-text">
                        Unggah Gambar
                    </label>
                    <label
                        for="gambar"
                        class="flex min-h-[48px] cursor-pointer items-center gap-3 rounded-input border border-dashed border-border bg-blush-light px-4 py-3 text-base text-text transition-colors duration-200 ease-out hover:border-maroon"
                    >
                        <i data-lucide="upload" class="h-5 w-5 shrink-0 text-maroon" aria-hidden="true"></i>
                        <span data-nama-gambar class="min-w-0 flex-1 truncate text-sm text-text-muted">
                            Pilih berkas JPG/PNG
                        </span>
                    </label>
                    <input
                        id="gambar"
                        name="gambar[]"
                        type="file"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        multiple
                        data-input-gambar
                        @if ($pesanGambar) aria-invalid="true" aria-describedby="gambar-error" @endif
                        class="sr-only"
                    >

                    <p
                        id="gambar-error"
                        data-field-error="gambar"
                        @if (! $pesanGambar) hidden @endif
                        class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
                    >
                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span data-field-error-message>{{ $pesanGambar }}</span>
                    </p>
                </div>
            </section>

            <section
                data-custom-fields
                @if ($tipeTerpilih !== 'custom') hidden aria-hidden="true" @endif
                class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
            >
                <h2 class="font-heading text-xl font-medium text-maroon">Pengaturan Produk Custom</h2>
                <p class="mt-1 text-sm text-text-muted">
                    Produk custom membutuhkan estimasi waktu produksi dan template desain sebelum dapat diaktifkan.
                </p>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <x-ui.input
                        label="Estimasi Waktu Produksi (SLA)"
                        name="sla_hari"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        :value="old('sla_hari', $produk?->sla_hari)"
                        :error="$errors->first('sla_hari')"
                        hint="Isi dalam hari kerja, minimal 1."
                        :required="$tipeTerpilih === 'custom'"
                    />

                    <div class="rounded-input border border-border bg-blush-light p-4">
                        <p class="text-sm font-semibold text-maroon">Template Desain</p>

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
                            class="mt-3 inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon underline underline-offset-4 hover:text-maroon-hover"
                        >
                            <i data-lucide="layout-template" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Kelola Template Desain
                        </a>
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a
                    href="{{ route('produk.index') }}"
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Batal
                </a>

                <x-ui.button type="submit" icon="save" class="sm:w-auto" loadingLabel="Memproses...">
                    {{ $modeUbah ? 'Simpan Perubahan' : 'Simpan Produk' }}
                </x-ui.button>
            </div>
        </form>

        @if ($modeUbah)
            @include('admin.produk.varian', ['produk' => $produk])
        @else
            <section
                data-bagian-varian
                class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
            >
                <h2 class="font-heading text-xl font-medium text-maroon">Varian Produk</h2>
                <p class="mt-1 text-sm text-text-muted">
                    Simpan produk terlebih dahulu untuk menambahkan varian.
                </p>
            </section>
        @endif
    </div>
@endsection
