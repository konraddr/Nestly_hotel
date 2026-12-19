@php
    use App\Enums\BookingStatus;
    use App\Models\Booking;
    use App\Services\HotelAccessService;

    if (isset($hotel)) {
        $bookingRequests = Booking::query()
            ->with(['user', 'room.hotel'])
            ->whereHas('room', fn ($query) => $query->where('hotel_id', $hotel->id))
            ->where('status', BookingStatus::Pending->value)
            ->latest()
            ->get();
    } else {
        $hotelIds = app(HotelAccessService::class)
            ->hotelsForUser(auth()->user())
            ->modelKeys();

        $bookingRequests = $hotelIds === []
            ? collect()
            : Booking::query()
                ->with(['user', 'room.hotel'])
                ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
                ->where('status', BookingStatus::Pending->value)
                ->latest()
                ->get();
    }

    $requestGuestName = function (Booking $booking): string {
        $user = $booking->user;
        if ($user === null) {
            return 'Gość';
        }

        return trim($user->name.' '.($user->last_name ?? '')) ?: 'Gość';
    };

    $requestGuestInitials = function (Booking $booking) use ($requestGuestName): string {
        $parts = preg_split('/\s+/', $requestGuestName($booking)) ?: [];
        $letters = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : '?';
    };
@endphp

<section class="panel">
    <div class="panel-head">
        <h2>Prośby o rezerwację</h2>
        @if ($bookingRequests->isNotEmpty())
            <x-ui.pill color="amber">{{ $bookingRequests->count() }} nowe</x-ui.pill>
        @endif
    </div>

    @if ($bookingRequests->isEmpty())
        <p class="panel-empty">
            <x-ui.icon name="check" :size="16" />
            Wszystkie prośby obsłużone
        </p>
    @else
        <div class="request-list">
            @foreach ($bookingRequests as $booking)
                <div class="request">
                    <span class="avatar">{{ $requestGuestInitials($booking) }}</span>
                    <div>
                        <strong>{{ $requestGuestName($booking) }}</strong>
                        <small>
                            {{ $booking->room->hotel->name }} ·
                            {{ $booking->check_in->format('d.m') }} – {{ $booking->check_out->format('d.m.Y') }} ·
                            {{ $booking->room->name }}
                        </small>
                        <b>{{ number_format((float) $booking->total_price, 0, ',', ' ') }} zł</b>
                    </div>
                    <div class="request-actions">
                        <form method="POST" action="{{ route('manage.booking-requests.reject', $booking) }}">
                            @csrf
                            <button type="submit" class="icon-only bordered" aria-label="Odrzuć" title="Odrzuć">
                                <x-ui.icon name="close" :size="15" />
                            </button>
                        </form>
                        <form method="POST" action="{{ route('manage.booking-requests.accept', $booking) }}">
                            @csrf
                            <button type="submit" class="primary-button small">
                                <x-ui.icon name="check" :size="14" />
                                Akceptuj
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
