@props(['variant' => 'error', 'message' => null])

@php
    $kelas = [
        'error' => 'border-danger bg-danger/5',
        'warning' => 'border-warning bg-warning/10',
        'success' => 'border-success bg-success/10',
        'info' => 'border-info bg-info/10',
    ][$variant] ?? 'border-danger bg-danger/5';

    $warna = [
        'error' => 'text-danger',
        'warning' => 'text-warning',
        'success' => 'text-success',
        'info' => 'text-info',
    ][$variant] ?? 'text-danger';

    $ikon = [
        'error' => 'circle-alert',
        'warning' => 'triangle-alert',
        'success' => 'circle-check',
        'info' => 'info',
    ][$variant] ?? 'circle-alert';
@endphp

{{-- INTERACTION-GUIDELINES bagian 6: banner error Crimson, peringatan Amber, sukses Sage, info Info. --}}
<div
    role="alert"
    aria-live="polite"
    {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-input border p-4 text-sm leading-relaxed text-text {$kelas}"]) }}
>
    <span data-alert-icon class="mt-0.5 shrink-0 {{ $warna }}">
        <i data-lucide="{{ $ikon }}" class="h-5 w-5" aria-hidden="true"></i>
    </span>

    <div class="min-w-0 flex-1 space-y-3">
        <p data-alert-message>{{ $message }}</p>
        {{ $slot }}
    </div>
</div>
