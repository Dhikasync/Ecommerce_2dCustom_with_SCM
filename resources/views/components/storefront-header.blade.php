@php
    $pengguna = auth()->user();
    $jumlahKeranjang = \App\Support\ChromeStorefront::jumlahKeranjang($pengguna);
    $jumlahNotifikasi = \App\Support\ChromeStorefront::jumlahNotifikasi($pengguna);
    $kataKunci = request()->query('q');

    // CMP-19: indikator menu mengikuti halaman/filter yang sedang dibuka.
    // `/` dipakai bersama oleh Beranda dan Katalog, jadi pembedanya query:
    // `jenis=custom` = Kustom, filter katalog lain = Katalog, tanpa query = Beranda.
    $ruteSekarang = request()->route()?->getName();
    $jenisSekarang = request()->query('jenis');
    $diBeranda = $ruteSekarang === 'home';
    $adaFilterKatalog = request()->hasAny(['q', 'kategori_id', 'harga_min', 'harga_max', 'urut', 'jenis', 'page']);
    $aktifKustom = $diBeranda && $jenisSekarang === 'custom';
    $aktifKatalog = in_array($ruteSekarang, ['katalog.show', 'desain.editor', 'desain.preview'], true)
        || ($diBeranda && ! $aktifKustom && $adaFilterKatalog);
    $aktifBeranda = $diBeranda && ! $aktifKustom && ! $aktifKatalog;

    $navigasi = [
        ['label' => 'Beranda', 'href' => route('home'), 'ikon' => 'house', 'aktif' => $aktifBeranda],
        ['label' => 'Katalog', 'href' => route('home'), 'ikon' => 'store', 'aktif' => $aktifKatalog],
        ['label' => 'Kustom', 'href' => route('home', ['jenis' => 'custom']), 'ikon' => 'gift', 'aktif' => $aktifKustom],
        ['label' => 'Tentang', 'href' => null, 'ikon' => null, 'aktif' => false],
        ['label' => 'Bantuan', 'href' => null, 'ikon' => null, 'aktif' => false],
    ];
@endphp

{{-- CMP-19 Header Storefront: announcement bar ikut scroll, header utama sticky. --}}
<div data-storefront-header>
    <div data-announcement-bar class="bg-maroon-deep px-4 py-2 text-center text-xs font-medium text-white md:text-sm">
        Gratis ongkir untuk pembelian pertama
    </div>

    <header class="sticky top-0 z-30 border-b border-gold/60 bg-ivory">
        <div class="mx-auto flex h-16 w-full max-w-[1280px] items-center justify-between gap-4 px-4 md:px-6 lg:h-[72px] lg:px-8">
            <a
                href="{{ route('home') }}"
                class="font-heading text-xl leading-none font-medium text-maroon md:text-2xl lg:text-[28px]"
            >
                Nichibag.id
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-6 lg:flex">
                @foreach ($navigasi as $item)
                    @if ($item['href'])
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['aktif'])
                                aria-current="page"
                                class="inline-flex min-h-[44px] items-center gap-1.5 border-b-2 border-gold text-base font-semibold text-maroon"
                            @else
                                class="inline-flex min-h-[44px] items-center gap-1.5 border-b-2 border-transparent text-base text-text transition-colors duration-200 ease-out hover:text-maroon"
                            @endif
                        >
                            @if ($item['ikon'])
                                <i data-lucide="{{ $item['ikon'] }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                            @endif
                            {{ $item['label'] }}
                        </a>
                    @else
                        <span
                            aria-disabled="true"
                            class="inline-flex min-h-[44px] cursor-not-allowed items-center text-base text-text-muted"
                        >
                            {{ $item['label'] }}
                        </span>
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-2 md:gap-3">
                <form method="GET" action="{{ route('home') }}" class="hidden lg:block">
                    <label for="cari-header" class="sr-only">Cari produk</label>
                    <div class="relative">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-text-muted" aria-hidden="true"></i>
                        <input
                            type="search"
                            id="cari-header"
                            name="q"
                            value="{{ is_string($kataKunci) ? $kataKunci : '' }}"
                            placeholder="Cari produk"
                            class="h-11 min-h-[44px] w-48 rounded-pill border border-border bg-white pl-10 pr-4 text-sm text-text placeholder:text-text-muted focus:border-maroon focus:outline-none xl:w-56"
                        >
                    </div>
                </form>

                <a
                    href="{{ route('home') }}#cari-produk"
                    aria-label="Cari produk"
                    class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light lg:hidden"
                >
                    <i data-lucide="search" class="h-5 w-5" aria-hidden="true"></i>
                </a>

                @auth
                    <a
                        href="{{ route('profil.tampil') }}"
                        aria-label="Akun saya"
                        class="hidden h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light md:inline-flex"
                    >
                        <i data-lucide="user" class="h-5 w-5" aria-hidden="true"></i>
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="hidden h-11 min-h-[44px] items-center justify-center gap-1.5 rounded-pill border border-maroon px-3 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light md:inline-flex"
                    >
                        <i data-lucide="user" class="h-5 w-5" aria-hidden="true"></i>
                        Masuk
                    </a>
                @endauth

                <a
                    href="{{ route('keranjang.index') }}"
                    aria-label="Keranjang"
                    class="relative inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    <i data-lucide="shopping-cart" class="h-5 w-5" aria-hidden="true"></i>
                    @if ($jumlahKeranjang > 0)
                        <span
                            data-badge-keranjang
                            data-jumlah-keranjang="{{ $jumlahKeranjang }}"
                            class="absolute right-1 top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-pill bg-maroon px-1 text-xs font-semibold text-white"
                        >
                            {{ $jumlahKeranjang }}
                        </span>
                    @endif
                </a>

                @auth
                    <a
                        href="{{ route('notifikasi.index') }}"
                        aria-label="Notifikasi"
                        class="relative hidden h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light md:inline-flex"
                    >
                        <i data-lucide="bell" class="h-5 w-5" aria-hidden="true"></i>
                        @if ($jumlahNotifikasi > 0)
                            <span
                                data-badge-notifikasi
                                data-jumlah-notifikasi="{{ $jumlahNotifikasi }}"
                                class="absolute right-1 top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-pill bg-maroon px-1 text-xs font-semibold text-white"
                            >
                                {{ $jumlahNotifikasi }}
                            </span>
                        @endif
                    </a>
                @endauth

                <button
                    type="button"
                    data-drawer-toggle
                    aria-controls="drawer-storefront"
                    aria-expanded="false"
                    aria-label="Buka menu"
                    class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light lg:hidden"
                >
                    <i data-lucide="menu" class="h-5 w-5" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </header>

    {{-- Drawer mobile CMP-19: menutupi sebagian layar, fade + geser 8 px, 200 ms. --}}
    <div
        data-drawer-overlay
        class="pointer-events-none fixed inset-0 z-40 bg-maroon-deep/40 opacity-0 transition-opacity duration-200 ease-out"
        aria-hidden="true"
    ></div>

    <aside
        id="drawer-storefront"
        data-drawer
        aria-label="Menu navigasi"
        aria-hidden="true"
        inert
        class="pointer-events-none fixed inset-y-0 right-0 z-50 flex w-[85%] max-w-sm translate-x-full flex-col bg-white opacity-0 shadow-card transition duration-200 ease-out"
    >
        <div class="flex items-center justify-between border-b border-border px-5 py-3">
            <span class="font-heading text-2xl font-medium text-maroon">Nichibag.id</span>
            <button
                type="button"
                data-drawer-close
                aria-label="Tutup menu"
                class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
            >
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <nav aria-label="Navigasi mobile" class="flex-1 overflow-y-auto px-3 py-4">
            <ul class="space-y-1">
                @foreach ($navigasi as $item)
                    <li>
                        @if ($item['href'])
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['aktif']) aria-current="page" @endif
                                class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base {{ $item['aktif'] ? 'bg-blush-light font-semibold text-maroon' : 'text-text hover:bg-blush-light' }}"
                            >
                                @if ($item['ikon'])
                                    <i data-lucide="{{ $item['ikon'] }}" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                                @endif
                                {{ $item['label'] }}
                            </a>
                        @else
                            <span
                                aria-disabled="true"
                                class="flex min-h-[44px] cursor-not-allowed items-center px-3 text-base text-text-muted"
                            >
                                {{ $item['label'] }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 border-t border-border pt-4">
                @auth
                    <a
                        href="{{ route('profil.tampil') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base text-text hover:bg-blush-light"
                    >
                        <i data-lucide="user" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Profil Saya
                    </a>
                    <a
                        href="{{ route('pesanan.index') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base text-text hover:bg-blush-light"
                    >
                        <i data-lucide="shopping-cart" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Pesanan Saya
                    </a>
                    <a
                        href="{{ route('desain.index') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base text-text hover:bg-blush-light"
                    >
                        <i data-lucide="layers" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Draft Desain
                    </a>
                    <a
                        href="{{ route('notifikasi.index') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base text-text hover:bg-blush-light"
                    >
                        <i data-lucide="bell" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Notifikasi
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-[44px] w-full items-center gap-3 rounded-input px-3 text-left text-base text-maroon hover:bg-blush-light"
                        >
                            <i data-lucide="log-out" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            Keluar
                        </button>
                    </form>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-input px-3 text-base font-medium text-maroon hover:bg-blush-light"
                    >
                        <i data-lucide="user" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Masuk
                    </a>
                @endauth
            </div>
        </nav>
    </aside>
</div>
