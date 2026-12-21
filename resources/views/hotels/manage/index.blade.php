@extends('layouts.host')

@section('title', 'Moje obiekty')
@section('route', 'host')

@section('panel')
@php
    use App\Enums\BookingStatus;
    use Illuminate\Support\Facades\Route;

    $money = fn ($amount): string => number_format((float) $amount, 0, ',', ' ').' zł';
    $ratingLabel = $stats['average_rating'] !== null
        ? number_format($stats['average_rating'], 2, ',', '')
        : '–';
    $guestName = function ($booking): string {
        $user = $booking->user;
        if ($user === null) {
            return 'Gość';
        }

        return trim($user->name.' '.($user->last_name ?? '')) ?: 'Gość';
    };
    $guestInitials = function ($booking) use ($guestName): string {
        $parts = preg_split('/\s+/', $guestName($booking)) ?: [];
        $letters = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : '?';
    };
    $editUrl = function ($hotel): string {
        if (Route::has('manage.wizard.edit')) {
            return route('manage.wizard.edit', $hotel);
        }

        return route('manage.hotels.edit', $hotel);
    };
    $addPropertyUrl = Route::has('manage.wizard.step')
        ? route('manage.wizard.step', ['step' => 1])
        : (Route::has('manage.hotels.create') ? route('manage.hotels.create') : null);
@endphp

    <x-ui.page-title
        eyebrow="Panel gospodarza"
        title="Moje obiekty"
        text="Zarządzaj ofertami, rezerwacjami i przychodami."
    >
        <x-slot:actions>
            @if (auth()->user()->canCreateHotel() && $addPropertyUrl)
                <x-ui.button :href="$addPropertyUrl" icon="plus">Dodaj obiekt</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-title>

    <div class="stats-grid">
        <x-ui.stat
            icon="wallet"
            label="Przychód (bieżący miesiąc)"
            :value="$money($stats['revenue_this_month'])"
            :hint="$stats['bookings_this_month'].' '.($stats['bookings_this_month'] === 1 ? 'rezerwacja' : 'rezerwacji')"
        />
        <x-ui.stat
            icon="chart"
            label="Średnie obłożenie"
            :value="$stats['occupancy_percent'].'%'"
            hint="Zarezerwowane noce / dostępne noce"
        />
        <x-ui.stat
            icon="calendar"
            label="Dzisiejsze zameldowania"
            :value="(string) $stats['check_ins_today']->count()"
            :hint="$stats['check_outs_today']->count().' wymeldowań'"
        />
        <x-ui.stat
            icon="star"
            label="Średnia ocena"
            :value="$ratingLabel"
            :hint="$stats['reviews_count'].' '.($stats['reviews_count'] === 1 ? 'opinia' : 'opinii')"
        />
    </div>

    <div class="dashboard-row">
        <section class="panel">
            <div class="panel-head">
                <h2>Dzisiaj w obiektach</h2>
            </div>

            @if ($stats['check_ins_today']->isEmpty() && $stats['check_outs_today']->isEmpty())
                <p class="panel-empty">
                    <x-ui.icon name="calendar" :size="16" />
                    Brak zameldowań i wymeldowań na dziś
                </p>
            @else
                @if ($stats['check_ins_today']->isNotEmpty())
                    <h3 class="muted small" style="margin:0 0 10px">Zameldowania</h3>
                    <div class="table" style="margin-bottom:18px">
                        <div class="table-row head" style="grid-template-columns:1.6fr 1.2fr 1fr 0.9fr">
                            <span>Gość</span>
                            <span>Obiekt</span>
                            <span>Pokój</span>
                            <span>Status</span>
                        </div>
                        @foreach ($stats['check_ins_today'] as $booking)
                            <div class="table-row" style="grid-template-columns:1.6fr 1.2fr 1fr 0.9fr">
                                <span class="person">
                                    <span class="avatar sm">{{ $guestInitials($booking) }}</span>
                                    <span>
                                        <strong>{{ $guestName($booking) }}</strong>
                                        <small>{{ $booking->check_in->format('d.m.Y') }} – {{ $booking->check_out->format('d.m.Y') }}</small>
                                    </span>
                                </span>
                                <span class="truncate">{{ $booking->room->hotel->name }}</span>
                                <span>{{ $booking->room->name }}</span>
                                <span>
                                    <x-ui.pill :color="$booking->status === BookingStatus::Pending ? 'amber' : 'green'">
                                        {{ $booking->status->label() }}
                                    </x-ui.pill>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($stats['check_outs_today']->isNotEmpty())
                    <h3 class="muted small" style="margin:0 0 10px">Wymeldowania</h3>
                    <div class="table">
                        <div class="table-row head" style="grid-template-columns:1.6fr 1.2fr 1fr 0.9fr">
                            <span>Gość</span>
                            <span>Obiekt</span>
                            <span>Pokój</span>
                            <span>Status</span>
                        </div>
                        @foreach ($stats['check_outs_today'] as $booking)
                            <div class="table-row" style="grid-template-columns:1.6fr 1.2fr 1fr 0.9fr">
                                <span class="person">
                                    <span class="avatar sm">{{ $guestInitials($booking) }}</span>
                                    <span>
                                        <strong>{{ $guestName($booking) }}</strong>
                                        <small>{{ $booking->check_in->format('d.m.Y') }} – {{ $booking->check_out->format('d.m.Y') }}</small>
                                    </span>
                                </span>
                                <span class="truncate">{{ $booking->room->hotel->name }}</span>
                                <span>{{ $booking->room->name }}</span>
                                <span>
                                    <x-ui.pill :color="$booking->status === BookingStatus::Completed ? 'gray' : 'green'">
                                        {{ $booking->status->label() }}
                                    </x-ui.pill>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>

        @includeIf('manage.partials.booking-requests')
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>
                Oferty <span class="muted">({{ $hotels->count() }})</span>
            </h2>
            @if (auth()->user()->canCreateHotel() && $addPropertyUrl)
                <x-ui.button :href="$addPropertyUrl" variant="ghost" size="small" icon="plus">Dodaj</x-ui.button>
            @endif
        </div>

        @if ($hotels->isEmpty())
            <x-ui.empty icon="home" title="Brak obiektów" text="Dodaj pierwszy obiekt, aby zacząć przyjmować gości.">
                @if (auth()->user()->canCreateHotel() && $addPropertyUrl)
                    <x-ui.button :href="$addPropertyUrl" icon="plus">Dodaj obiekt</x-ui.button>
                @endif
            </x-ui.empty>
        @else
            <div class="property-list">
                @foreach ($hotels as $hotel)
                    @php
                        $links = $ownerLinksByHotel[$hotel->id] ?? [];
                        $photo = $hotel->photos->first();
                        $minPrice = $hotel->rooms->min('price_per_night');
                    @endphp
                    <article class="property-row">
                        @if ($photo)
                            <img src="{{ $photo->url() }}" alt="{{ $hotel->name }}">
                        @else
                            <div class="property-photo-placeholder" aria-hidden="true" style="width:112px;height:84px;border-radius:12px;background:#f3f4f6"></div>
                        @endif

                        <div class="property-info">
                            <div class="property-title">
                                <h3>{{ $hotel->name }}</h3>
                                {{-- T86: prawdziwy status oferty (wcześniej zawsze „Aktywny”) --}}
                                @php
                                    $hotelStatus = $hotel->status ?? \App\Enums\HotelStatus::Published;
                                    [$statusColor, $statusText] = match ($hotelStatus) {
                                        \App\Enums\HotelStatus::Published => ['green', 'Aktywny'],
                                        \App\Enums\HotelStatus::Pending => ['amber', 'Czeka na weryfikację'],
                                        \App\Enums\HotelStatus::Blocked => ['red', 'Wyłączony przez administratora'],
                                        default => ['gray', 'Szkic'],
                                    };
                                @endphp
                                <x-ui.pill :color="$statusColor">
                                    <i></i>
                                    {{ $statusText }}
                                </x-ui.pill>
                            </div>
                            <p class="muted small">
                                <x-ui.icon name="pin" :size="13" />
                                {{ $hotel->city }}@if ($hotel->property_type) · {{ $hotel->property_type->label() }}@endif
                            </p>
                            <div class="property-metrics">
                                <span>
                                    <small>Pokoje</small>
                                    <b>{{ $hotel->rooms_count }}</b>
                                </span>
                                <span>
                                    <small>Udogodnienia</small>
                                    <b>{{ $hotel->amenities_count }}</b>
                                </span>
                            </div>
                        </div>

                        <div class="property-price">
                            <small>Cena od</small>
                            <span class="price-value">
                                @if ($minPrice !== null)
                                    {{ number_format((float) $minPrice, 0, ',', ' ') }} zł
                                @else
                                    –
                                @endif
                            </span>
                        </div>

                        <div class="property-actions">
                            <x-ui.button
                                :href="route('hotels.show', $hotel)"
                                icon-only
                                icon="eye"
                                class="bordered"
                                title="Podgląd"
                                aria-label="Podgląd"
                            />

                            @if ($links['hotel'] ?? false)
                                <x-ui.button
                                    :href="$editUrl($hotel)"
                                    icon-only
                                    icon="edit"
                                    class="bordered"
                                    title="Edytuj"
                                    aria-label="Edytuj"
                                />
                            @endif

                            @if ($links['rooms'] ?? false)
                                <x-ui.button
                                    :href="route('manage.rooms.index', $hotel)"
                                    variant="ghost"
                                    size="small"
                                >Pokoje</x-ui.button>
                            @endif

                            @if ($links['bookings'] ?? false)
                                <x-ui.button
                                    :href="route('manage.hotels.bookings.index', $hotel)"
                                    variant="ghost"
                                    size="small"
                                >Rezerwacje</x-ui.button>
                            @endif

                            @if ($links['photos'] ?? false)
                                <x-ui.button
                                    :href="route('manage.hotels.photos.index', $hotel)"
                                    variant="ghost"
                                    size="small"
                                >Zdjęcia</x-ui.button>
                            @endif

                            @if ($links['workers'] ?? false)
                                <x-ui.button
                                    :href="route('manage.hotels.workers.index', $hotel)"
                                    variant="ghost"
                                    size="small"
                                >Pracownicy</x-ui.button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
