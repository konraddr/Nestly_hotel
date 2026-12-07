@props([
    'id',
    'title',
    'size' => 'md', // sm | md | lg
])
<div class="modal-backdrop" id="{{ $id }}" hidden>
    <div class="modal {{ $size }}" role="dialog" aria-modal="true" aria-label="{{ $title }}" {{ $attributes }}>
        <div class="modal-head">
            <h2>{{ $title }}</h2>
            <button type="button" class="icon-only" data-modal-close aria-label="Zamknij">
                <x-ui.icon name="close" :size="18" />
            </button>
        </div>
        {{ $slot }}
        @isset($actions)
            <div class="modal-actions">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
