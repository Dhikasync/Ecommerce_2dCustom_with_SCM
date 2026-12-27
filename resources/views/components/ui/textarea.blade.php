@props([
    'label',
    'name',
    'id' => null,
    'required' => false,
    'rows' => 4,
    'hint' => null,
    'error' => null,
    'value' => null,
])

@php
    $id = $id ?? $name;
    $describedBy = trim(($hint ? $id.'-hint' : '').' '.($error ? $id.'-error' : ''));
@endphp

{{-- CMP-02 Textarea: label di atas, radius 12 px, error di bawah field. --}}
<div class="w-full">
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-text">
        {{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif
    </label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required aria-required="true" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'w-full rounded-input border bg-white px-4 py-3 text-base text-text placeholder:text-text-muted focus:border-maroon '.($error ? 'border-danger' : 'border-border')]) }}
    >{{ old($name, $value) }}</textarea>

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
