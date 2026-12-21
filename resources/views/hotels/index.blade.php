@extends('layouts.nestly')

@section('title', 'Noclegi')
@section('route', 'explore')

@php
    $sortOptions = [
        'name_asc' => 'Nazwa A–Z',
        'name_desc' => 'Nazwa Z–A',
        'city_asc' => 'Miasto A–Z',
        'city_desc' => 'Miasto Z–A',
    ];
    $currentSort = request('sort');
    $currentSortLabel = $sortOptions[$currentSort] ?? 'Najnowsze';

    $cityLabel = request('city') ?: (request('q') ?: 'Wszędzie');
    $checkIn = $staySearch['check_in'] ?? null;
    $checkOut = $staySearch['check_out'] ?? null;
    $dateBits = [];
    if ($checkIn && $checkOut) {
        $dateBits[] = \Illuminate\Support\Carbon::parse($checkIn)->format('d.m').' – '.\Illuminate\Support\Carbon::parse($checkOut)->format('d.m.Y');
    } elseif ($checkIn) {
        $dateBits[] = \Illuminate\Support\Carbon::parse($checkIn)->format('d.m.Y');
    }

    $metaParts = [$hotels->total().' '.($hotels->total() === 1 ? 'obiekt' : 'obiektów'), $cityLabel];
    if ($dateBits !== []) {
        $metaParts[] = $dateBits[0];
    }

    $headingCity = request('city') ?: request('q');
    $heading = $headingCity
        ? 'Noclegi – '.$headingCity
        : 'Noclegi w całej Polsce';
@endphp

@section('content')
    @includeIf('hotels.partials.search-bar')

    <main class="split">
        <section class="results">
            <div class="results-head">
                <div>
                    <p>{{ implode(' · ', $metaParts) }}</p>
                    <h1>{{ $heading }}</h1>
                </div>

                <div class="sort-anchor" data-dropdown>
                    <button type="button" class="sort" data-dropdown-toggle aria-haspopup="menu">
                        Sortuj: <strong>{{ $currentSortLabel }}</strong>
                        <x-ui.icon name="chevron" :size="14" />
                    </button>
                    <div class="sort-menu" role="menu" data-dropdown-menu hidden>
                        @foreach ($sortOptions as $value => $label)
                            <a href="{{ request()->fullUrlWithQuery(['sort' => $value]) }}"
                               role="menuitem"
                               class="{{ $currentSort === $value ? 'current' : '' }}">
                                {{ $label }}
                                @if ($currentSort === $value)
                                    <x-ui.icon name="check" :size="14" />
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            @includeIf('hotels.partials.filters')

            @if ($hotels->isEmpty())
                <x-ui.empty icon="search" title="Brak obiektów" text="Zmień kryteria wyszukiwania." />
            @else
                <div class="listing-grid">
                    @foreach ($hotels as $hotel)
                        @include('hotels.partials.listing-card', [
                            'hotel' => $hotel,
                            'staySearch' => $staySearch,
                        ])
                    @endforeach
                </div>

                <div style="margin-top:28px">
                    {{ $hotels->links('vendor.pagination.nestly') }}
                </div>
            @endif
        </section>

        <aside class="map-panel" aria-label="Mapa obiektów">
            <div class="map-wrap">
                <div id="hotels-map" class="map" data-hotels='@json($mapHotels ?? [])'></div>

                {{-- T84: legenda mapy cieplnej gęstości obiektów --}}
                <div class="heat-legend" data-heat-legend hidden>
                    <strong>Gęstość obiektów</strong>
                    <span class="heat-legend-bar"></span>
                    <span class="heat-legend-values">
                        <span>min <b data-heat-min>0</b></span>
                        <span>max <b data-heat-max>0</b></span>
                    </span>
                </div>
            </div>
        </aside>
    </main>
@endsection

@push('styles')
    @include('partials.leaflet-assets', ['includeJs' => false])
    <style>
        .listing-card-link {
            display: block;
            color: inherit;
            text-decoration: none;
        }

        .sort-menu a {
            width: 100%;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 10px;
            border-radius: 9px;
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .sort-menu a:hover,
        .sort-menu a.current {
            background: var(--soft);
            color: var(--ink);
        }

        #hotels-map {
            width: 100%;
            height: 100%;
        }

        .map-wrap {
            position: relative;
            height: 100%;
        }


        /* wizytówka obiektu po kliknięciu ceny na mapie (T84) */
        .leaflet-popup.map-card-popup .leaflet-popup-content-wrapper {
            padding: 0;
            overflow: hidden;
            border-radius: 18px;
            box-shadow: 0 14px 34px rgba(17, 24, 39, 0.22);
        }

        .leaflet-popup.map-card-popup .leaflet-popup-content {
            width: 250px !important;
            margin: 0;
        }

        .leaflet-popup.map-card-popup .leaflet-popup-close-button {
            top: 8px;
            right: 8px;
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.92);
            color: var(--ink);
            font-size: 18px;
        }

        .map-card img,
        .map-card .map-card-noimg {
            width: 100%;
            height: 130px;
            display: block;
            object-fit: cover;
            background: var(--soft);
        }

        .map-card-body {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 12px 14px 14px;
            font-family: "Plus Jakarta Sans", sans-serif;
        }

        .map-card-type {
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .map-card-body h4 {
            margin: 0;
            color: var(--ink);
            font-size: 15px;
            font-weight: 800;
            line-height: 1.25;
        }

        .map-card-place {
            margin: 0 !important;
            color: var(--muted);
            font-size: 12px;
        }

        .map-card-meta {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-top: 4px;
            font-size: 12px;
        }

        .map-card-meta strong {
            color: var(--ink);
            font-size: 16px;
        }

        .map-card-meta .rating {
            color: var(--text);
            font-weight: 700;
        }

        .map-card .primary-button {
            width: 100%;
            margin-top: 8px;
            color: #fff !important;
            text-decoration: none;
        }

        .leaflet-price-pin-wrap .price-pin.is-active {
            background: var(--ink);
            color: #fff;
        }

        .heat-legend {
            position: absolute;
            left: 14px;
            bottom: 14px;
            z-index: 500;
            width: 190px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 10px 12px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 6px 18px rgba(17, 24, 39, 0.12);
            font-size: 12px;
        }

        .heat-legend[hidden] {
            display: none;
        }

        .heat-legend strong {
            color: var(--ink);
            font-size: 12px;
        }

        .heat-legend-bar {
            height: 10px;
            border-radius: 999px;
            background: linear-gradient(90deg, #2563eb, #06b6d4, #84cc16, #facc15, #f97316, #dc2626);
        }

        .heat-legend-values {
            display: flex;
            justify-content: space-between;
            color: var(--muted);
        }

        .heat-legend-values b {
            color: var(--ink);
        }



        .leaflet-price-pin-wrap {
            background: transparent !important;
            border: none !important;
        }

        .leaflet-price-pin-wrap .price-pin {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            text-decoration: none;
            --zoom: 1;
            cursor: pointer;
            pointer-events: auto;
        }

        .leaflet-price-pin-wrap .price-pin:hover,
        .leaflet-price-pin-wrap .price-pin:focus-visible {
            background: var(--ink);
            color: #fff;
        }

        .leaflet-container {
            z-index: 0;
            width: 100%;
            height: 100%;
            border-radius: inherit;
        }
    </style>
@endpush

@push('scripts')
    @include('partials.leaflet-assets', ['includeJs' => true])
    <script src="{{ asset('js/hotels-map-list.js') }}"></script>
    <script src="{{ asset('js/hotels-heatmap.js') }}"></script>
@endpush
