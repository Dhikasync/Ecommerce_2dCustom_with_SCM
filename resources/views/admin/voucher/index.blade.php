@extends('layouts.admin')

@section('title', 'Kelola Voucher — Nichibag.id')

@section('bagian', 'Voucher')

@section('content')
    @php
        $galatAda = $errors->any();
        $ubahIdDariOld = old('_voucher_id');
        $bukaUbahId = filled($ubahIdDariOld) ? (string) $ubahIdDariOld : null;
        $galatTambah = $galatAda && $bukaUbahId === null;
        $galatUbah = $galatAda && $bukaUbahId !== null;

        $rupiah = fn (int|string|null $angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');
        $tanggalTampil = fn (?string $iso) => filled($iso) ? \Illuminate\Support\Carbon::parse($iso)->format('d/m/Y') : '';

        $nilaiTambah = [
            'kode' => $galatTambah ? old('kode') : '',
            'jenis_potongan' => $galatTambah ? old('jenis_potongan', 'nominal') : 'nominal',
            'nilai_potongan' => $galatTambah ? old('nilai_potongan') : '',
            'batas_maksimal_potongan' => $galatTambah ? old('batas_maksimal_potongan') : '',
            'minimal_belanja' => $galatTambah ? old('minimal_belanja') : '',
            'tanggal_mulai' => $galatTambah ? old('tanggal_mulai') : '',
            'tanggal_berakhir' => $galatTambah ? old('tanggal_berakhir') : '',
            'kuota_total' => $galatTambah ? old('kuota_total') : '',
            'batas_pemakaian_per_user' => $galatTambah ? old('batas_pemakaian_per_user') : '',
        ];

        $kolomForm = [
            'kode',
            'jenis_potongan',
            'nilai_potongan',
            'batas_maksimal_potongan',
            'minimal_belanja',
            'tanggal_mulai',
            'tanggal_berakhir',
            'kuota_total',
            'batas_pemakaian_per_user',
        ];
    @endphp

    <div
        data-halaman-voucher
        data-url-login="{{ route('login') }}"
        class="mx-auto max-w-7xl"
    >
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    Kelola Voucher
                </h1>
                <p class="mt-1 text-base text-text-muted">
                    Buat, ubah, nonaktifkan, dan pantau pemakaian voucher diskon pesanan.
                </p>
            </div>

            <a
                href="#tambah-voucher"
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
            >
                <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Tambah Voucher
            </a>
        </header>

        <section aria-labelledby="judul-daftar-voucher" class="mt-8">
            <h2 id="judul-daftar-voucher" class="font-heading text-2xl font-medium text-maroon">
                Daftar Voucher
            </h2>

            @if ($daftar === [])
                <div data-voucher-kosong>
                    <x-empty-state
                        judul="Belum ada voucher"
                        pesan="Buat voucher pertama untuk memberi potongan pada pesanan pelanggan."
                    >
                        <a
                            href="#tambah-voucher"
                            class="mt-6 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
                        >
                            <i data-lucide="plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Tambah Voucher
                        </a>
                    </x-empty-state>
                </div>
            @else
                {{-- CMP-11: skeleton tabel CMP-14 saat halaman dimuat ulang setelah aksi voucher. --}}
                <div data-voucher-skeleton hidden>
                    <x-skeleton type="tabel" :jumlah="4" label="Memuat daftar voucher" />
                </div>

                <div
                    id="daftar-voucher"
                    data-tabel-voucher-wrapper
                    class="mt-4 overflow-hidden rounded-card border border-border bg-white shadow-card"
                >
                    <div
                        class="relative overflow-x-auto"
                        role="region"
                        aria-label="Tabel daftar voucher"
                        tabindex="0"
                    >
                        <table class="w-full min-w-[920px] text-left text-sm" data-tabel-voucher>
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Kode</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Tipe</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Syarat</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Periode</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Kuota</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($daftar as $item)
                                    @php
                                        $aktif = (bool) $item['is_aktif'];
                                        $persen = $item['jenis_potongan'] === 'persentase';
                                        $nilaiTeks = $persen
                                            ? 'Potongan '.$item['nilai_potongan'].'%'.($item['batas_maksimal_potongan'] ? ' (maks. '.$rupiah($item['batas_maksimal_potongan']).')' : '')
                                            : 'Potongan '.$rupiah($item['nilai_potongan']);
                                        $syaratTeks = 'Min. belanja '.$rupiah($item['minimal_belanja']).' · Maks. '.$item['batas_pemakaian_per_user'].'× per User';
                                        $periodeTeks = $tanggalTampil($item['tanggal_mulai']).' – '.$tanggalTampil($item['tanggal_berakhir']);
                                    @endphp

                                    <tr
                                        data-baris-voucher="{{ $item['id'] }}"
                                        data-voucher-status="{{ $aktif ? 'aktif' : 'nonaktif' }}"
                                        class="bg-white align-top transition-colors duration-200 ease-out hover:bg-blush-light/60"
                                    >
                                        <td class="px-4 py-3">
                                            <span class="font-semibold text-text">{{ $item['kode'] }}</span>
                                        </td>

                                        <td class="px-4 py-3 text-text">
                                            {{ $persen ? 'Persentase' : 'Nominal' }}
                                        </td>

                                        <td class="px-4 py-3 text-text">
                                            <span class="block">{{ $nilaiTeks }}</span>
                                            <span class="mt-0.5 block text-xs text-text-muted">{{ $syaratTeks }}</span>
                                        </td>

                                        <td class="px-4 py-3 whitespace-nowrap text-text">
                                            {{ $periodeTeks }}
                                        </td>

                                        <td class="px-4 py-3 whitespace-nowrap text-text">
                                            Sisa {{ $item['sisa_kuota'] }} dari {{ $item['kuota_total'] }}
                                        </td>

                                        <td class="px-4 py-3">
                                            <span
                                                data-status-voucher="{{ $aktif ? 'aktif' : 'nonaktif' }}"
                                                class="inline-flex h-7 items-center gap-1.5 rounded-pill border px-3 text-xs font-semibold {{ $aktif ? 'border-success/30 bg-success/10 text-success' : 'border-border bg-border/30 text-text-muted' }}"
                                            >
                                                <i
                                                    data-lucide="{{ $aktif ? 'circle-check' : 'circle-x' }}"
                                                    class="h-4 w-4 shrink-0"
                                                    aria-hidden="true"
                                                ></i>
                                                <span class="sr-only">Status voucher:</span>
                                                <span>{{ $aktif ? 'Aktif' : 'Tidak Aktif' }}</span>
                                            </span>
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                                <button
                                                    type="button"
                                                    data-voucher-detail="{{ $item['id'] }}"
                                                    data-url-detail="{{ route('voucher.show', $item['id']) }}"
                                                    data-kode-voucher="{{ $item['kode'] }}"
                                                    aria-label="Lihat pemakaian voucher {{ $item['kode'] }}"
                                                    title="Lihat pemakaian"
                                                    class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                                >
                                                    <i data-lucide="eye" class="h-5 w-5" aria-hidden="true"></i>
                                                </button>

                                                <button
                                                    type="button"
                                                    data-voucher-ubah="{{ $item['id'] }}"
                                                    aria-controls="ubah-voucher-{{ $item['id'] }}"
                                                    aria-expanded="{{ $bukaUbahId === (string) $item['id'] ? 'true' : 'false' }}"
                                                    aria-label="Ubah voucher {{ $item['kode'] }}"
                                                    title="Ubah"
                                                    class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                                >
                                                    <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                                </button>

                                                <form
                                                    method="POST"
                                                    action="{{ route('voucher.update', $item['id']) }}"
                                                    data-form-status-voucher
                                                    class="inline-flex"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="_aksi" value="status">
                                                    <input type="hidden" name="is_aktif" value="{{ $aktif ? '0' : '1' }}">
                                                    <button
                                                        type="submit"
                                                        aria-label="{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }} voucher {{ $item['kode'] }}"
                                                        title="{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}"
                                                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill transition-colors duration-200 ease-out disabled:cursor-not-allowed disabled:opacity-60 {{ $aktif ? 'text-text-muted hover:bg-blush-light hover:text-maroon' : 'text-success hover:bg-success/10' }}"
                                                    >
                                                        <span data-button-idle class="inline-flex items-center justify-center">
                                                            <i data-lucide="{{ $aktif ? 'circle-x' : 'circle-check' }}" class="h-5 w-5" aria-hidden="true"></i>
                                                        </span>
                                                        <span data-button-loading hidden class="inline-flex items-center justify-center">
                                                            <i data-lucide="loader-circle" class="h-5 w-5 animate-spin" aria-hidden="true"></i>
                                                        </span>
                                                    </button>
                                                </form>

                                                <form
                                                    method="POST"
                                                    action="{{ route('voucher.destroy', $item['id']) }}"
                                                    data-form-hapus-voucher
                                                    data-kode-voucher="{{ $item['kode'] }}"
                                                    data-voucher-pernah-dipakai="{{ $item['pernah_dipakai'] ? 'true' : 'false' }}"
                                                    data-voucher-aktif="{{ $aktif ? 'true' : 'false' }}"
                                                    data-url-nonaktifkan="{{ route('voucher.update', $item['id']) }}"
                                                    class="inline-flex"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        aria-label="Hapus voucher {{ $item['kode'] }}"
                                                        title="Hapus"
                                                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-danger transition-colors duration-200 ease-out hover:bg-danger/10"
                                                    >
                                                        <span data-button-idle class="inline-flex items-center justify-center">
                                                            <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                                                        </span>
                                                        <span data-button-loading hidden class="inline-flex items-center justify-center">
                                                            <i data-lucide="loader-circle" class="h-5 w-5 animate-spin" aria-hidden="true"></i>
                                                        </span>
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

                {{-- Form ubah per voucher; tersembunyi sampai tombol pensil diklik. --}}
                <div data-daftar-ubah-voucher class="mt-6 space-y-4">
                    @foreach ($daftar as $item)
                        @php
                            $terbuka = $bukaUbahId === (string) $item['id'];
                            $nilaiUbah = [];

                            foreach ($kolomForm as $kolom) {
                                $nilaiUbah[$kolom] = $terbuka ? old($kolom, $item[$kolom]) : $item[$kolom];
                            }

                            $isoMulai = $terbuka ? old('tanggal_mulai', $item['tanggal_mulai']) : $item['tanggal_mulai'];
                            $isoBerakhir = $terbuka ? old('tanggal_berakhir', $item['tanggal_berakhir']) : $item['tanggal_berakhir'];

                            $nilaiIsoTanggal = [
                                'tanggal_mulai' => (string) $isoMulai,
                                'tanggal_berakhir' => (string) $isoBerakhir,
                            ];

                            $nilaiUbah['tanggal_mulai'] = $tanggalTampil((string) $isoMulai);
                            $nilaiUbah['tanggal_berakhir'] = $tanggalTampil((string) $isoBerakhir);
                        @endphp

                        @include('admin.voucher._form', [
                            'mode' => 'ubah',
                            'idPrefix' => 'ubah-'.$item['id'],
                            'action' => route('voucher.update', $item['id']),
                            'formId' => 'ubah-voucher-'.$item['id'],
                            'voucherId' => $item['id'],
                            'terbuka' => $terbuka,
                            'judul' => 'Ubah Voucher: '.$item['kode'],
                            'judulId' => null,
                            'nilai' => $nilaiUbah,
                            'nilaiIsoTanggal' => $nilaiIsoTanggal,
                            'galatAktif' => $terbuka && $galatUbah,
                        ])
                    @endforeach
                </div>
            @endif
        </section>

        <section id="tambah-voucher" aria-labelledby="judul-tambah-voucher" class="mt-10 border-t border-border pt-8">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="judul-tambah-voucher" class="font-heading text-2xl font-medium text-maroon">
                        Tambah Voucher
                    </h2>
                    <p class="mt-1 text-sm text-text-muted">
                        Voucher baru langsung berstatus Aktif setelah disimpan.
                    </p>
                </div>
            </div>

            @include('admin.voucher._form', [
                'mode' => 'tambah',
                'idPrefix' => 'tambah',
                'action' => route('voucher.store'),
                'formId' => null,
                'voucherId' => null,
                'terbuka' => true,
                'judul' => 'Tambah Voucher',
                'judulId' => null,
                'nilai' => $nilaiTambah,
                'nilaiIsoTanggal' => [],
                'galatAktif' => $galatTambah,
            ])
        </section>

        {{-- CMP-09: konfirmasi hapus voucher, atau tawaran nonaktifkan bila sudah dipakai. --}}
        <dialog
            data-dialog-hapus-voucher
            aria-labelledby="judul-dialog-hapus-voucher"
            class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,560px)] max-w-[560px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2
                            id="judul-dialog-hapus-voucher"
                            data-judul-hapus-voucher
                            class="font-heading text-2xl font-medium text-maroon"
                        >
                            Hapus voucher?
                        </h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Kode voucher:
                            <span data-kode-hapus-voucher class="font-semibold text-text"></span>
                        </p>
                    </div>

                    <button
                        type="button"
                        data-tutup-dialog-hapus-voucher
                        data-batal-hapus-voucher
                        aria-label="Tutup"
                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                    >
                        <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    </button>
                </div>

                <div data-konten-konfirmasi-voucher class="mt-4">
                    <p class="text-sm leading-relaxed text-text">
                        Voucher yang belum pernah dipakai akan dihapus permanen dan tidak dapat dikembalikan.
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            data-batal-hapus-voucher
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            data-konfirmasi-hapus-voucher
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-danger px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:opacity-90"
                        >
                            <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Hapus Voucher
                        </button>
                    </div>
                </div>

                <div data-konten-terpakai-voucher hidden class="mt-4">
                    <div class="flex items-start gap-3 rounded-input border border-warning/30 bg-warning/10 p-3">
                        <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-warning" aria-hidden="true"></i>
                        <div class="text-sm">
                            <p class="font-semibold text-text">Voucher sudah pernah dipakai, nonaktifkan saja</p>
                            <p class="mt-1 text-text-muted">
                                Voucher
                                <span data-kode-terpakai-voucher class="font-semibold text-text"></span>
                                tidak dapat dihapus karena sudah dipakai pada pesanan.
                            </p>
                        </div>
                    </div>

                    <div data-isi-terpakai-nonaktif class="mt-4">
                        <form
                            method="POST"
                            action="#"
                            data-form-nonaktifkan-dari-hapus
                            hidden
                        >
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_aksi" value="status">
                            <input type="hidden" name="is_aktif" value="0">
                            <button
                                type="submit"
                                data-nonaktifkan-dari-hapus
                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <i data-lucide="circle-x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                Nonaktifkan Voucher
                            </button>
                        </form>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button
                            type="button"
                            data-tutup-terpakai-voucher
                            class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </dialog>

        {{-- CMP-09/CMP-11: detail voucher berisi sisa kuota dan daftar pemakaian. --}}
        <dialog
            data-dialog-detail-voucher
            aria-labelledby="judul-dialog-detail-voucher"
            class="m-auto max-h-[calc(100vh-2rem)] w-[min(100%-2rem,720px)] max-w-[720px] overflow-y-auto rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
        >
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="judul-dialog-detail-voucher" class="font-heading text-2xl font-medium text-maroon">
                        Detail Voucher
                    </h2>

                    <button
                        type="button"
                        data-tutup-detail-voucher
                        aria-label="Tutup"
                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                    >
                        <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    </button>
                </div>

                <div
                    data-voucher-detail-skeleton
                    role="status"
                    aria-busy="true"
                    aria-label="Memuat detail voucher"
                    class="mt-4 space-y-3"
                >
                    <div class="skeleton-shimmer h-6 w-1/3 rounded-sm" aria-hidden="true"></div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" aria-hidden="true">
                        @for ($i = 0; $i < 6; $i++)
                            <div class="skeleton-shimmer h-12 w-full rounded-input"></div>
                        @endfor
                    </div>
                    <div class="skeleton-shimmer h-32 w-full rounded-input" aria-hidden="true"></div>
                </div>

                <div
                    data-galat-detail-voucher
                    role="alert"
                    hidden
                    class="mt-4 flex items-start gap-3 rounded-input border border-danger/30 bg-danger/10 p-3 text-sm text-text"
                >
                    <i data-lucide="circle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-danger" aria-hidden="true"></i>
                    <span data-teks-galat-detail></span>
                </div>

                <div data-isi-detail-voucher hidden class="mt-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-heading text-xl font-medium text-maroon" data-detail-kode></p>
                        <span
                            data-detail-status-aktif
                            class="inline-flex h-7 items-center gap-1.5 rounded-pill border border-success/30 bg-success/10 px-3 text-xs font-semibold text-success"
                        >
                            <i data-lucide="circle-check" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Aktif
                        </span>
                        <span
                            data-detail-status-nonaktif
                            hidden
                            class="inline-flex h-7 items-center gap-1.5 rounded-pill border border-border bg-border/30 px-3 text-xs font-semibold text-text-muted"
                        >
                            <i data-lucide="circle-x" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            Tidak Aktif
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Tipe Potongan</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-tipe></dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Nilai Potongan</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-nilai></dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Batas Maksimal Potongan</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-batas></dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Minimal Belanja</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-minimal></dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Periode</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-periode></dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Batas Pemakaian per User</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-batas-user></dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Sisa Kuota</dt>
                            <dd class="mt-0.5 font-medium text-text">
                                <span data-detail-sisa-kuota></span>
                                dari
                                <span data-detail-kuota-total></span>
                            </dd>
                        </div>
                        <div class="rounded-input border border-border p-3">
                            <dt class="text-xs font-medium text-text-muted">Terpakai</dt>
                            <dd class="mt-0.5 font-medium text-text" data-detail-terpakai></dd>
                        </div>
                    </dl>

                    <h3 class="mt-6 font-heading text-xl font-medium text-maroon">
                        Daftar Pemakaian
                    </h3>

                    <div
                        class="relative mt-2 overflow-x-auto rounded-input border border-border"
                        role="region"
                        aria-label="Tabel pemakaian voucher"
                        tabindex="0"
                    >
                        <table data-tabel-pemakaian-voucher class="w-full min-w-[560px] text-left text-sm">
                            <thead class="bg-blush-light text-maroon">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Nomor Pesanan</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">User</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Nominal Potongan</th>
                                </tr>
                            </thead>
                            <tbody data-pemakaian-voucher class="divide-y divide-border"></tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        data-tutup-detail-voucher
                        class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </dialog>
    </div>
@endsection
