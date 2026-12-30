@php
    $peran = auth()->user()?->role === 'admin_scm' ? 'Admin SCM' : 'Admin Ecommerce';
    $jumlahNotifikasi = \App\Support\ChromeStorefront::jumlahNotifikasi(auth()->user());
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Admin — Nichibag.id')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght,SOFT@9..144,100..900,0..100&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;family=Caveat:wght@400..700&amp;display=swap"
            rel="stylesheet"
        >

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body data-admin-layout class="min-h-screen bg-ivory text-text">
        <a
            href="#konten-utama"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
        >
            Lewati ke konten utama
        </a>

        <div class="flex min-h-screen">
            <x-admin-sidebar :peran="$peran" />

            <div class="flex min-w-0 flex-1 flex-col">
                <header
                    data-admin-topbar
                    class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-border bg-white px-4 md:px-6"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <button
                            type="button"
                            data-admin-drawer-toggle
                            aria-controls="drawer-admin"
                            aria-expanded="false"
                            aria-label="Buka menu"
                            class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light md:hidden"
                        >
                            <i data-lucide="menu" class="h-5 w-5" aria-hidden="true"></i>
                        </button>

                        <nav aria-label="Breadcrumb" class="min-w-0">
                            <ol class="flex min-w-0 items-center gap-1.5 text-sm">
                                <li class="shrink-0 text-text-muted">{{ $peran }}</li>
                                <li aria-hidden="true" class="text-text-muted">/</li>
                                <li aria-current="page" class="truncate font-medium text-text">
                                    {{-- @section('bagian', ...) sudah meng-escape isinya sekali; jangan di-escape dua kali. --}}
                                    {!! trim($__env->yieldContent('bagian', 'Admin')) !!}
                                </li>
                            </ol>
                        </nav>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <a
                            href="{{ route('notifikasi.index') }}"
                            aria-label="Notifikasi"
                            class="relative inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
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

                        <span
                            class="inline-flex h-10 w-10 items-center justify-center rounded-pill bg-maroon text-sm font-semibold text-white"
                            aria-hidden="true"
                        >
                            {{ strtoupper(mb_substr(auth()->user()?->name ?? 'A', 0, 1)) }}
                        </span>
                    </div>
                </header>

                <main id="konten-utama" class="flex-1 px-4 py-6 md:px-6 lg:px-8">
                    @yield('content')
                </main>
            </div>
        </div>

        <x-ui.toast />

        @if (session('success'))
            <div
                data-admin-flash
                data-variant="success"
                data-message="{{ session('success') }}"
                hidden
            ></div>
        @endif

        @if (session('error'))
            <div
                data-admin-flash
                data-variant="error"
                data-message="{{ session('error') }}"
                hidden
            ></div>
        @endif
    </body>
</html>
