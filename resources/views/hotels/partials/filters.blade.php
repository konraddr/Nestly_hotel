{{-- Filtry typu obiektu + gwarancja Nestly (T46) --}}
@php
    $typeFilters = [
        '' => 'Wszystkie',
        'apartament' => 'Apartamenty',
        'hotel' => 'Hotele',
        'dom' => 'Domy',
        'pokoj' => 'Pokoje',
    ];
    $currentType = (string) request('type', '');
@endphp

{{-- Style pigułek dla <a> (makieta ma button; tu linki zachowują query) --}}
@once
    <style>
        .categories a {
            height: 36px;
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            padding: 0 15px;
            border: 1px solid var(--line, #e5e7eb);
            border-radius: 999px;
            background: #fff;
            color: var(--text, #374151);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s;
            white-space: nowrap;
        }
        .categories a:hover {
            border-color: #9ca3af;
        }
        .categories a.active {
            border-color: var(--ink, #111827);
            background: var(--ink, #111827);
            color: #fff;
        }
    </style>
@endonce

<div class="categories" role="list">
    @foreach ($typeFilters as $value => $label)
        @php
            $url = request()->fullUrlWithQuery([
                'type' => $value === '' ? null : $value,
                'page' => null,
            ]);
            $active = $value === '' ? $currentType === '' : $currentType === $value;
        @endphp
        <a href="{{ $url }}"
           role="listitem"
           class="{{ $active ? 'active' : '' }}"
           @if ($active) aria-current="true" @endif>
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="trust-note">
    <x-ui.icon name="shield" :size="16" />
    <span>
        <strong>Gwarancja Nestly:</strong> każdy obiekt jest weryfikowany, a płatność trafia
        do gospodarza dopiero po zameldowaniu.
    </span>
</div>
