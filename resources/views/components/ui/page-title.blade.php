@props([
    'eyebrow' => null,
    'title',
    'text' => null,
])
<div {{ $attributes->merge(['class' => 'page-title']) }}>
    <div>
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $title }}</h1>
        @if ($text)
            <p>{{ $text }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="page-actions">
            {{ $actions }}
        </div>
    @endisset
</div>
