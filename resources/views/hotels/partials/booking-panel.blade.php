@php
    $bookingRooms = $hotel->rooms->sortBy('price_per_night')->values();
    $selectedRoom = $bookingRooms->first();
    $rating = $hotel->reviews()->visible()->avg('rating');
    $reviewCount = $hotel->reviews()->visible()->count();
    $checkIn = request('check_in', now()->toDateString());
    $checkOut = request('check_out', now()->addDay()->toDateString());
    $guests = max(1, (int) request('guests', 1));
    $guests = min($guests, $selectedRoom?->capacity ?? 1);
    $hasFewRooms = ($staySearch['active'] ?? false)
        && isset($rooms)
        && method_exists($rooms, 'total')
        && $rooms->total() === 1;
@endphp

<aside
    class="booking-card"
    data-booking-panel
    data-authenticated="{{ auth()->check() ? 'true' : 'false' }}"
    data-login-url="{{ route('login') }}"
    data-route-template="{{ route('bookings.create', [$hotel, 'ROOM_ID']) }}"
>
    @if ($selectedRoom)
        <div class="booking-price">
            <p><strong data-room-price>{{ number_format((float) $selectedRoom->price_per_night, 0, ',', ' ') }} zł</strong><span>/ noc</span></p>
            <span class="rating">★ {{ $rating ? number_format((float) $rating, 2, ',', ' ') : '—' }} ({{ $reviewCount }} opinii)</span>
        </div>

        <div class="booking-fields">
            <label>
                <span>Zameldowanie</span>
                <input type="date" name="check_in" value="{{ $checkIn }}" min="{{ now()->toDateString() }}" data-check-in>
            </label>
            <label>
                <span>Wymeldowanie</span>
                <input type="date" name="check_out" value="{{ $checkOut }}" min="{{ $checkIn }}" data-check-out>
            </label>
            <div class="booking-guests">
                <span>Goście<strong data-guests-label>{{ $guests }} {{ $guests === 1 ? 'gość' : 'gości' }}</strong></span>
                <div>
                    <button type="button" aria-label="Mniej gości" data-guests-minus>−</button>
                    <button type="button" aria-label="Więcej gości" data-guests-plus>+</button>
                </div>
                <input type="hidden" name="guests" value="{{ $guests }}" data-guests-value>
            </div>
        </div>

        <label class="field">
            <span>Wybierz pokój</span>
            <select data-room-select>
                @foreach ($bookingRooms as $room)
                    <option
                        value="{{ $room->id }}"
                        data-price="{{ $room->price_per_night }}"
                        data-capacity="{{ $room->capacity }}"
                        @selected($room->id === $selectedRoom->id)
                    >{{ $room->name }} · {{ $room->capacity }} os. · {{ number_format((float) $room->price_per_night, 0, ',', ' ') }} zł / noc</option>
                @endforeach
            </select>
        </label>

        @if ($hasFewRooms)
            <p class="scarcity" data-scarcity>Ostatnia szansa — został jeden dostępny typ pokoju w tym terminie.</p>
        @endif

        <a
            class="primary-button wide"
            href="{{ auth()->check() ? route('bookings.create', [$hotel, $selectedRoom]) : route('login') }}"
            data-booking-link
        >Rezerwuj</a>
        <p class="muted-center">Bez dodatkowych opłat na tym etapie</p>

        <dl class="price-breakdown">
            <div>
                <dt><span data-rate>{{ number_format((float) $selectedRoom->price_per_night, 0, ',', ' ') }} zł</span> × <span data-nights>1 noc</span></dt>
                <dd data-total>{{ number_format((float) $selectedRoom->price_per_night, 0, ',', ' ') }} zł</dd>
            </div>
            <div class="total">
                <dt>Razem</dt>
                <dd data-grand-total>{{ number_format((float) $selectedRoom->price_per_night, 0, ',', ' ') }} zł</dd>
            </div>
        </dl>
    @else
        <p class="muted-center">Ten obiekt nie ma jeszcze dostępnych pokoi.</p>
    @endif
</aside>

@push('scripts')
    <script src="{{ asset('js/booking-panel.js') }}" defer></script>
@endpush
