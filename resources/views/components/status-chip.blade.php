@props(['domain', 'status'])

@php
    $peta = match ($domain) {
        'pembayaran' => \App\Support\LabelStatus::pembayaran((string) $status),
        'desain' => \App\Support\LabelStatus::desain((string) $status),
        'stok' => \App\Support\LabelStatus::stok((string) $status),
        'po' => \App\Support\LabelStatus::po((string) $status),
        default => \App\Support\LabelStatus::pesanan((string) $status),
    };

    $kelasWarna = [
        'info' => 'border-info/30 bg-info/10 text-info',
        'warning' => 'border-warning/30 bg-warning/10 text-warning',
        'success' => 'border-success/30 bg-success/10 text-success',
        'danger' => 'border-danger/30 bg-danger/10 text-danger',
        'muted' => 'border-border bg-border/30 text-text-muted',
    ][$peta['warna']] ?? 'border-border bg-border/30 text-text-muted';

    $labelDomain = [
        'pesanan' => 'Status pesanan',
        'pembayaran' => 'Status pembayaran',
        'desain' => 'Status desain',
        'stok' => 'Status stok',
        'po' => 'Status PO',
    ][$domain] ?? 'Status';
@endphp

{{-- CMP-07: chip status selalu ikon Lucide + label, tidak pernah warna saja. --}}
<span
    data-status-chip
    data-domain="{{ $domain }}"
    data-status="{{ $status }}"
    {{ $attributes->merge(['class' => "inline-flex h-7 items-center gap-1.5 rounded-pill border px-3 text-xs font-semibold {$kelasWarna}"]) }}
>
    <i data-lucide="{{ $peta['ikon'] }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
    <span class="sr-only">{{ $labelDomain }}:</span>
    <span>{{ $peta['label'] }}</span>
</span>
