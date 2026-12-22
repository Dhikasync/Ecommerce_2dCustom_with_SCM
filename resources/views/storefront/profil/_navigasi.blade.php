@php
    $menuProfil = [
        ['kunci' => 'profil', 'label' => 'Profil Saya', 'href' => route('profil.tampil'), 'ikon' => 'user'],
        ['kunci' => 'alamat', 'label' => 'Daftar Alamat', 'href' => route('alamat.index'), 'ikon' => 'map-pin'],
        ['kunci' => 'pesanan', 'label' => 'Pesanan Saya', 'href' => route('pesanan.index'), 'ikon' => 'shopping-cart'],
        ['kunci' => 'pembayaran', 'label' => 'Riwayat Pembayaran', 'href' => route('riwayat-pembayaran.index'), 'ikon' => 'credit-card'],
        ['kunci' => 'draft', 'label' => 'Draft Desain', 'href' => route('desain.index'), 'ikon' => 'layers'],
    ];
@endphp

{{-- CMP-13: sidebar di desktop/tablet, tab horizontal yang bisa di-scroll di mobile. --}}
<nav
    aria-label="Navigasi profil"
    data-nav-profil
    class="flex gap-2 overflow-x-auto pb-1 md:flex-col md:gap-1 md:overflow-visible md:pb-0"
>
    @foreach ($menuProfil as $menu)
        @php $aktifMenu = $aktif === $menu['kunci']; @endphp
        <a
            href="{{ $menu['href'] }}"
            data-tab-profil="{{ $menu['kunci'] }}"
            @if ($aktifMenu) aria-current="page" @endif
            class="inline-flex min-h-[44px] shrink-0 items-center gap-2.5 rounded-pill border px-4 text-sm transition-colors duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon md:w-full md:rounded-input md:px-3 {{ $aktifMenu ? 'border-maroon bg-blush-light font-semibold text-maroon' : 'border-transparent text-text hover:bg-blush-light hover:text-maroon' }}"
        >
            <i data-lucide="{{ $menu['ikon'] }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            {{ $menu['label'] }}
        </a>
    @endforeach
</nav>
