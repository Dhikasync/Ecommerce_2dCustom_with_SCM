@props(['peran' => 'Admin Ecommerce'])

@php
    $pengguna = auth()->user();
    $inisial = strtoupper(mb_substr($pengguna?->name ?? 'A', 0, 1));
    $menuScm = $peran === 'Admin SCM';

    if ($menuScm) {
        $menu = [
            [
                'label' => 'Dashboard SCM',
                'ikon' => 'layout-dashboard',
                'href' => route('admin.scm.dashboard'),
                'aktif' => request()->routeIs('admin.scm.dashboard'),
                'badge' => 0,
            ],
            [
                'label' => 'Stok Gudang & Kartu Stok',
                'ikon' => 'boxes',
                'href' => route('admin.stok.index'),
                'aktif' => request()->routeIs('admin.stok.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Purchase Order (PO)',
                'ikon' => 'file-text',
                'href' => route('admin.purchase-order.index'),
                'aktif' => request()->routeIs('admin.purchase-order.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Data Distributor',
                'ikon' => 'users',
                'href' => route('admin.distributor.index'),
                'aktif' => request()->routeIs('admin.distributor.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Laporan Keuangan',
                'ikon' => 'chart-line',
                'href' => route('admin.laporan-keuangan.index'),
                'aktif' => request()->routeIs('admin.laporan-keuangan.*'),
                'badge' => 0,
            ],
        ];
    } else {
        $jumlahValidasi = \App\Models\Design::where('status', 'menunggu_validasi')->count();
        $jumlahPembatalan = \App\Models\CancellationRequest::where('status', 'menunggu_persetujuan')->count();

        $menu = [
            [
                'label' => 'Dashboard',
                'ikon' => 'layout-dashboard',
                'href' => route('dashboard.index'),
                'aktif' => request()->routeIs('dashboard.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Produk & Kategori',
                'ikon' => 'package',
                'href' => route('produk.index'),
                'aktif' => request()->routeIs('produk.*', 'kategori.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Template Desain',
                'ikon' => 'layout-template',
                'href' => route('template.index'),
                'aktif' => request()->routeIs('template.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Validasi Desain',
                'ikon' => 'file-check',
                'href' => route('validasi.index'),
                'aktif' => request()->routeIs('validasi.*'),
                'badge' => $jumlahValidasi,
            ],
            [
                'label' => 'Antrian Pesanan & Produksi',
                'ikon' => 'shopping-bag',
                'href' => route('admin.pesanan.index'),
                'aktif' => request()->routeIs('admin.pesanan.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Permohonan Pembatalan',
                'ikon' => 'file-x',
                'href' => route('admin.permohonan-pembatalan.index'),
                'aktif' => request()->routeIs('admin.permohonan-pembatalan.*'),
                'badge' => $jumlahPembatalan,
            ],
            [
                'label' => 'Kurir & Ongkir',
                'ikon' => 'truck',
                'href' => route('kurir.index'),
                'aktif' => request()->routeIs('kurir.*', 'pengaturan-pengiriman.*'),
                'badge' => 0,
            ],
            [
                'label' => 'Voucher',
                'ikon' => 'ticket-percent',
                'href' => route('voucher.index'),
                'aktif' => request()->routeIs('voucher.*'),
                'badge' => 0,
            ],
        ];
    }
@endphp

{{-- CMP-21 Sidebar Admin: rail 72 px berisi ikon Lucide, tooltip label, dan Keluar. --}}
<aside
    data-admin-sidebar
    class="sticky top-0 hidden h-screen w-[72px] shrink-0 flex-col items-center bg-maroon-deep text-white md:flex"
>
    <a
        href="{{ $menuScm ? route('admin.stok.index') : route('produk.index') }}"
        aria-label="Nichibag.id — {{ $peran }}"
        title="Nichibag.id — {{ $peran }}"
        class="flex h-16 w-full shrink-0 items-center justify-center border-b border-white/10"
    >
        <span class="font-heading text-2xl leading-none font-medium text-white">N</span>
    </a>

    <nav
        aria-label="Navigasi {{ $peran }}"
        class="flex w-full flex-1 flex-col items-center gap-1 overflow-y-auto px-2 py-3"
    >
        @foreach ($menu as $item)
            @if ($item['href'])
                <a
                    href="{{ $item['href'] }}"
                    @if ($item['aktif']) aria-current="page" @endif
                    title="{{ $item['label'] }}"
                    aria-label="{{ $item['label'] }}"
                    class="group relative flex h-12 w-12 min-h-[44px] min-w-[44px] items-center justify-center rounded-input transition-colors duration-200 ease-out {{ $item['aktif'] ? 'bg-maroon-hover text-white' : 'text-blush hover:bg-maroon-hover/60 hover:text-white' }}"
                >
                    @if ($item['aktif'])
                        <span class="absolute left-0 top-1/2 h-8 w-1 -translate-y-1/2 rounded-r bg-gold" aria-hidden="true"></span>
                    @endif

                    <i data-lucide="{{ $item['ikon'] }}" class="h-5 w-5 shrink-0" aria-hidden="true"></i>

                    @if ($item['badge'] > 0)
                        <span class="absolute right-0.5 top-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-pill bg-gold px-1 text-[10px] font-bold text-maroon-deep">
                            {{ $item['badge'] }}
                        </span>
                    @endif

                    <span
                        role="tooltip"
                        class="pointer-events-none absolute left-full z-50 ml-2 hidden whitespace-nowrap rounded-sm bg-maroon-deep px-2.5 py-1.5 text-xs font-medium text-white shadow-card group-hover:block group-focus-visible:block"
                    >
                        {{ $item['label'] }}
                    </span>
                </a>
            @else
                <span
                    aria-disabled="true"
                    title="{{ $item['label'] }} — belum tersedia"
                    class="group relative flex h-12 w-12 min-h-[44px] min-w-[44px] cursor-not-allowed items-center justify-center rounded-input text-blush/50"
                >
                    <i data-lucide="{{ $item['ikon'] }}" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    <span
                        role="tooltip"
                        class="pointer-events-none absolute left-full z-50 ml-2 hidden whitespace-nowrap rounded-sm bg-maroon-deep px-2.5 py-1.5 text-xs font-medium text-white shadow-card group-hover:block group-focus-visible:block"
                    >
                        {{ $item['label'] }} (belum tersedia)
                    </span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="flex w-full shrink-0 flex-col items-center gap-2 border-t border-white/10 px-2 py-3">
        <span
            class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-maroon-hover text-sm font-semibold text-white"
            title="{{ $pengguna?->name }}"
            aria-label="Akun {{ $pengguna?->name }}"
        >
            {{ $inisial }}
        </span>

        <form method="POST" action="{{ route('logout') }}" class="flex w-full justify-center">
            @csrf
            <button
                type="submit"
                title="Keluar"
                aria-label="Keluar"
                class="group relative flex h-12 w-12 min-h-[44px] min-w-[44px] items-center justify-center rounded-input text-blush transition-colors duration-200 ease-out hover:bg-maroon-hover/60 hover:text-white"
            >
                <i data-lucide="log-out" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                <span class="sr-only">Keluar</span>
                <span
                    role="tooltip"
                    class="pointer-events-none absolute left-full z-50 ml-2 hidden whitespace-nowrap rounded-sm bg-maroon-deep px-2.5 py-1.5 text-xs font-medium text-white shadow-card group-hover:block group-focus-visible:block"
                >
                    Keluar
                </span>
            </button>
        </form>
    </div>
</aside>

{{-- Drawer mobile admin: navigasi yang sama dengan rail, ikon + label. --}}
<div
    data-admin-drawer-overlay
    class="pointer-events-none fixed inset-0 z-40 bg-maroon-deep/40 opacity-0 transition-opacity duration-200 ease-out md:hidden"
    aria-hidden="true"
></div>

<aside
    id="drawer-admin"
    data-admin-drawer
    aria-label="Menu navigasi admin"
    aria-hidden="true"
    inert
    class="pointer-events-none fixed inset-y-0 left-0 z-50 flex w-[85%] max-w-sm -translate-x-full flex-col bg-maroon-deep text-white opacity-0 shadow-card transition duration-200 ease-out md:hidden"
>
    <div class="flex items-center justify-between border-b border-white/10 px-5 py-3">
        <div>
            <span class="font-heading text-2xl font-medium text-white">Nichibag.id</span>
            <p class="text-xs text-blush">{{ $peran }}</p>
        </div>

        <button
            type="button"
            data-admin-drawer-close
            aria-label="Tutup menu"
            class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
        >
            <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
        </button>
    </div>

    <nav aria-label="Navigasi {{ $peran }} Mobile" class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="space-y-1">
            @foreach ($menu as $item)
                <li>
                    @if ($item['href'])
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['aktif']) aria-current="page" @endif
                            class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base {{ $item['aktif'] ? 'bg-maroon-hover font-semibold text-white' : 'text-blush hover:bg-maroon-hover/60 hover:text-white' }}"
                        >
                            <i data-lucide="{{ $item['ikon'] }}" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            <span class="flex-1">{{ $item['label'] }}</span>

                            @if ($item['badge'] > 0)
                                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-pill bg-gold px-1 text-xs font-bold text-maroon-deep">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @else
                        <span
                            aria-disabled="true"
                            class="flex min-h-[44px] cursor-not-allowed items-center gap-3 rounded-input px-3 text-base text-blush/50"
                        >
                            <i data-lucide="{{ $item['ikon'] }}" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            <span class="flex-1">{{ $item['label'] }} <span class="text-xs">(belum tersedia)</span></span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="mt-4 border-t border-white/10 pt-4">
            <div class="flex items-center gap-3 px-3 py-2">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-maroon-hover text-sm font-semibold text-white">
                    {{ $inisial }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ $pengguna?->name }}</p>
                    <p class="text-xs text-blush">{{ $peran }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button
                    type="submit"
                    class="flex min-h-[44px] w-full items-center gap-3 rounded-input px-3 text-left text-base text-white transition-colors duration-200 ease-out hover:bg-maroon-hover/60"
                >
                    <i data-lucide="log-out" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                    Keluar
                </button>
            </form>
        </div>
    </nav>
</aside>
