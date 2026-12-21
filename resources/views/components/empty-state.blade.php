@props(['judul' => 'Belum ada produk tersedia', 'pesan' => null])

{{-- CMP-10 Empty State: ilustrasi hadiah garis Maroon/Rose/Gold, judul, pendukung, aksi. --}}
<div class="mt-10 rounded-card border border-border bg-white px-6 py-12 text-center" role="status">
    <svg
        data-empty-state-illustration
        viewBox="0 0 200 140"
        class="mx-auto h-32 max-h-40 w-auto md:h-40"
        fill="none"
        aria-hidden="true"
    >
        <rect x="48" y="62" width="104" height="62" rx="8" class="stroke-maroon" stroke-width="2.5" />
        <rect x="40" y="48" width="120" height="20" rx="6" class="stroke-maroon" stroke-width="2.5" />
        <path d="M100 48v76" class="stroke-maroon" stroke-width="2.5" />
        <path
            d="M100 48c-8-18-26-22-34-10-6 9 2 20 20 18"
            class="stroke-rose"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <path
            d="M100 48c8-18 26-22 34-10 6 9-2 20-20 18"
            class="stroke-rose"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <circle cx="100" cy="48" r="5" class="fill-gold stroke-gold" />
        <path
            d="M30 34l4 8 8 4-8 4-4 8-4-8-8-4 8-4 4-8Z"
            class="stroke-gold"
            stroke-width="2"
            stroke-linejoin="round"
        />
        <path
            d="M170 26l3 6 6 3-6 3-3 6-3-6-6-3 6-3 3-6Z"
            class="stroke-gold"
            stroke-width="2"
            stroke-linejoin="round"
        />
        <path d="M168 112c6-4 12-2 14 4" class="stroke-rose" stroke-width="2" stroke-linecap="round" />
        <path d="M26 112c-6-4-12-2-14 4" class="stroke-rose" stroke-width="2" stroke-linecap="round" />
    </svg>

    <h2 class="mt-4 font-heading text-2xl font-medium text-maroon md:text-[28px]">{{ $judul }}</h2>

    @if ($pesan)
        <p class="mt-2 text-base text-text-muted">{{ $pesan }}</p>
    @endif

    {{ $slot }}
</div>
