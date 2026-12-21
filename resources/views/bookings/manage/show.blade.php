@extends('layouts.host')

@section('title', 'Rezerwacja #'.$booking->id)
@section('route', 'host')

@section('panel')
    <x-ui.page-title
        eyebrow="Panel gospodarza"
        title="Szczegóły rezerwacji"
        :text="$hotel->name.' · #'.$booking->id"
    />

    @php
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

    <x-ui.panel>
        <div class="booking-detail-heading">
            <div>
                <h2>Rezerwacja #{{ $booking->id }}</h2>
                <p class="muted">{{ $booking->room->name }}</p>
            </div>
            <x-ui.pill :color="$statusColor">{{ $booking->status->label() }}</x-ui.pill>
        </div>

        <div class="booking-detail-grid">
            <section class="booking-detail-item">
                <span>Gość</span>
                <strong>{{ trim($booking->user->name.' '.($booking->user->last_name ?? '')) }}</strong>
                <a href="mailto:{{ $booking->user->email }}">{{ $booking->user->email }}</a>
                @if ($booking->user->phone)
                    <a href="tel:{{ $booking->user->phone }}">{{ $booking->user->phone }}</a>
                @endif
            </section>
            <section class="booking-detail-item">
                <span>Pokój</span>
                <strong>{{ $booking->room->name }}</strong>
                <small>{{ $hotel->name }}</small>
            </section>
            <section class="booking-detail-item">
                <span>Przyjazd</span>
                <strong>{{ $booking->check_in->format('d.m.Y') }}</strong>
            </section>
            <section class="booking-detail-item">
                <span>Wyjazd</span>
                <strong>{{ $booking->check_out->format('d.m.Y') }}</strong>
            </section>
            <section class="booking-detail-item">
                <span>Kwota</span>
                <strong>{{ number_format((float) $booking->total_price, 2, ',', ' ') }} zł</strong>
            </section>
            <section class="booking-detail-item">
                <span>Płatność</span>
                <strong><x-ui.pill :color="$paymentColor">{{ $booking->payment_status->label() }}</x-ui.pill></strong>
            </section>
        </div>

        @if ($booking->room->roomAmenities->isNotEmpty())
            <div class="booking-detail-amenities">
                @include('partials.booking-room-amenities', ['room' => $booking->room, 'booking' => $booking])
            </div>
        @endif

        <div class="booking-detail-actions">
            <x-ui.button
                :href="route('manage.hotels.bookings.index', $hotel)"
                variant="ghost"
                size="small"
            >Wróć do listy</x-ui.button>

            @if ($booking->status === \App\Enums\BookingStatus::Pending)
                <form method="POST" action="{{ route('manage.booking-requests.reject', $booking) }}">
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="small">Odrzuć prośbę</x-ui.button>
                </form>
                <form method="POST" action="{{ route('manage.booking-requests.accept', $booking) }}">
                    @csrf
                    <x-ui.button type="submit" size="small">Akceptuj prośbę</x-ui.button>
                </form>
            @endif

            @if ($booking->canCancel())
                <form
                    method="POST"
                    action="{{ route('manage.hotels.bookings.cancel', [$hotel, $booking]) }}"
                    onsubmit="return confirm('Czy na pewno anulować tę rezerwację?');"
                >
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="small">Anuluj rezerwację</x-ui.button>
                </form>
            @endif
        </div>
    </x-ui.panel>
@endsection
