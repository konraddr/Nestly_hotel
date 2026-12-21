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

    $mapHotels = $hotels
        ->filter(fn ($hotel) => filled($hotel->latitude) && filled($hotel->longitude))
        ->map(function ($hotel) use ($staySearch) {
            $query = array_filter([
                'check_in' => $staySearch['check_in'] ?? null,
                'check_out' => $staySearch['check_out'] ?? null,
                'guests' => $staySearch['guests'] ?? null,
            ], fn ($value) => filled($value));

            $url = route('hotels.show', $hotel);
            if ($query !== []) {
                $url .= '?'.http_build_query($query);
            }

            $price = $hotel->rooms->min('price_per_night');

            return [
                'id' => $hotel->id,
                'name' => $hotel->name,
                'lat' => (float) $hotel->latitude,
                'lng' => (float) $hotel->longitude,
                'price' => $price !== null ? (float) $price : null,
                'url' => $url,
            ];
        })
        ->values();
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
            <div id="hotels-map" class="map" data-hotels='@json($mapHotels)'></div>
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
@endpush
