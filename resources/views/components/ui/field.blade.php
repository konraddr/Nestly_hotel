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
])
@php
    $fieldValue = old($name, $value);
    $classes = 'field'.($span2 ? ' span-2' : '');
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
        >{{ $fieldValue }}</textarea>
    @elseif ($type === 'select')
        <select name="{{ $name }}" @if ($required) required @endif>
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
        >
    @endif

    @if ($hint)
        <small>{{ $hint }}</small>
    @endif

    @error($name)
        <small style="color:#b91c1c;align-self:flex-start">{{ $message }}</small>
    @enderror
</label>
