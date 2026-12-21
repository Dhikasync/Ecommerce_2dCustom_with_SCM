@php
    $total = $produk->total();
    $dari = $produk->firstItem() ?? 0;
    $sampai = $produk->lastItem() ?? 0;
@endphp

{{-- Partial hasil S-KTLG-01: dipakai render awal dan fetch tanpa reload. --}}
<div
    data-katalog-meta
    data-total="{{ $total }}"
    data-dari="{{ $dari }}"
    data-sampai="{{ $sampai }}"
    class="hidden"
></div>

@if ($produk->isEmpty())
    <x-empty-state :judul="$pesanKosong" pesan="Coba kata kunci lain atau reset filter." class="mt-6">
        <a
            href="{{ route('home') }}"
            data-reset-filter
            class="mt-6 inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover"
        >
            <i data-lucide="refresh-cw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            Reset Filter
        </a>
    </x-empty-state>
@else
    <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-3 lg:gap-6" data-katalog-grid>
        @foreach ($produk as $item)
            <x-product-card :produk="$item" />
        @endforeach
    </div>

    <x-pagination :paginator="$produk" />
@endif
