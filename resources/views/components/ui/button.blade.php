@props(['variant' => 'primary', 'icon' => null, 'type' => 'submit'])

@php
    $varian = [
        'primary' => 'bg-maroon text-white hover:bg-maroon-hover',
        'secondary' => 'border border-maroon bg-white text-maroon hover:bg-blush-light',
        'ghost' => 'text-maroon hover:bg-blush-light',
    ][$variant] ?? 'bg-maroon text-white hover:bg-maroon-hover';
@endphp

{{-- CMP-01 Buttons: pill, tinggi minimal 44 px, satu aksi utama per layar. --}}
<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => "inline-flex h-12 min-h-[44px] w-full items-center justify-center gap-2 rounded-pill px-6 text-base font-medium transition-colors duration-200 ease-out disabled:cursor-not-allowed disabled:bg-border disabled:text-text-muted {$varian}"]) }}
>
    @if ($icon)
        <i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
    @endif

    {{ $slot }}
</button>
