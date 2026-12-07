@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
])
<div {{ $attributes->merge(['class' => 'stat']) }}>
    @if ($icon)
        <span class="stat-icon neutral">
            <x-ui.icon :name="$icon" :size="18" />
        </span>
    @endif
    <p>{{ $label }}</p>
    <strong>{{ $value }}</strong>
    @if ($hint)
        <small>{{ $hint }}</small>
    @endif
</div>
