@props([
    'label',
    'name',
    'id' => null,
    'required' => false,
    'autocomplete' => 'current-password',
    'hint' => null,
    'error' => null,
])

@php
    $id = $id ?? $name;
@endphp

{{-- CMP-02 Inputs + tombol ikon mata (Lihat password / Sembunyikan password). --}}
<div class="w-full">
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-text">
        {{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif
    </label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            @if ($required) required aria-required="true" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->merge(['class' => 'h-12 w-full rounded-input border bg-white pr-12 pl-4 text-base text-text placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 '.($error ? 'border-danger' : 'border-border')]) }}
        >

        <button
            type="button"
            data-toggle-password="{{ $id }}"
            aria-label="Lihat password"
            aria-pressed="false"
            class="absolute inset-y-0 right-0 flex h-12 w-12 items-center justify-center rounded-r-input text-maroon hover:bg-blush-light"
        >
            <span data-password-icon class="inline-flex" aria-hidden="true">
                <i data-lucide="eye" class="h-5 w-5" aria-hidden="true"></i>
            </span>
        </button>
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-text-muted">{{ $hint }}</p>
    @endif

    <p
        id="{{ $id }}-error"
        data-field-error="{{ $name }}"
        @if (! $error) hidden @endif
        class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
    >
        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
        <span data-field-error-message>{{ $error }}</span>
    </p>
</div>
