@props([
    'label',
    'name',
    'type' => 'text',
    'id' => null,
    'required' => false,
    'autocomplete' => null,
    'inputmode' => null,
    'hint' => null,
    'error' => null,
])

@php
    $id = $id ?? $name;
    $describedBy = trim(($hint ? $id.'-hint' : '').' '.($error ? $id.'-error' : ''));
@endphp

{{-- CMP-02 Inputs: label di atas, tinggi 48 px, radius 12 px, error di bawah field. --}}
<div class="w-full">
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-text">
        {{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif
    </label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($required) required aria-required="true" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'h-12 w-full rounded-input border bg-white px-4 text-base text-text placeholder:text-text-muted focus:border-maroon '.($error ? 'border-danger' : 'border-border')]) }}
    >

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
