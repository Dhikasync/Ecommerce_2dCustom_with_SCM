@props(['type' => 'card', 'jumlah' => 6])

@if ($type === 'detail')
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
@else
    {{-- CMP-11 Skeleton Loaders: bentuk sama dengan kartu produk, shimmer CSS. --}}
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
