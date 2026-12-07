@props([
    'title' => null,
    'text' => null,
    'class' => '',
])
<section {{ $attributes->merge(['class' => trim('panel '.$class)]) }}>
    @if ($title)
        <div class="panel-head">
            <div>
                <h2>{{ $title }}</h2>
                @if ($text)
                    <p class="muted">{{ $text }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
