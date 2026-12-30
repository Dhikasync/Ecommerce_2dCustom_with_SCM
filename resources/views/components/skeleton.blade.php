@props(['type' => 'card', 'jumlah' => 6, 'label' => null])

@if ($type === 'tabel')
    {{-- CMP-11 Skeleton Loaders varian tabel admin CMP-14: baris dan kolom sama seperti tabel aslinya. --}}
    <div
        data-skeleton-tabel
        role="status"
        aria-busy="true"
        aria-label="{{ $label ?? 'Memuat tabel' }}"
        class="mt-6 overflow-hidden rounded-card border border-border bg-white shadow-card"
    >
        <div aria-hidden="true" class="min-w-[760px]">
            <div class="flex items-center gap-4 bg-blush-light px-4 py-3">
                @for ($i = 0; $i < 5; $i++)
                    <div class="skeleton-shimmer h-4 flex-1 rounded-sm"></div>
                @endfor
            </div>
            <div class="divide-y divide-border">
                @for ($i = 0; $i < $jumlah; $i++)
                    <div data-skeleton-baris-tabel class="flex items-center gap-4 px-4 py-3">
                        <div class="skeleton-shimmer h-10 w-10 shrink-0 rounded-input"></div>
                        <div class="skeleton-shimmer h-4 flex-1 rounded-sm"></div>
                        <div class="skeleton-shimmer h-4 w-24 rounded-sm"></div>
                        <div class="skeleton-shimmer h-4 w-20 rounded-sm"></div>
                        <div class="skeleton-shimmer h-8 w-24 rounded-pill"></div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
    @elseif ($type === 'detail')
    {{-- CMP-11 Skeleton Loaders varian detail: galeri kiri + info kanan, bentuk sama seperti S-KTLG-02. --}}
    <div
        data-skeleton-detail
        role="status"
        aria-busy="true"
        aria-label="Memuat detail produk"
        class="grid grid-cols-1 gap-8 lg:grid-cols-5 lg:gap-10"
    >
        <div data-skeleton-detail-galeri aria-hidden="true" class="lg:col-span-3">
            <div class="skeleton-shimmer aspect-square w-full rounded-card border border-border"></div>
            <div class="mt-3 flex flex-wrap gap-3">
                @for ($i = 0; $i < 3; $i++)
                    <div class="skeleton-shimmer h-16 w-16 rounded-sm"></div>
                @endfor
            </div>
        </div>

        <div data-skeleton-detail-info aria-hidden="true" class="space-y-4 lg:col-span-2">
            <div class="skeleton-shimmer h-4 w-2/3 rounded-sm"></div>
            <div class="skeleton-shimmer h-10 w-4/5 rounded-sm"></div>
            <div class="skeleton-shimmer h-10 w-44 rounded-pill"></div>
            <div class="flex flex-wrap gap-2">
                @for ($i = 0; $i < 3; $i++)
                    <div class="skeleton-shimmer h-11 w-20 rounded-pill"></div>
                @endfor
            </div>
            <div class="skeleton-shimmer h-11 w-32 rounded-input"></div>
            <div class="skeleton-shimmer h-4 w-28 rounded-sm"></div>
            <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
        </div>
    </div>
    @elseif ($type === 'editor')
    {{-- CMP-11 Skeleton Loaders varian editor: toolbar kiri, canvas tengah, properti kanan. --}}
    <div
        data-skeleton-editor
        role="status"
        aria-busy="true"
        aria-label="Memuat editor desain"
        class="grid grid-cols-1 gap-4 lg:grid-cols-[240px_minmax(0,1fr)_300px] xl:grid-cols-[280px_minmax(0,1fr)_280px]"
    >
        <div data-skeleton-editor-toolbar aria-hidden="true" class="space-y-3 rounded-card border border-border bg-white p-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="skeleton-shimmer h-11 w-full rounded-input"></div>
            @endfor
        </div>

        <div data-skeleton-editor-canvas aria-hidden="true" class="skeleton-shimmer min-h-[360px] w-full rounded-lg border border-border"></div>

        <div data-skeleton-editor-properties aria-hidden="true" class="space-y-3 rounded-card border border-border bg-white p-4">
            <div class="skeleton-shimmer h-6 w-2/3 rounded-sm"></div>
            <div class="skeleton-shimmer h-11 w-full rounded-input"></div>
            <div class="skeleton-shimmer h-11 w-full rounded-input"></div>
            <div class="skeleton-shimmer h-11 w-full rounded-input"></div>
        </div>
    </div>
    @elseif ($type === 'cart')
    {{-- CMP-11 Skeleton Loaders varian keranjang: dua bagian kiri + ringkasan kanan. --}}
    <div
        data-skeleton-cart
        role="status"
        aria-busy="true"
        aria-label="Memuat keranjang"
        class="grid grid-cols-1 gap-6 lg:grid-cols-[65fr_35fr]"
    >
        <div aria-hidden="true" class="space-y-4">
            @for ($i = 0; $i < 2; $i++)
                <div class="rounded-card border border-border bg-white p-4 md:p-6">
                    <div class="skeleton-shimmer h-6 w-40 rounded-sm"></div>
                    <div class="mt-4 space-y-3">
                        <div class="flex gap-4">
                            <div class="skeleton-shimmer h-20 w-20 shrink-0 rounded-input"></div>
                            <div class="flex-1 space-y-2">
                                <div class="skeleton-shimmer h-4 w-2/3 rounded-sm"></div>
                                <div class="skeleton-shimmer h-4 w-1/3 rounded-sm"></div>
                                <div class="skeleton-shimmer h-10 w-32 rounded-pill"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endfor
        </div>
        <div aria-hidden="true" class="space-y-4 rounded-card border border-border bg-white p-5">
            <div class="skeleton-shimmer h-5 w-1/2 rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-full rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-3/4 rounded-sm"></div>
            <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
        </div>
    </div>
    @elseif ($type === 'checkout')
    {{-- CMP-11 Skeleton Loaders varian checkout: konten kiri (alamat, kurir) + ringkasan kanan. --}}
    <div
        data-skeleton-checkout
        role="status"
        aria-busy="true"
        aria-label="Memuat checkout"
        class="grid grid-cols-1 gap-6 lg:grid-cols-[65fr_35fr]"
    >
        <div aria-hidden="true" class="space-y-4">
            @for ($i = 0; $i < 2; $i++)
                <div class="rounded-card border border-border bg-white p-4 md:p-6">
                    <div class="skeleton-shimmer h-6 w-48 rounded-sm"></div>
                    <div class="mt-4 space-y-3">
                        @for ($j = 0; $j < 2; $j++)
                            <div class="skeleton-shimmer h-16 w-full rounded-input"></div>
                        @endfor
                    </div>
                </div>
            @endfor
        </div>
        <div aria-hidden="true" class="space-y-4 rounded-card border border-border bg-white p-5">
            <div class="skeleton-shimmer h-5 w-1/2 rounded-sm"></div>
            <div class="skeleton-shimmer h-16 w-full rounded-input"></div>
            <div class="skeleton-shimmer h-4 w-full rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-3/4 rounded-sm"></div>
            <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
        </div>
    </div>
    @elseif ($type === 'pesanan')
    {{-- CMP-11 Skeleton Loaders varian detail pesanan: konten kiri + ringkasan kanan. --}}
    <div
        data-skeleton-pesanan
        role="status"
        aria-busy="true"
        aria-label="Memuat detail pesanan"
        class="grid grid-cols-1 gap-8 lg:grid-cols-3"
    >
        <div aria-hidden="true" class="space-y-6 lg:col-span-2">
            <div class="rounded-card border border-border bg-white p-5">
                <div class="skeleton-shimmer h-6 w-2/3 rounded-sm"></div>
                <div class="mt-4 space-y-4">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="skeleton-shimmer h-12 w-full rounded-input"></div>
                    @endfor
                </div>
            </div>
            <div class="rounded-card border border-border bg-white p-5">
                <div class="skeleton-shimmer h-5 w-1/3 rounded-sm"></div>
                <div class="mt-4 space-y-3">
                    @for ($i = 0; $i < 2; $i++)
                        <div class="skeleton-shimmer h-20 w-full rounded-input"></div>
                    @endfor
                </div>
            </div>
        </div>
        <div aria-hidden="true" class="space-y-4 rounded-card border border-border bg-white p-5 lg:col-span-1">
            <div class="skeleton-shimmer h-5 w-1/2 rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-full rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-3/4 rounded-sm"></div>
            <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
        </div>
    </div>
    @elseif ($type === 'profil')
    {{-- CMP-11 Skeleton Loaders varian profil: sidebar kiri + kartu konten kanan. --}}
    <div
        data-skeleton-profil
        role="status"
        aria-busy="true"
        aria-label="Memuat profil"
        class="grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)]"
    >
        <div aria-hidden="true" class="flex gap-2 overflow-hidden md:flex-col md:overflow-visible">
            @for ($i = 0; $i < 5; $i++)
                <div class="skeleton-shimmer h-11 w-32 shrink-0 rounded-input md:w-full"></div>
            @endfor
        </div>
        <div aria-hidden="true" class="space-y-4 rounded-card border border-border bg-white p-5 md:p-6">
            <div class="flex items-center gap-4">
                <div class="skeleton-shimmer h-20 w-20 shrink-0 rounded-full"></div>
                <div class="flex-1 space-y-2">
                    <div class="skeleton-shimmer h-6 w-1/2 rounded-sm"></div>
                    <div class="skeleton-shimmer h-4 w-1/3 rounded-sm"></div>
                </div>
            </div>
            @for ($i = 0; $i < 3; $i++)
                <div class="skeleton-shimmer h-12 w-full rounded-input"></div>
            @endfor
        </div>
    </div>
    @elseif ($type === 'alamat')
    {{-- CMP-11 Skeleton Loaders varian daftar alamat: sidebar kiri + kartu alamat kanan. --}}
    <div
        data-skeleton-alamat
        role="status"
        aria-busy="true"
        aria-label="Memuat daftar alamat"
        class="grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)]"
    >
        <div aria-hidden="true" class="flex gap-2 overflow-hidden md:flex-col md:overflow-visible">
            @for ($i = 0; $i < 5; $i++)
                <div class="skeleton-shimmer h-11 w-32 shrink-0 rounded-input md:w-full"></div>
            @endfor
        </div>
        <div aria-hidden="true" class="space-y-4">
            @for ($i = 0; $i < 2; $i++)
                <div class="space-y-3 rounded-card border border-border bg-white p-5 md:p-6">
                    <div class="skeleton-shimmer h-6 w-1/3 rounded-sm"></div>
                    <div class="skeleton-shimmer h-4 w-1/2 rounded-sm"></div>
                    <div class="skeleton-shimmer h-4 w-full rounded-sm"></div>
                    <div class="skeleton-shimmer h-4 w-2/3 rounded-sm"></div>
                    <div class="flex gap-2 pt-2">
                        <div class="skeleton-shimmer h-11 w-36 rounded-pill"></div>
                        <div class="skeleton-shimmer h-11 w-24 rounded-pill"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
@elseif ($type === 'pembayaran')
    {{-- CMP-11 Skeleton Loaders varian riwayat pembayaran: sidebar kiri + kartu transaksi kanan. --}}
    <div
        data-skeleton-pembayaran
        role="status"
        aria-busy="true"
        aria-label="Memuat riwayat pembayaran"
        class="grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)]"
    >
        <div aria-hidden="true" class="flex gap-2 overflow-hidden md:flex-col md:overflow-visible">
            @for ($i = 0; $i < 5; $i++)
                <div class="skeleton-shimmer h-11 w-32 shrink-0 rounded-input md:w-full"></div>
            @endfor
        </div>
        <div aria-hidden="true" class="space-y-4">
            @for ($i = 0; $i < 3; $i++)
                <div class="space-y-3 rounded-card border border-border bg-white p-5 md:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-1/2 space-y-2">
                            <div class="skeleton-shimmer h-4 w-24 rounded-sm"></div>
                            <div class="skeleton-shimmer h-6 w-40 rounded-sm"></div>
                        </div>
                        <div class="skeleton-shimmer h-7 w-28 rounded-pill"></div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 border-t border-border pt-4 sm:grid-cols-3">
                        @for ($j = 0; $j < 3; $j++)
                            <div class="space-y-2">
                                <div class="skeleton-shimmer h-3 w-16 rounded-sm"></div>
                                <div class="skeleton-shimmer h-4 w-24 rounded-sm"></div>
                            </div>
                        @endfor
                    </div>
                    <div class="skeleton-shimmer h-11 w-44 rounded-pill"></div>
                </div>
            @endfor
        </div>
    </div>
    @elseif ($type === 'draft')
    {{-- CMP-11 Skeleton Loaders varian daftar draft: sidebar kiri + kartu draft kanan. --}}
    <div
        data-skeleton-draft
        role="status"
        aria-busy="true"
        aria-label="Memuat daftar draft desain"
        class="grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)]"
    >
        <div aria-hidden="true" class="flex gap-2 overflow-hidden md:flex-col md:overflow-visible">
            @for ($i = 0; $i < 5; $i++)
                <div class="skeleton-shimmer h-11 w-32 shrink-0 rounded-input md:w-full"></div>
            @endfor
        </div>
        <div aria-hidden="true" class="space-y-4">
            @for ($i = 0; $i < 2; $i++)
                <div class="space-y-3 rounded-card border border-border bg-white p-5 md:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <div class="skeleton-shimmer aspect-[4/3] w-full shrink-0 rounded-input sm:w-44"></div>
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="skeleton-shimmer h-6 w-2/3 rounded-sm"></div>
                            <div class="skeleton-shimmer h-4 w-1/2 rounded-sm"></div>
                            <div class="skeleton-shimmer h-4 w-2/5 rounded-sm"></div>
                            <div class="skeleton-shimmer h-7 w-28 rounded-pill"></div>
                            <div class="flex flex-wrap gap-2 pt-2">
                                <div class="skeleton-shimmer h-11 w-40 rounded-pill"></div>
                                <div class="skeleton-shimmer h-11 w-32 rounded-pill"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
@elseif ($type === 'viewer')
    {{-- CMP-11 Skeleton Loaders varian viewer validasi: bilah zoom + kanvas render besar. --}}
    <div
        data-skeleton-viewer
        role="status"
        aria-busy="true"
        aria-label="Memuat viewer desain"
        class="space-y-4"
    >
        <div aria-hidden="true" class="flex items-center gap-2">
            <div class="skeleton-shimmer h-11 w-11 rounded-pill"></div>
            <div class="skeleton-shimmer h-6 w-16 rounded-sm"></div>
            <div class="skeleton-shimmer h-11 w-11 rounded-pill"></div>
        </div>
        <div class="skeleton-shimmer aspect-[4/3] w-full rounded-card border border-border"></div>
    </div>
@elseif ($type === 'preview')
    {{-- CMP-11 Skeleton Loaders varian preview: frame render besar + detail di samping. --}}
    <div
        data-skeleton-preview
        role="status"
        aria-busy="true"
        aria-label="Memuat preview desain"
        class="grid grid-cols-1 gap-6 lg:grid-cols-5"
    >
        <div aria-hidden="true" class="lg:col-span-3">
            <div class="skeleton-shimmer aspect-[4/3] w-full rounded-lg border border-border"></div>
        </div>
        <div aria-hidden="true" class="space-y-4 rounded-card border border-border bg-white p-5 lg:col-span-2">
            <div class="skeleton-shimmer h-4 w-2/3 rounded-sm"></div>
            <div class="skeleton-shimmer h-8 w-4/5 rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-1/2 rounded-sm"></div>
            <div class="skeleton-shimmer h-4 w-2/5 rounded-sm"></div>
            <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
            <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
        </div>
    </div>
@elseif ($type === 'dashboard-scm')
    {{-- CMP-11 Skeleton Loaders varian dashboard Admin SCM: ringkasan stok, PO, dan keuangan. --}}
    <div
        data-skeleton-dashboard-scm
        role="status"
        aria-busy="true"
        aria-label="{{ $label ?? 'Memuat dashboard SCM' }}"
        class="space-y-8"
    >
        <div aria-hidden="true" class="space-y-1">
            <div class="skeleton-shimmer h-[50px] w-2/3 max-w-md rounded-sm"></div>
            <div class="skeleton-shimmer h-6 w-1/2 max-w-sm rounded-sm"></div>
        </div>

        <div aria-hidden="true">
            <div class="skeleton-shimmer h-8 w-48 rounded-sm"></div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @for ($i = 0; $i < 3; $i++)
                    <div data-skeleton-kartu-stok-scm class="flex min-h-[186px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card">
                        <div class="flex items-start justify-between gap-3">
                            <div class="skeleton-shimmer h-11 w-11 rounded-input"></div>
                            <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div class="skeleton-shimmer h-4 w-2/3 rounded-sm"></div>
                            <div class="skeleton-shimmer h-9 w-16 rounded-sm"></div>
                            <div class="skeleton-shimmer h-6 w-24 rounded-pill"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="mt-8 space-y-3">
                <div class="skeleton-shimmer h-7 w-64 rounded-sm"></div>
                @for ($i = 0; $i < 3; $i++)
                    <div class="skeleton-shimmer h-16 w-full rounded-card"></div>
                @endfor
            </div>
        </div>

        <div aria-hidden="true">
            <div class="skeleton-shimmer h-7 w-56 rounded-sm"></div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @for ($i = 0; $i < 5; $i++)
                    <div class="flex min-h-[156px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card">
                        <div class="flex items-start justify-between gap-3">
                            <div class="skeleton-shimmer h-11 w-11 rounded-input"></div>
                            <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div class="skeleton-shimmer h-6 w-24 rounded-pill"></div>
                            <div class="skeleton-shimmer h-9 w-12 rounded-sm"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        <div aria-hidden="true">
            <div class="skeleton-shimmer h-7 w-52 rounded-sm"></div>
            <div class="mt-4 flex flex-col gap-4 rounded-card border border-border bg-white p-4 shadow-card lg:flex-row lg:items-end lg:justify-between">
                <div class="space-y-3">
                    <div class="skeleton-shimmer h-4 w-16 rounded-sm"></div>
                    <div class="flex flex-wrap gap-2">
                        @for ($i = 0; $i < 3; $i++)
                            <div class="skeleton-shimmer h-11 w-28 rounded-pill"></div>
                        @endfor
                    </div>
                    <div class="skeleton-shimmer h-3 w-56 rounded-sm"></div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="space-y-2">
                        <div class="skeleton-shimmer h-3 w-16 rounded-sm"></div>
                        <div class="skeleton-shimmer h-11 w-40 rounded-input"></div>
                    </div>
                    <div class="space-y-2">
                        <div class="skeleton-shimmer h-3 w-20 rounded-sm"></div>
                        <div class="skeleton-shimmer h-11 w-40 rounded-input"></div>
                    </div>
                    <div class="skeleton-shimmer h-11 w-24 rounded-pill"></div>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @for ($i = 0; $i < 3; $i++)
                    <div data-skeleton-kartu-keuangan-scm class="flex min-h-[186px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card">
                        <div class="flex items-start justify-between gap-3">
                            <div class="skeleton-shimmer h-11 w-11 rounded-input"></div>
                            <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div class="skeleton-shimmer h-4 w-1/3 rounded-sm"></div>
                            <div class="skeleton-shimmer h-8 w-2/3 rounded-sm"></div>
                            <div class="skeleton-shimmer h-3 w-1/2 rounded-sm"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
@elseif ($type === 'dashboard')
    {{-- CMP-11 Skeleton Loaders varian dashboard: judul, kartu tugas, ringkasan pesanan, ringkasan penjualan. --}}
    <div
        data-skeleton-dashboard
        role="status"
        aria-busy="true"
        aria-label="{{ $label ?? 'Memuat dashboard' }}"
        class="space-y-8"
    >
        <div aria-hidden="true" class="space-y-1">
            <div class="skeleton-shimmer h-[50px] w-2/3 max-w-md rounded-sm"></div>
            <div class="skeleton-shimmer h-6 w-1/2 max-w-sm rounded-sm"></div>
        </div>

        <div aria-hidden="true">
            <div class="skeleton-shimmer h-8 w-48 rounded-sm"></div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <div data-skeleton-kartu-dashboard class="flex min-h-[186px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card">
                        <div class="flex items-start justify-between gap-3">
                            <div class="skeleton-shimmer h-11 w-11 rounded-input"></div>
                            <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div class="skeleton-shimmer h-4 w-3/4 rounded-sm"></div>
                            <div class="skeleton-shimmer h-9 w-16 rounded-sm"></div>
                            <div class="skeleton-shimmer h-3 w-1/2 rounded-sm"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        <div aria-hidden="true">
            <div class="skeleton-shimmer h-8 w-52 rounded-sm"></div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div data-skeleton-sla class="flex flex-col gap-4 rounded-card border border-warning/40 bg-warning/5 p-5 shadow-card sm:col-span-2 xl:col-span-4 xl:flex-row xl:items-center xl:justify-between">
                    <div class="flex items-center gap-3">
                        <div class="skeleton-shimmer h-11 w-11 shrink-0 rounded-input"></div>
                        <div class="space-y-2">
                            <div class="skeleton-shimmer h-4 w-48 rounded-sm"></div>
                            <div class="skeleton-shimmer h-3 w-64 max-w-full rounded-sm"></div>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="skeleton-shimmer h-9 w-12 rounded-sm"></div>
                        <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                    </div>
                </div>

                @for ($i = 0; $i < 9; $i++)
                    <div data-skeleton-kartu-status class="flex min-h-[74px] items-center justify-between gap-3 rounded-card border border-border bg-white p-4 shadow-card">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="skeleton-shimmer h-10 w-10 shrink-0 rounded-input"></div>
                            <div class="skeleton-shimmer h-4 w-28 max-w-full rounded-sm"></div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <div class="skeleton-shimmer h-7 w-8 rounded-sm"></div>
                            <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        <div aria-hidden="true">
            <div class="skeleton-shimmer h-8 w-48 rounded-sm"></div>
            <div class="mt-4 flex flex-col gap-4 rounded-card border border-border bg-white p-4 shadow-card lg:flex-row lg:items-end lg:justify-between">
                <div class="space-y-3">
                    <div class="skeleton-shimmer h-4 w-16 rounded-sm"></div>
                    <div class="flex flex-wrap gap-2">
                        @for ($i = 0; $i < 3; $i++)
                            <div class="skeleton-shimmer h-11 w-28 rounded-pill"></div>
                        @endfor
                    </div>
                    <div class="skeleton-shimmer h-3 w-56 rounded-sm"></div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="space-y-2">
                        <div class="skeleton-shimmer h-3 w-16 rounded-sm"></div>
                        <div class="skeleton-shimmer h-11 w-40 rounded-input"></div>
                    </div>
                    <div class="space-y-2">
                        <div class="skeleton-shimmer h-3 w-20 rounded-sm"></div>
                        <div class="skeleton-shimmer h-11 w-40 rounded-input"></div>
                    </div>
                    <div class="skeleton-shimmer h-11 w-24 rounded-pill"></div>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @for ($i = 0; $i < 3; $i++)
                    <div data-skeleton-kartu-penjualan class="flex min-h-[186px] flex-col justify-between rounded-card border border-border bg-white p-5 shadow-card">
                        <div class="flex items-start justify-between gap-3">
                            <div class="skeleton-shimmer h-11 w-11 rounded-input"></div>
                            <div class="skeleton-shimmer h-4 w-4 rounded-sm"></div>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div class="skeleton-shimmer h-4 w-1/3 rounded-sm"></div>
                            <div class="skeleton-shimmer h-8 w-2/3 rounded-sm"></div>
                            <div class="skeleton-shimmer h-3 w-1/2 rounded-sm"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
@else
    <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-3 lg:gap-6" role="status" aria-label="Memuat produk">
        @for ($i = 0; $i < $jumlah; $i++)
            <div
                data-skeleton-card
                aria-hidden="true"
                class="overflow-hidden rounded-card border border-border bg-white shadow-card"
            >
                <div class="skeleton-shimmer h-[150px] w-full rounded-t-card md:h-[190px]"></div>
                <div class="space-y-3 px-5 pb-5 pt-6">
                    <div class="skeleton-shimmer h-5 w-4/5 rounded-sm"></div>
                    <div class="skeleton-shimmer h-4 w-2/5 rounded-sm"></div>
                    <div class="skeleton-shimmer h-12 w-full rounded-pill"></div>
                </div>
            </div>
        @endfor
    </div>
@endif
