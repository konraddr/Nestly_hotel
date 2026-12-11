@extends('layouts.account')

@section('title', 'Rezerwacja #'.$booking->id)
@section('route', 'trips')

@section('panel')
@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;

    $hotel = $booking->room->hotel;
    $nights = (int) $booking->check_in->diffInDays($booking->check_out);
    $nightsLabel = $nights === 1 ? '1 noc' : ($nights <= 4 ? $nights.' noce' : $nights.' nocy');
    $roomTotal = (float) $booking->room->price_per_night * max($nights, 1);
    $fees = max(0, (float) $booking->total_price - $roomTotal);
    $money = fn ($amount) => number_format((float) $amount, 0, ',', ' ').' zł';
    $range = $booking->check_in->locale('pl')->isoFormat('D MMM')
        .' – '
        .$booking->check_out->locale('pl')->isoFormat('D MMM YYYY');
    $photo = $hotel->photos->first() ?? $booking->room->photos->first();
    $owner = $hotel->owner;
    $initials = $owner
        ? mb_strtoupper(mb_substr($owner->name ?? '', 0, 1).mb_substr($owner->last_name ?? '', 0, 1))
        : 'N';
    $ownerName = trim(($owner->name ?? '').' '.($owner->last_name ?? '')) ?: 'Gospodarz';

    $statusColor = match ($booking->status) {
        BookingStatus::Pending => 'amber',
        BookingStatus::Active => $booking->payment_status === PaymentStatus::Paid ? 'green' : 'amber',
        BookingStatus::Completed => 'gray',
        BookingStatus::Cancelled => 'red',
    };

    $paymentColor = $booking->status === BookingStatus::Pending
        ? 'gray'
        : match ($booking->payment_status) {
            PaymentStatus::Paid => 'green',
            PaymentStatus::Failed => 'red',
            PaymentStatus::Pending => 'amber',
        };
    $paymentLabel = $booking->status === BookingStatus::Pending
        ? 'Po akceptacji'
        : $booking->payment_status->label();
@endphp

<x-ui.page-title
    eyebrow="Rezerwacja #{{ $booking->id }}"
    title="Potwierdzenie pobytu"
    text="{{ $hotel->name }} · {{ $range }}"
>
    <x-slot:actions>
        <x-ui.button variant="ghost" href="{{ route('bookings.index') }}">Moje rezerwacje</x-ui.button>
    </x-slot:actions>
</x-ui.page-title>

<div class="trip-pills trip-show-status">
    <x-ui.pill :color="$statusColor"><i></i>{{ $booking->status->label() }}</x-ui.pill>
    <x-ui.pill :color="$paymentColor">{{ $paymentLabel }}</x-ui.pill>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>{{ $hotel->name }}</h2>
            <p class="muted">{{ $booking->room->name }} · {{ $hotel->city }}@if ($hotel->address), {{ $hotel->address }}@endif</p>
        </div>
        <x-ui.button variant="ghost" size="small" href="{{ route('hotels.show', $hotel) }}">Zobacz obiekt</x-ui.button>
    </div>

    @if ($photo)
        <div class="trip-show-photo">
            <img src="{{ $photo->url() }}" alt="{{ $hotel->name }}">
        </div>
    @endif

    <div class="trip-show-grid">
        <div>
            <h4>Termin</h4>
            <p class="trip-meta">
                <span>
                    <x-ui.icon name="calendar" :size="14" />
                    {{ $range }}
                </span>
                <span>
                    <x-ui.icon name="users" :size="14" />
                    do {{ $booking->room->capacity }} {{ (int) $booking->room->capacity === 1 ? 'gościa' : 'gości' }}
                </span>
            </p>
            <div class="countdown trip-show-countdown">
                <div>
                    <small>Przyjazd</small>
                    <strong>{{ $booking->check_in->format('d.m.Y') }}</strong>
                </div>
                <div>
                    <small>Wyjazd</small>
                    <strong>{{ $booking->check_out->format('d.m.Y') }}</strong>
                </div>
                <div>
                    <small>Długość</small>
                    <strong>{{ $nightsLabel }}</strong>
                </div>
            </div>
        </div>

        <div>
            <h4>Gospodarz</h4>
            <div class="host-chip">
                <span class="avatar">{{ $initials }}</span>
                <div>
                    <strong>{{ $ownerName }}</strong>
                    <small>Kontakt przez wiadomości Nestly</small>
                </div>
            </div>
            @if ($hotel->cancellation_policy)
                <p class="muted small">
                    Zasady anulowania: <strong>{{ $hotel->cancellation_policy->label() }}</strong>
                    — {{ $hotel->cancellation_policy->description() }}
                </p>
            @endif
        </div>
    </div>

    <div class="trip-show-payment">
        <h4>Szczegóły płatności</h4>
        <dl class="price-breakdown compact">
            <div>
                <dt>{{ number_format((float) $booking->room->price_per_night, 0, ',', ' ') }} zł × {{ $nightsLabel }}</dt>
                <dd>{{ $money($roomTotal) }}</dd>
            </div>
            <div>
                <dt>Opłaty, udogodnienia i podatki</dt>
                <dd>{{ $money($fees) }}</dd>
            </div>
            <div class="total">
                <dt>Razem</dt>
                <dd>{{ $money($booking->total_price) }}</dd>
            </div>
        </dl>
    </div>

    @if ($booking->room->roomAmenities->isNotEmpty() || $booking->extraAmenities->isNotEmpty())
        <div class="trip-show-amenities">
            <h4>Udogodnienia</h4>
            @php
                $standardAmenities = $booking->room->standardAmenities();
                $paidRoomAmenities = $booking->room->optionalPaidAmenities();
            @endphp

            @if ($standardAmenities->isNotEmpty())
                <p class="muted small">W cenie pokoju</p>
                <ul class="amenity-list">
                    @foreach ($standardAmenities as $roomAmenity)
                        <li>{{ $roomAmenity->hotelAmenity->amenity->name }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($paidRoomAmenities->isNotEmpty())
                <p class="muted small">Opcjonalne</p>
                <ul class="amenity-list">
                    @foreach ($paidRoomAmenities as $roomAmenity)
                        @php
                            $selectedExtra = $booking->extraAmenities->first(
                                fn ($extra) => $extra->hotel_amenity_id === $roomAmenity->hotel_amenity_id
                            );
                        @endphp
                        <li>
                            {{ $roomAmenity->hotelAmenity->amenity->name }}
                            <span>
                                @if ($selectedExtra)
                                    {{ $money($selectedExtra->price) }} · wybrane
                                @else
                                    {{ $money($roomAmenity->price) }}
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="detail-buttons">
        @if ($booking->canPay())
            <button type="button" class="primary-button" data-modal-open="pay-show-{{ $booking->id }}">
                <x-ui.icon name="lock" :size="16" />
                Opłać {{ $money($booking->total_price) }}
            </button>
        @endif

        @if ($booking->qualifiesForReview() && ! $booking->review)
            <x-ui.button href="{{ route('manage.hotels.reviews.create', $hotel) }}" icon="star">
                Oceń pobyt
            </x-ui.button>
        @endif

        <x-ui.button variant="ghost" icon="chat" href="{{ route('manage.hotels.chat', $hotel) }}">
            Napisz do gospodarza
        </x-ui.button>

        @if ($booking->canCancel())
            <button type="button" class="ghost-button danger" data-modal-open="cancel-show-{{ $booking->id }}">
                <x-ui.icon name="close" :size="16" />
                Anuluj rezerwację
            </button>
        @endif
    </div>
</section>

@if ($booking->canPay())
    <x-ui.modal :id="'pay-show-'.$booking->id" title="Opłać rezerwację" size="sm">
        <div class="pay-amount">
            <small>Do zapłaty · #{{ $booking->id }}</small>
            <strong>{{ $money($booking->total_price) }}</strong>
        </div>
        <p class="muted-center">Symulacja płatności testowej — bez prawdziwej bramki.</p>
        <x-slot:actions>
            <form action="{{ route('bookings.pay', $booking) }}" method="POST">
                @csrf
                <button type="submit" class="primary-button wide">
                    <x-ui.icon name="lock" :size="16" />
                    Zapłać {{ $money($booking->total_price) }}
                </button>
            </form>
            <form action="{{ route('bookings.fail-payment', $booking) }}" method="POST">
                @csrf
                <button type="submit" class="ghost-button wide">Symuluj nieudaną płatność</button>
            </form>
        </x-slot:actions>
    </x-ui.modal>
@endif

@if ($booking->canCancel())
    <x-ui.modal :id="'cancel-show-'.$booking->id" title="Anulować rezerwację?" size="sm">
        <p>
            Zgodnie z zasadami anulowania obiektu otrzymasz zwrot na kartę w ciągu 5 dni
            roboczych. Tej operacji nie można cofnąć.
        </p>
        <x-slot:actions>
            <button type="button" class="ghost-button" data-modal-close>Wróć</button>
            <form action="{{ route('bookings.cancel', $booking) }}" method="POST">
                @csrf
                <button type="submit" class="danger-button">Tak, anuluj</button>
            </form>
        </x-slot:actions>
    </x-ui.modal>
@endif
@endsection
