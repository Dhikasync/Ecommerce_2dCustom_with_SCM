@props(['produk'])

@php
    $pakaiMulai = $produk['is_custom'] || ($produk['harga_bervariasi'] ?? false);
    $labelHarga = ($pakaiMulai ? 'Mulai ' : '').'Rp '.number_format($produk['harga_mulai'], 0, ',', '.');
    $urlDetail = route('katalog.show', $produk['id']);
@endphp

{{-- CMP-05 Product Card Ready-Made / CMP-06 Product Card Custom (S-KTLG-01). --}}
<article
    class="group relative flex flex-col rounded-card border border-border bg-white shadow-card transition duration-200 ease-out hover:-translate-y-1 hover:shadow-card-hover active:scale-[0.98]"
    data-kartu-produk
    data-produk-id="{{ $produk['id'] }}"
>
    <div class="relative">
        <div class="relative h-[150px] overflow-hidden rounded-t-card bg-border md:h-[190px]">
            @if ($produk['gambar_url'])
                <img
                    src="{{ $produk['gambar_url'] }}"
                    alt="{{ $produk['nama'] }}"
                    class="h-full w-full object-cover"
                    loading="lazy"
                >
            @else
                {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                <div
                    role="img"
                    aria-label="Gambar produk tidak tersedia"
                    class="h-full w-full bg-border"
                ></div>
            @endif

            @if ($produk['is_custom'])
                {{-- CMP-06: badge Custom di kiri atas foto. --}}
                <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-sm bg-maroon px-2.5 py-1.5 text-xs font-semibold text-white">
                    <i data-lucide="gift" class="h-4 w-4" aria-hidden="true"></i>
                    Custom
                </span>
            @endif
        </div>

        {{-- Harga hang-tag, overlap maks 12 px di tepi bawah foto. --}}
        <span class="absolute bottom-0 right-4 inline-flex translate-y-[10px] items-center rounded-pill bg-white px-3 py-1.5 text-base font-semibold text-maroon shadow-card">
            {{ $labelHarga }}
        </span>
    </div>

    <div class="flex flex-1 flex-col px-5 pb-5 pt-8">
        <h3 class="line-clamp-2 font-heading text-xl leading-snug font-medium text-text">
            <a
                href="{{ $urlDetail }}"
                class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
            >
                {{ $produk['nama'] }}
            </a>
        </h3>

        @if ($produk['moq'] !== null)
            <p class="mt-1 text-sm text-text-muted">MOQ {{ $produk['moq'] }} pcs</p>
        @endif

        @if ($produk['rating'] !== null)
            <p class="mt-1 inline-flex items-center gap-1 text-sm text-text-muted">
                <i data-lucide="star" class="h-4 w-4 text-gold" aria-hidden="true"></i>
                <span>{{ number_format($produk['rating'], 1, ',', '.') }}</span>
                <span>({{ $produk['jumlah_ulasan'] }} ulasan)</span>
            </p>
        @endif

        <div class="relative z-10 mt-auto pt-4">
            @if ($produk['status_stok'] === 'habis')
                <button
                    type="button"
                    disabled
                    class="inline-flex h-12 min-h-[44px] w-full cursor-not-allowed items-center justify-center gap-2 rounded-pill bg-border px-4 text-base font-medium text-text-muted"
                >
                    Stok Habis
                </button>
            @elseif ($produk['is_custom'])
                <a
                    href="{{ $urlDetail }}"
                    data-cta-produk
                    class="inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                >
                    <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Kustomisasi Desain
                </a>
            @else
                <a
                    href="{{ $urlDetail }}"
                    data-cta-produk
                    class="inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-4 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                >
                    <i data-lucide="shopping-cart" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    Tambah ke Keranjang
                </a>
            @endif
        </div>
    </div>
</article>
