@props(['paginator'])

{{-- CMP-15 Pagination: tombol pill 44 px, label Bahasa Indonesia, halaman aktif Maroon. --}}
@if ($paginator->total() > 0)
    <div class="mt-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between" data-pagination>
        @if ($paginator->lastPage() > 1)
            <p class="text-sm text-text-muted">
                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} produk
            </p>
        @else
            <span aria-hidden="true"></span>
        @endif

        <nav aria-label="Navigasi halaman katalog" class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span
                    aria-disabled="true"
                    class="inline-flex h-11 min-h-[44px] items-center justify-center gap-1 rounded-pill border border-border px-4 text-sm font-medium text-text-muted opacity-60"
                >
                    <i data-lucide="chevron-left" class="h-4 w-4" aria-hidden="true"></i>
                    Sebelumnya
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="inline-flex h-11 min-h-[44px] items-center justify-center gap-1 rounded-pill border border-border bg-white px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    <i data-lucide="chevron-left" class="h-4 w-4" aria-hidden="true"></i>
                    Sebelumnya
                </a>
            @endif

            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                @if ($link['url'] === null)
                    <span class="inline-flex h-11 min-h-[44px] items-center justify-center px-2 text-sm text-text-muted">{{ $link['label'] }}</span>
                @elseif ($link['active'])
                    <span
                        aria-current="page"
                        class="inline-flex h-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill bg-maroon px-4 text-sm font-semibold text-white"
                    >
                        {{ $link['label'] }}
                    </span>
                @else
                    <a
                        href="{{ $link['url'] }}"
                        class="inline-flex h-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill border border-border bg-white px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                    >
                        {{ $link['label'] }}
                    </a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="inline-flex h-11 min-h-[44px] items-center justify-center gap-1 rounded-pill border border-border bg-white px-4 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Selanjutnya
                    <i data-lucide="chevron-right" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            @else
                <span
                    aria-disabled="true"
                    class="inline-flex h-11 min-h-[44px] items-center justify-center gap-1 rounded-pill border border-border px-4 text-sm font-medium text-text-muted opacity-60"
                >
                    Selanjutnya
                    <i data-lucide="chevron-right" class="h-4 w-4" aria-hidden="true"></i>
                </span>
            @endif
        </nav>
    </div>
@endif
