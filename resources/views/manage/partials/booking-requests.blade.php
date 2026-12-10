@php
    $bookingRequests = \App\Models\Booking::query()
        ->with(['user', 'room'])
        ->whereHas('room', fn ($query) => $query->where('hotel_id', $hotel->id))
        ->where('status', \App\Enums\BookingStatus::Pending->value)
        ->latest()
        ->get();
@endphp

<section class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Prośby o rezerwację</h2>
    </div>
    @if ($bookingRequests->isEmpty())
        <p class="text-muted p-3 mb-0">Brak oczekujących próśb.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Gość i pokój</th>
                        <th>Termin</th>
                        <th>Kwota</th>
                        <th>Status</th>
                        <th class="text-end">Decyzja</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookingRequests as $booking)
                        <tr>
                            <td>{{ trim(($booking->user?->name ?? '').' '.($booking->user?->last_name ?? '')) ?: 'Gość' }}<br><small class="text-muted">{{ $booking->room->name }}</small></td>
                            <td>{{ $booking->check_in->format('d.m.Y') }}–{{ $booking->check_out->format('d.m.Y') }}</td>
                            <td>{{ number_format((float) $booking->total_price, 0, ',', ' ') }} zł</td>
                            <td><span class="badge rounded-pill bg-warning text-dark">{{ $booking->status->label() }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('manage.booking-requests.accept', $booking) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Akceptuj</button>
                                </form>
                                <form method="POST" action="{{ route('manage.booking-requests.reject', $booking) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Odrzuć</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
