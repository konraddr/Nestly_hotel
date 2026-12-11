@extends('layouts.nestly')

@section('title', 'Rezerwacja — '.$room->name)
@section('route', 'listing')

@section('content')
    @php
        $checkIn = old('check_in', request('check_in', now()->toDateString()));
        $checkOut = old('check_out', request('check_out', now()->addDay()->toDateString()));
        try {
            $nights = max(1, (int) \Illuminate\Support\Carbon::parse($checkIn)->diffInDays(\Illuminate\Support\Carbon::parse($checkOut)));
        } catch (\Throwable) {
            $nights = 1;
        }
        $selectedExtras = old('extra_amenities', []);
        $extrasTotal = $paidAmenities
            ->whereIn('id', $selectedExtras)
            ->sum(fn ($amenity) => (float) $amenity->price);
        $bookingTotal = ((float) $room->price_per_night * $nights) + $extrasTotal;
    @endphp

    <x-ui.page-title
        eyebrow="Rezerwacja"
        title="Potwierdź pobyt"
        text="{{ $hotel->name }} · {{ $room->name }}"
    >
        <x-slot:actions>
            <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Wróć do oferty</x-ui.button>
        </x-slot:actions>
    </x-ui.page-title>

    <div class="detail-layout">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>{{ $hotel->name }}</h2>
                    <p class="muted">{{ $room->name }} · do {{ $room->capacity }} gości</p>
                </div>
                <x-ui.pill color="blue">{{ number_format((float) $room->price_per_night, 0, ',', ' ') }} zł / noc</x-ui.pill>
            </div>

            <form action="{{ route('bookings.store', [$hotel, $room]) }}" method="POST" data-booking-form data-room-rate="{{ $room->price_per_night }}">
                @csrf

                <div class="form-grid">
                    <x-ui.field label="Zameldowanie" name="check_in" type="date" :value="$checkIn" required />
                    <x-ui.field label="Wymeldowanie" name="check_out" type="date" :value="$checkOut" required />
                </div>

                @include('partials.booking-room-amenities', ['room' => $room, 'booking' => null])

                @if ($paidAmenities->isNotEmpty())
                    <section class="detail-section">
                        <h3>Dodatkowe płatne udogodnienia</h3>
                        <div class="form-grid">
                            @foreach ($paidAmenities as $roomAmenity)
                                <label class="check-field">
                                    <input
                                        type="checkbox"
                                        name="extra_amenities[]"
                                        value="{{ $roomAmenity->id }}"
                                        data-extra-price="{{ $roomAmenity->price }}"
                                        @checked(in_array($roomAmenity->id, $selectedExtras))
                                    >
                                    <span>{{ $roomAmenity->hotelAmenity->amenity->name }} — {{ number_format((float) $roomAmenity->price, 0, ',', ' ') }} zł</span>
                                </label>
                            @endforeach
                        </div>
                        @error('extra_amenities')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </section>
                @endif

                <div class="trip-show-payment">
                    <h4>Podsumowanie pobytu</h4>
                    <dl class="price-breakdown">
                        <div>
                            <dt>{{ number_format((float) $room->price_per_night, 0, ',', ' ') }} zł × <span data-nights>{{ $nights }} {{ $nights === 1 ? 'noc' : ($nights < 5 ? 'noce' : 'nocy') }}</span></dt>
                            <dd data-room-total>{{ number_format((float) $room->price_per_night * $nights, 0, ',', ' ') }} zł</dd>
                        </div>
                        <div>
                            <dt>Wybrane udogodnienia</dt>
                            <dd data-extra-total>{{ number_format($extrasTotal, 0, ',', ' ') }} zł</dd>
                        </div>
                        <div class="total">
                            <dt>Razem</dt>
                            <dd data-booking-total>{{ number_format($bookingTotal, 0, ',', ' ') }} zł</dd>
                        </div>
                    </dl>
                </div>

                <div class="detail-buttons">
                    <x-ui.button type="submit" icon="calendar">Potwierdź rezerwację</x-ui.button>
                    <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Anuluj</x-ui.button>
                </div>
            </form>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('js/booking-panel.js') }}" defer></script>
    @endpush
@endsection
