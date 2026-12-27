@props([
    'label',
    'name',
    'options' => [],
    'selected' => null,
    'id' => null,
    'required' => false,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
])

@php
    $id = $id ?? $name;
    $nilaiTerpilih = old($name, $selected);
    $describedBy = trim(($hint ? $id.'-hint' : '').' '.($error ? $id.'-error' : ''));
@endphp

{{-- CMP-02 Selects: label di atas, tinggi 48 px, opsi kosong yang jelas, error di bawah field. --}}
<div class="w-full">
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-text">
        {{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif
    </label>

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($required) required aria-required="true" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon '.($error ? 'border-danger' : 'border-border')]) }}
    >
        @if ($options === [])
            <option value="" disabled selected>Tidak ada pilihan tersedia</option>
        @else
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($options as $nilai => $labelOpsi)
                <option value="{{ $nilai }}" @selected((string) $nilaiTerpilih === (string) $nilai)>
                    {{ $labelOpsi }}
                </option>
            @endforeach
        @endif
    </select>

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
