@props([
    'variant' => 'primary',   // primary | ghost | danger | text
    'size' => null,           // small
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconOnly' => false,
])
@php
    $classes = match ($variant) {
        'ghost' => 'ghost-button',
        'danger' => 'danger-button',
        'text' => 'text-link',
        default => 'primary-button',
    };
    if ($size === 'small') {
        $classes .= ' small';
    }
    if ($iconOnly) {
        $classes = 'icon-only';
    }
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$size === 'small' ? 14 : 16" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$size === 'small' ? 14 : 16" />@endif
        {{ $slot }}
    </button>
@endif
