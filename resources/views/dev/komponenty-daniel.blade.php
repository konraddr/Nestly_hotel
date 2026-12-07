{{-- Galeria komponentów Daniela (T42) – dołączana na /komponenty przez @includeIf --}}
@php
    $iconNames = [
        'logo', 'plus', 'chat', 'bell', 'search', 'pin', 'calendar', 'users', 'sparkles', 'sliders',
        'wifi', 'pool', 'parking', 'snow', 'coffee', 'star', 'heart', 'chevron', 'left', 'right',
        'shield', 'crown', 'suitcase', 'home', 'inbox', 'flag', 'card', 'settings', 'logout', 'map',
        'list', 'minus', 'locate', 'close', 'trend', 'check', 'clock', 'upload', 'trash', 'edit',
        'eye', 'pause', 'play', 'download', 'send', 'alert', 'image', 'bed', 'bath', 'lock',
        'globe', 'mail', 'phone', 'user', 'grid', 'chart', 'building', 'door', 'compass', 'wallet',
        'receipt', 'zap', 'smartphone', 'info', 'arrowRight', 'kitchen', 'paw', 'tv',
    ];
@endphp

<section class="panel" style="margin-top:24px">
    <div class="panel-head"><h2>Daniel · ikony, komunikaty, paginacja</h2></div>

    <h3 style="margin:0 0 12px">Ikony ({{ count($iconNames) }})</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(108px,1fr));gap:12px">
        @foreach ($iconNames as $iconName)
            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;padding:14px 8px;border:1px solid var(--line,#e5e7eb);border-radius:12px">
                <x-ui.icon :name="$iconName" :size="22" />
                <small class="muted" style="font-size:11px;text-align:center">{{ $iconName }}</small>
            </div>
        @endforeach
    </div>

    <h3 style="margin:28px 0 12px">Komunikaty (toast)</h3>
    <p class="muted" style="margin:0 0 12px">Przykłady markup jak w <code>&lt;x-ui.flash /&gt;</code> (bez auto-zniku).</p>
    <div style="display:flex;flex-direction:column;gap:10px;align-items:flex-start">
        <div class="toast success">
            <x-ui.icon name="check" :size="16" />
            Profil zapisany pomyślnie
        </div>
        <div class="toast info">
            <x-ui.icon name="info" :size="16" />
            Status: weryfikacja konta w toku
        </div>
        <div class="toast error">
            <x-ui.icon name="alert" :size="16" />
            Popraw zaznaczone pola
        </div>
    </div>

    <h3 style="margin:28px 0 12px">Paginacja Nestly</h3>
    <p class="muted" style="margin:0 0 12px">Użycie: <code>&#123;&#123; $hotels-&gt;links('vendor.pagination.nestly') &#125;&#125;</code></p>
    <nav class="nestly-pagination" role="navigation" aria-label="Przykład paginacji" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px">
        <a href="#" class="ghost-button small">Poprzednia</a>
        <a href="#" class="ghost-button small">1</a>
        <span class="primary-button small" aria-current="page">2</span>
        <a href="#" class="ghost-button small">3</a>
        <span class="ghost-button small" aria-disabled="true">…</span>
        <a href="#" class="ghost-button small">8</a>
        <a href="#" class="ghost-button small">Następna</a>
    </nav>
</section>
