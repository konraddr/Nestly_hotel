@extends('layouts.host')

@section('title', 'Raporty')
@section('route', 'reports')

@section('panel')
@php
    $money = fn ($amount): string => number_format((float) $amount, 0, ',', ' ').' zł';
    $moneyExact = fn ($amount): string => number_format((float) $amount, 2, ',', ' ').' zł';
    $exportQuery = array_filter([
        'period' => $period,
        'hotel_id' => $hotelId,
    ], fn ($value) => $value !== null && $value !== '');
    $revenueValues = array_map(fn ($row) => $row['revenue'], $rows);
    $maxRevenue = max(1, ...($revenueValues === [] ? [0] : $revenueValues));
    $chartCount = max(1, count($chart));
    $showEvery = $chartCount > 16 ? 5 : 1;
@endphp

    <x-ui.page-title
        eyebrow="Konto"
        title="Raporty"
        text="Przychody, obłożenie i wyniki obiektów w wybranym okresie."
    >
        <x-slot:actions>
            <x-ui.button variant="ghost" icon="receipt" type="button" onclick="window.print()">
                Drukuj
            </x-ui.button>
            <x-ui.button :href="route('manage.analytics.export', $exportQuery)" icon="download">
                Eksportuj CSV
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-title>

    <div class="report-toolbar">
        <div class="segmented">
            @foreach (['30d' => 'Ostatnie 30 dni', 'month' => 'Ten miesiąc', 'year' => 'Ten rok'] as $value => $label)
                <a
                    href="{{ route('manage.analytics.index', array_filter(['period' => $value, 'hotel_id' => $hotelId])) }}"
                    class="{{ $period === $value ? 'current' : '' }}"
                >{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('manage.analytics.index') }}" class="report-hotel-filter">
            <input type="hidden" name="period" value="{{ $period }}">
            <label class="field">
                <span>Obiekt</span>
                <select name="hotel_id" onchange="this.form.submit()">
                    <option value="">Wszystkie obiekty</option>
                    @foreach ($hotels as $hotel)
                        <option value="{{ $hotel->id }}" @selected((int) $hotelId === (int) $hotel->id)>{{ $hotel->name }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>

    <p class="muted small report-period-note">
        {{ $periodLabel }} · {{ $rangeStart->format('d.m.Y') }} – {{ $rangeEnd->format('d.m.Y') }}
        · {{ $hotelId ? '1 obiekt' : $hotels->count().' obiektów' }}
    </p>

    <div class="stats-grid">
        <x-ui.stat icon="wallet" label="Przychód" :value="$money($totals['revenue'])" hint="opłacone rezerwacje w okresie" />
        <x-ui.stat icon="calendar" label="Rezerwacje" :value="(string) $totals['bookings']" :hint="$totals['nights'].' nocy'" />
        <x-ui.stat icon="chart" label="Obłożenie" :value="$totals['occupancy'].'%'" hint="zarezerwowane noce / dostępne noce" />
        <x-ui.stat icon="card" label="Średnia cena za noc" :value="$moneyExact($totals['adr'])" hint="przychód / noce" />
    </div>

    <section class="panel chart-panel">
        <div class="panel-head">
            <h2>Przychody</h2>
            <span class="muted small">{{ $chartCaption }}</span>
        </div>
        @if (collect($chart)->sum('value') <= 0)
            <p class="panel-empty">Brak opłaconych przychodów w tym okresie</p>
        @else
            <div class="bar-chart report-bars">
                @foreach ($chart as $index => $bucket)
                    <div class="{{ $bucket['current'] ? 'current' : '' }}">
                        <span class="bar-value">
                            {{ $bucket['value'] >= 1000 ? number_format($bucket['value'] / 1000, 1, ',', '').'k' : number_format($bucket['value'], 0, ',', ' ') }}
                        </span>
                        <i style="height: {{ $bucket['height'] }}%"></i>
                        <small>
                            @if ($index % $showEvery === 0 || $bucket['current'])
                                {{ $bucket['label'] }}
                            @endif
                        </small>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Wyniki według obiektu</h2>
        </div>

        @if ($rows === [])
            <x-ui.empty icon="home" title="Brak obiektów" text="Gdy pojawią się obiekty i rezerwacje, zobaczysz tu wyniki." />
        @else
            <div class="table report-table">
                <div class="table-row head">
                    <span>Obiekt</span>
                    <span>Rezerwacje</span>
                    <span>Noce</span>
                    <span>Obłożenie</span>
                    <span>Przychód</span>
                </div>
                @foreach ($rows as $row)
                    @php
                        $photo = $row['hotel']->photos->first();
                    @endphp
                    <div class="table-row">
                        <span class="person">
                            @if ($photo)
                                <img src="{{ $photo->url() }}" alt="">
                            @endif
                            <span>
                                <strong>{{ $row['hotel']->name }}</strong>
                                <small>{{ $row['hotel']->city }}</small>
                            </span>
                        </span>
                        <span>{{ $row['bookings'] }}</span>
                        <span>{{ $row['nights'] }}</span>
                        <span>
                            <span class="meter">
                                <i style="width: {{ $row['occupancy'] }}%"></i>
                            </span>
                            {{ $row['occupancy'] }}%
                        </span>
                        <span class="revenue-cell">
                            <strong>{{ $money($row['revenue']) }}</strong>
                            <span class="meter coral">
                                <i style="width: {{ (int) round(($row['revenue'] / $maxRevenue) * 100) }}%"></i>
                            </span>
                        </span>
                    </div>
                @endforeach
                <div class="table-row total">
                    <span>Razem</span>
                    <span>{{ $totals['bookings'] }}</span>
                    <span>{{ $totals['nights'] }}</span>
                    <span>{{ $totals['occupancy'] }}%</span>
                    <span><strong>{{ $money($totals['revenue']) }}</strong></span>
                </div>
            </div>
        @endif
    </section>
@endsection
