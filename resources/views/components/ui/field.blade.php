@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'options' => [],
    'placeholder' => null,
    'hint' => null,
    'required' => false,
    'span2' => false,
    'max' => null,      // T90: limit znaków (maxlength + licznik)
])
@php
    $fieldValue = old($name, $value);
    $errorKey = $name ? str_replace(['[]', '[', ']'], ['', '.', ''], $name) : null;
    $hasError = $errorKey && isset($errors) && $errors->has($errorKey);
    $classes = 'field'.($span2 ? ' span-2' : '').($hasError ? ' has-error' : '');
@endphp
<label {{ $attributes->merge(['class' => $classes]) }}>
    @if ($label)
        <span>{{ $label }}@if ($required) *@endif</span>
    @endif

    @if ($type === 'textarea')
        <textarea
            name="{{ $name }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            rows="3"
            @if ($max) maxlength="{{ $max }}" data-char-limit @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorKey }}-error" @endif
        >{{ $fieldValue }}</textarea>
    @elseif ($type === 'select')
        <select name="{{ $name }}" @if ($required) required @endif @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorKey }}-error" @endif>
            @if ($placeholder)
                <option value="" disabled @selected($fieldValue === null || $fieldValue === '')>{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $fieldValue === (string) $optionValue)>
                    {{ $optionLabel }}
                </option>
            @endforeach
        </select>
    @else
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            value="{{ $fieldValue }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if ($max) maxlength="{{ $max }}" data-char-limit @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorKey }}-error" @endif
        >
    @endif

    @if ($max && $type !== 'select')
        <small class="field-counter" data-char-counter>{{ mb_strlen((string) $fieldValue) }} / {{ $max }}</small>
    @endif

    @if ($hint)
        <small>{{ $hint }}</small>
    @endif

    @if ($hasError)
        <small class="field-error" id="{{ $errorKey }}-error" role="alert">
            <x-ui.icon name="alert" :size="13" />
            {{ $errors->first($errorKey) }}
        </small>
    @endif
</label>
