@extends('layouts.admin')

@section('title', 'Kelola Template Desain — Nichibag.id')

@section('bagian', 'Template Desain')

@section('content')
    @php
        $galatTemplate = $errors->any();
        $templateEditAktif = old('_template_id');
        $bukaEdit = filled($templateEditAktif);
        $errorTambahTemplate = $galatTemplate && ! $bukaEdit;

        $nilaiTambah = [
            'nama' => old('nama'),
            'product_id' => old('product_id'),
            'lebar_kanvas' => old('lebar_kanvas'),
            'tinggi_kanvas' => old('tinggi_kanvas'),
            'area_x' => old('area_x'),
            'area_y' => old('area_y'),
            'area_lebar' => old('area_lebar'),
            'area_tinggi' => old('area_tinggi'),
            'is_aktif' => filter_var(old('is_aktif', '1'), FILTER_VALIDATE_BOOLEAN),
        ];
    @endphp

    <div data-halaman-template class="mx-auto max-w-6xl">
        <header>
            <a
                href="{{ route('produk.index') }}"
                class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
            >
                <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Kembali ke Daftar Produk
            </a>

            <h1 class="mt-2 font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                Kelola Template Desain
            </h1>
            <p class="mt-1 text-base text-text-muted">
                Atur gambar dasar, ukuran kanvas, dan batas area kustomisasi untuk produk custom.
            </p>
        </header>

        @if ($daftar->isEmpty())
            <div data-template-kosong>
                <x-empty-state
                    judul="Belum ada template desain"
                    pesan="Tambahkan template pertama untuk mulai mengatur kanvas produk custom."
                />
            </div>
        @else
            <div data-template-skeleton hidden>
                <x-skeleton type="tabel" :jumlah="4" label="Memuat daftar template" />
            </div>

            <div
                data-tabel-template-wrapper
                class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                <div
                    class="overflow-x-auto"
                    role="region"
                    aria-label="Tabel daftar template"
                    tabindex="0"
                >
                    <table class="w-full min-w-[860px] text-left text-sm" data-tabel-template>
                        <thead class="bg-blush-light text-maroon">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Template</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Produk Custom</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kanvas</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Area Kustomisasi</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($daftar as $item)
                                @php
                                    $bukaUbah = (string) $templateEditAktif === (string) $item->id;
                                @endphp

                                <tr data-baris-template="{{ $item->id }}">
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            <img
                                                src="{{ \App\Support\GambarPublik::url($item->file) }}"
                                                alt="Pratinjau {{ $item->nama }}"
                                                loading="lazy"
                                                class="h-12 w-12 shrink-0 rounded-input border border-border object-cover"
                                            >
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-text">{{ $item->nama }}</p>
                                                <p class="mt-0.5 truncate text-xs text-text-muted">
                                                    {{ basename($item->file) }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 text-text">
                                        {{ $item->product?->nama ?? '—' }}
                                    </td>

                                    <td class="px-4 py-4 whitespace-nowrap text-text">
                                        {{ $item->lebar_kanvas }} x {{ $item->tinggi_kanvas }} px
                                    </td>

                                    <td class="px-4 py-4 whitespace-nowrap text-text">
                                        @if ($item->area_x !== null && $item->area_y !== null && $item->area_lebar !== null && $item->area_tinggi !== null)
                                            <span>{{ $item->area_x }}, {{ $item->area_y }} ({{ $item->area_lebar }} x {{ $item->area_tinggi }})</span>
                                        @else
                                            <span class="text-text-muted">Tidak dibatasi</span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-4">
                                        @if ($item->is_aktif)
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

                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-1">
                                            <button
                                                type="button"
                                                data-template-ubah="{{ $item->id }}"
                                                aria-controls="ubah-template-{{ $item->id }}"
                                                aria-expanded="{{ $bukaUbah ? 'true' : 'false' }}"
                                                aria-label="Ubah {{ $item->nama }}"
                                                title="Ubah"
                                                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                            >
                                                <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                            </button>

                                            <form
                                                method="POST"
                                                action="{{ route('template.destroy', $item->id) }}"
                                                data-form-hapus-template
                                                data-nama-template="{{ $item->nama }}"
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
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <section class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6">
            <h2 class="font-heading text-xl font-medium text-maroon">Tambah Template Desain</h2>
            <p class="mt-1 text-sm text-text-muted">
                Unggah gambar dasar produk custom dan tentukan area yang boleh diedit User.
            </p>

            <form
                method="POST"
                action="{{ route('template.store') }}"
                enctype="multipart/form-data"
                data-form-template="tambah"
                class="mt-4 space-y-5"
            >
                @csrf

                @if ($errorTambahTemplate)
                    <x-ui.alert variant="error" message="Periksa kembali isian form." />
                @endif

                @include('admin.template._form', [
                    'mode' => 'tambah',
                    'template' => null,
                    'produkCustom' => $produkCustom,
                    'nilai' => $nilaiTambah,
                    'galatAktif' => $errorTambahTemplate,
                    'idPrefix' => 'tambah',
                ])

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-ui.button type="submit" icon="save" class="sm:w-auto" loadingLabel="Memproses...">
                        Simpan Template
                    </x-ui.button>
                </div>
            </form>
        </section>

        @foreach ($daftar as $item)
            @php
                $bukaUbah = (string) $templateEditAktif === (string) $item->id;
                $nilaiUbah = $bukaUbah
                    ? [
                        'nama' => old('nama', $item->nama),
                        'product_id' => old('product_id', $item->product_id),
                        'lebar_kanvas' => old('lebar_kanvas', $item->lebar_kanvas),
                        'tinggi_kanvas' => old('tinggi_kanvas', $item->tinggi_kanvas),
                        'area_x' => old('area_x', $item->area_x),
                        'area_y' => old('area_y', $item->area_y),
                        'area_lebar' => old('area_lebar', $item->area_lebar),
                        'area_tinggi' => old('area_tinggi', $item->area_tinggi),
                        'is_aktif' => filter_var(old('is_aktif', $item->is_aktif), FILTER_VALIDATE_BOOLEAN),
                    ]
                    : [
                        'nama' => $item->nama,
                        'product_id' => $item->product_id,
                        'lebar_kanvas' => $item->lebar_kanvas,
                        'tinggi_kanvas' => $item->tinggi_kanvas,
                        'area_x' => $item->area_x,
                        'area_y' => $item->area_y,
                        'area_lebar' => $item->area_lebar,
                        'area_tinggi' => $item->area_tinggi,
                        'is_aktif' => $item->is_aktif,
                    ];
            @endphp

            <form
                method="POST"
                action="{{ route('template.update', $item->id) }}"
                id="ubah-template-{{ $item->id }}"
                data-form-ubah-template="{{ $item->id }}"
                data-terbuka="{{ $bukaUbah ? 'true' : 'false' }}"
                enctype="multipart/form-data"
                @if (! $bukaUbah) hidden @endif
                class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_template_id" value="{{ $item->id }}">

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-heading text-xl font-medium text-maroon">
                            Ubah Template: {{ $item->nama }}
                        </h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Perubahan template tidak mengubah desain User yang sudah dibuat dengan template lama.
                        </p>
                    </div>

                    <button
                        type="button"
                        data-tutup-ubah-template="{{ $item->id }}"
                        aria-label="Tutup form ubah {{ $item->nama }}"
                        class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                    >
                        <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="mt-4 space-y-5">
                    @if ($bukaUbah && $galatTemplate)
                        <x-ui.alert variant="error" message="Periksa kembali isian form." />
                    @endif

                    @include('admin.template._form', [
                        'mode' => 'ubah',
                        'template' => $item,
                        'produkCustom' => $produkCustom,
                        'nilai' => $nilaiUbah,
                        'galatAktif' => $bukaUbah && $galatTemplate,
                        'idPrefix' => 'ubah-'.$item->id,
                    ])
                </div>

                <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        data-tutup-ubah-template="{{ $item->id }}"
                        class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted"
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
        @endforeach

        <dialog
            data-dialog-hapus-template
            aria-labelledby="judul-hapus-template"
            aria-describedby="deskripsi-hapus-template"
            class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card border border-border bg-white p-6 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 id="judul-hapus-template" class="font-heading text-2xl font-medium text-maroon">
                    Hapus template ini?
                </h2>
                <button
                    type="button"
                    data-tutup-dialog-hapus-template
                    aria-label="Tutup dialog"
                    class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                >
                    <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>

            <p id="deskripsi-hapus-template" class="mt-2 text-sm text-text-muted">
                Template <span data-nama-template-hapus class="font-semibold text-text"></span> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan. Template yang masih dipakai desain tidak dapat dihapus.
            </p>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    data-batal-hapus-template
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Batal
                </button>
                <button
                    type="button"
                    data-konfirmasi-hapus-template
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill bg-danger px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-danger/90"
                >
                    Ya, Hapus Template
                </button>
            </div>
        </dialog>
    </div>
@endsection
