@extends('layouts.host')

@section('title', 'Rezerwacje — '.$hotel->name)
@section('route', 'host')

@section('panel')
    <x-ui.page-title
        eyebrow="Panel gospodarza"
        title="Rezerwacje gości"
        :text="$hotel->name"
    />

    <x-ui.panel>
        <nav class="booking-filters" aria-label="Filtruj rezerwacje">
            @foreach ([
                'all' => 'Wszystkie',
                'pending' => 'Oczekujące',
                'active' => 'Aktywne',
                'completed' => 'Zakończone',
                'cancelled' => 'Anulowane',
            ] as $value => $label)
                <a
                    href="{{ route('manage.hotels.bookings.index', ['hotel' => $hotel, 'status' => $value]) }}"
                    @class(['booking-filter', 'current' => $statusFilter === $value])
                    @if ($statusFilter === $value) aria-current="page" @endif
                >
                    {{ $label }}
                    <span>{{ $statusCounts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($bookings->isEmpty())
            <x-ui.empty
                icon="calendar"
                title="Brak rezerwacji"
                text="W tym obiekcie nie ma rezerwacji o wybranym statusie."
            />
        @else
            <div class="booking-table-scroll" role="region" aria-label="Rezerwacje gości" tabindex="0">
                <div class="booking-table" role="table" aria-label="Lista rezerwacji">
                    <div class="booking-table-row booking-table-head" role="row">
                        <span role="columnheader">Gość</span>
                        <span role="columnheader">Pokój</span>
                        <span role="columnheader">Termin</span>
                        <span role="columnheader">Kwota</span>
                        <span role="columnheader">Status</span>
                        <span role="columnheader">Płatność</span>
                        <span role="columnheader">Akcje</span>
                    </div>
                    @foreach ($bookings as $booking)
                        @php
                            $guestName = trim(($booking->user->name ?? '').' '.($booking->user->last_name ?? ''));
                            $guestInitials = collect(preg_split('/\s+/', $guestName) ?: [])
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                            $statusColor = match ($booking->status) {
                                \App\Enums\BookingStatus::Pending => 'amber',
                                \App\Enums\BookingStatus::Active => 'green',
                                \App\Enums\BookingStatus::Completed => 'gray',
                                \App\Enums\BookingStatus::Cancelled => 'red',
                            };
                            $paymentColor = match ($booking->payment_status) {
                                \App\Enums\PaymentStatus::Pending => 'amber',
                                \App\Enums\PaymentStatus::Paid => 'green',
                                \App\Enums\PaymentStatus::Failed => 'red',
                            };
                        @endphp
                        <div class="booking-table-row" role="row">
                            <span class="booking-guest" role="cell">
                                <span class="booking-avatar" aria-hidden="true">{{ $guestInitials ?: '?' }}</span>
                                <span>
                                    <strong>{{ $guestName ?: 'Gość' }}</strong>
                                    <small>{{ $booking->user->email }}</small>
                                </span>
                            </span>
                            <span role="cell">{{ $booking->room->name }}</span>
                            <span role="cell">
                                {{ $booking->check_in->format('d.m.Y') }}–{{ $booking->check_out->format('d.m.Y') }}
                            </span>
                            <span class="booking-amount" role="cell">
                                {{ number_format((float) $booking->total_price, 2, ',', ' ') }} zł
                            </span>
                            <span role="cell"><x-ui.pill :color="$statusColor">{{ $booking->status->label() }}</x-ui.pill></span>
                            <span role="cell"><x-ui.pill :color="$paymentColor">{{ $booking->payment_status->label() }}</x-ui.pill></span>
                            <span role="cell">
                                <a
                                    class="booking-detail-link"
                                    href="{{ route('manage.hotels.bookings.show', [$hotel, $booking]) }}"
                                >Szczegóły</a>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.panel>
@endsection
