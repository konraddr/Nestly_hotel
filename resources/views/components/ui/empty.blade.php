@props([
    'icon' => 'check',
    'title' => null,
    'text' => null,
])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <x-ui.icon :name="$icon" :size="22" />
    @if ($title)
        <strong>{{ $title }}</strong>
    @endif
    @if ($text)
        <span>{{ $text }}</span>
    @endif
    {{ $slot }}
</div>
