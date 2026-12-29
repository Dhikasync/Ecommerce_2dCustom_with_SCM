@php
    $idField = fn (string $nama) => 'voucher-'.$idPrefix.'-'.$nama;
    $idGalat = fn (string $nama) => 'voucher-galat-'.$idPrefix.'-'.$nama;
    $adaGalat = fn (string $nama) => $galatAktif && $errors->has($nama);
    $pesanGalat = fn (string $nama) => $galatAktif ? (string) $errors->first($nama) : '';
    $kelasInput = fn (string $nama) => 'h-12 w-full rounded-input border bg-white px-4 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 '.($adaGalat($nama) ? 'border-danger' : 'border-border');
    $kelasGalat = 'mt-1 flex items-center gap-1.5 text-sm text-danger';
    $tampilkanBatas = ($nilai['jenis_potongan'] ?? 'nominal') === 'persentase' || $adaGalat('batas_maksimal_potongan');
@endphp

<form
    @if ($formId) id="{{ $formId }}" @endif
    method="POST"
    action="{{ $action }}"
    data-form-voucher="{{ $mode }}"
    @if ($mode === 'ubah')
        data-form-ubah-voucher="{{ $voucherId }}"
        data-terbuka="{{ $terbuka ? 'true' : 'false' }}"
        @if (! $terbuka) hidden @endif
    @endif
    novalidate
    class="mt-4 rounded-card border border-border bg-white p-5 shadow-card sm:p-6"
>
    @csrf
    @if ($mode === 'ubah')
        @method('PUT')
        <input type="hidden" name="_voucher_id" value="{{ $voucherId }}">
    @endif

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h2
                @if ($judulId) id="{{ $judulId }}" @endif
                class="font-heading text-2xl font-medium text-maroon"
            >
                {{ $judul }}
            </h2>
            <p class="mt-1 text-sm text-text-muted">
                Tanda <span class="text-danger" aria-hidden="true">*</span> wajib diisi. Voucher baru otomatis berstatus Aktif.
            </p>
        </div>

        @if ($mode === 'ubah')
            <button
                type="button"
                data-tutup-ubah-voucher="{{ $voucherId }}"
                aria-label="Tutup form ubah voucher"
                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
            >
                <i data-lucide="x" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $idField('kode') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Kode Voucher <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('kode') }}"
                    name="kode"
                    type="text"
                    required
                    aria-required="true"
                    maxlength="50"
                    autocomplete="off"
                    aria-describedby="{{ $idGalat('kode') }}"
                    @if ($adaGalat('kode')) aria-invalid="true" @endif
                    value="{{ $nilai['kode'] }}"
                    class="{{ $kelasInput('kode') }}"
                >
                <p
                    id="{{ $idGalat('kode') }}"
                    data-galat-voucher="kode"
                    role="alert"
                    @if (! $adaGalat('kode')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('kode') }}</span>
                </p>
            </div>

            <div>
                <label for="{{ $idField('jenis_potongan') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Jenis Potongan <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <select
                    id="{{ $idField('jenis_potongan') }}"
                    name="jenis_potongan"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('jenis_potongan') }}"
                    @if ($adaGalat('jenis_potongan')) aria-invalid="true" @endif
                    class="{{ $kelasInput('jenis_potongan') }}"
                >
                    <option value="nominal" @selected(($nilai['jenis_potongan'] ?? 'nominal') === 'nominal')>Nominal</option>
                    <option value="persentase" @selected(($nilai['jenis_potongan'] ?? 'nominal') === 'persentase')>Persentase</option>
                </select>
                <p
                    id="{{ $idGalat('jenis_potongan') }}"
                    data-galat-voucher="jenis_potongan"
                    role="alert"
                    @if (! $adaGalat('jenis_potongan')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('jenis_potongan') }}</span>
                </p>
            </div>

            <div>
                <label for="{{ $idField('nilai_potongan') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Nilai Potongan <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('nilai_potongan') }}"
                    name="nilai_potongan"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    step="1"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('nilai_potongan') }}"
                    @if ($adaGalat('nilai_potongan')) aria-invalid="true" @endif
                    value="{{ $nilai['nilai_potongan'] }}"
                    class="{{ $kelasInput('nilai_potongan') }}"
                >
                <p
                    id="{{ $idGalat('nilai_potongan') }}"
                    data-galat-voucher="nilai_potongan"
                    role="alert"
                    @if (! $adaGalat('nilai_potongan')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('nilai_potongan') }}</span>
                </p>
            </div>

            <div data-batas-maksimal-wrapper @if (! $tampilkanBatas) hidden @endif>
                <label for="{{ $idField('batas_maksimal_potongan') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Batas Maksimal Potongan
                </label>
                <input
                    id="{{ $idField('batas_maksimal_potongan') }}"
                    name="batas_maksimal_potongan"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    step="1"
                    aria-describedby="{{ $idGalat('batas_maksimal_potongan') }}"
                    @if ($adaGalat('batas_maksimal_potongan')) aria-invalid="true" @endif
                    value="{{ $nilai['batas_maksimal_potongan'] }}"
                    class="{{ $kelasInput('batas_maksimal_potongan') }}"
                >
                <p
                    id="{{ $idGalat('batas_maksimal_potongan') }}"
                    data-galat-voucher="batas_maksimal_potongan"
                    role="alert"
                    @if (! $adaGalat('batas_maksimal_potongan')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('batas_maksimal_potongan') }}</span>
                </p>
                <p class="mt-1 text-xs text-text-muted">
                    Wajib untuk potongan persentase.
                </p>
            </div>

            <div>
                <label for="{{ $idField('minimal_belanja') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Minimal Belanja <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('minimal_belanja') }}"
                    name="minimal_belanja"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    step="1"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('minimal_belanja') }}"
                    @if ($adaGalat('minimal_belanja')) aria-invalid="true" @endif
                    value="{{ $nilai['minimal_belanja'] }}"
                    class="{{ $kelasInput('minimal_belanja') }}"
                >
                <p
                    id="{{ $idGalat('minimal_belanja') }}"
                    data-galat-voucher="minimal_belanja"
                    role="alert"
                    @if (! $adaGalat('minimal_belanja')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('minimal_belanja') }}</span>
                </p>
            </div>

            <div>
                <label for="{{ $idField('kuota_total') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Kuota Total <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('kuota_total') }}"
                    name="kuota_total"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    step="1"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('kuota_total') }}"
                    @if ($adaGalat('kuota_total')) aria-invalid="true" @endif
                    value="{{ $nilai['kuota_total'] }}"
                    class="{{ $kelasInput('kuota_total') }}"
                >
                <p
                    id="{{ $idGalat('kuota_total') }}"
                    data-galat-voucher="kuota_total"
                    role="alert"
                    @if (! $adaGalat('kuota_total')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('kuota_total') }}</span>
                </p>
            </div>

            <div>
                <label for="{{ $idField('batas_pemakaian_per_user') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Batas Pemakaian per User <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('batas_pemakaian_per_user') }}"
                    name="batas_pemakaian_per_user"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    step="1"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('batas_pemakaian_per_user') }}"
                    @if ($adaGalat('batas_pemakaian_per_user')) aria-invalid="true" @endif
                    value="{{ $nilai['batas_pemakaian_per_user'] }}"
                    class="{{ $kelasInput('batas_pemakaian_per_user') }}"
                >
                <p
                    id="{{ $idGalat('batas_pemakaian_per_user') }}"
                    data-galat-voucher="batas_pemakaian_per_user"
                    role="alert"
                    @if (! $adaGalat('batas_pemakaian_per_user')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('batas_pemakaian_per_user') }}</span>
                </p>
            </div>

            <div>
                <label for="{{ $idField('tanggal_mulai') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Tanggal Mulai <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('tanggal_mulai') }}"
                    name="tanggal_mulai"
                    type="date"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('tanggal_mulai') }}"
                    @if ($adaGalat('tanggal_mulai')) aria-invalid="true" @endif
                    @if ($mode === 'ubah') data-tanggal-iso="{{ $nilaiIsoTanggal['tanggal_mulai'] ?? '' }}" @endif
                    value="{{ $nilai['tanggal_mulai'] }}"
                    class="{{ $kelasInput('tanggal_mulai') }}"
                >
                <p
                    id="{{ $idGalat('tanggal_mulai') }}"
                    data-galat-voucher="tanggal_mulai"
                    role="alert"
                    @if (! $adaGalat('tanggal_mulai')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('tanggal_mulai') }}</span>
                </p>
            </div>

            <div>
                <label for="{{ $idField('tanggal_berakhir') }}" class="mb-1.5 block text-sm font-medium text-text">
                    Tanggal Berakhir <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idField('tanggal_berakhir') }}"
                    name="tanggal_berakhir"
                    type="date"
                    required
                    aria-required="true"
                    aria-describedby="{{ $idGalat('tanggal_berakhir') }}"
                    @if ($adaGalat('tanggal_berakhir')) aria-invalid="true" @endif
                    @if ($mode === 'ubah') data-tanggal-iso="{{ $nilaiIsoTanggal['tanggal_berakhir'] ?? '' }}" @endif
                    value="{{ $nilai['tanggal_berakhir'] }}"
                    class="{{ $kelasInput('tanggal_berakhir') }}"
                >
                <p
                    id="{{ $idGalat('tanggal_berakhir') }}"
                    data-galat-voucher="tanggal_berakhir"
                    role="alert"
                    @if (! $adaGalat('tanggal_berakhir')) hidden @endif
                    class="{{ $kelasGalat }}"
                >
                    <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span data-teks-galat>{{ $pesanGalat('tanggal_berakhir') }}</span>
                </p>
            </div>
        </div>

        {{-- CMP-16: pratinjau kartu voucher, diperbarui langsung oleh voucher.js. --}}
        <aside>
            <div data-kartu-voucher class="rounded-card bg-blush p-5">
                <p class="text-xs font-semibold tracking-wide text-maroon uppercase">Pratinjau Voucher</p>
                <p
                    data-pratinjau-kode
                    class="mt-3 text-base font-semibold tracking-wide text-maroon"
                >{{ strtoupper((string) ($nilai['kode'] ?: 'KODE VOUCHER')) }}</p>
                <p data-pratinjau-diskon class="mt-1 text-sm text-text">Diskon</p>
                <p data-pratinjau-syarat class="mt-1 text-sm text-text-muted">Min. belanja Rp 0</p>
                <p data-pratinjau-kedaluwarsa class="mt-1 text-sm text-text-muted">Berlaku s.d. —</p>
            </div>
        </aside>
    </div>

    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        @if ($mode === 'ubah')
            <button
                type="button"
                data-tutup-ubah-voucher="{{ $voucherId }}"
                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
            >
                Batal
            </button>
        @endif

        <button
            type="submit"
            data-simpan-voucher
            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span data-button-idle class="inline-flex items-center gap-2">
                <i data-lucide="save" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Simpan
            </span>
            <span data-button-loading hidden aria-label="Memproses..." class="inline-flex items-center gap-2">
                <i data-lucide="loader-circle" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true"></i>
            </span>
        </button>
    </div>
</form>
