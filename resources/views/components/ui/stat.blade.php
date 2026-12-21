@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'neutral',
])
<div {{ $attributes->merge(['class' => 'stat']) }}>
    @if ($icon)
        <span class="stat-icon {{ $tone }}">
            <x-ui.icon :name="$icon" :size="18" />
        </span>
    @endif
    <p>{{ $label }}</p>
    <strong>{{ $value }}</strong>
    @if ($hint)
        <small>{{ $hint }}</small>
    @endif
</div>
