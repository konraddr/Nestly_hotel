<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Exceptions\BookingActionException;
use App\Exceptions\RoomNotAvailableException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {
        $this->middleware('auth');
    }

    public function index(): View
    {
        $bookings = auth()->user()
            ->bookings()
            ->with(['room.hotel', 'extraAmenities.hotelAmenity.amenity'])
            ->latest()
            ->get()
            ->each(fn (Booking $booking) => $this->bookingService->completeIfStayEnded($booking));

        return view('bookings.index', compact('bookings'));
    }

    public function create(Hotel $hotel, Room $room): View|RedirectResponse
    {
        if ($room->hotel_id !== $hotel->id) {
            abort(404);
        }

        abort_unless($hotel->isPubliclyAvailable(), 404);

        $room->load([
            'hotel',
            'roomAmenities.hotelAmenity.amenity',
        ]);

        $paidAmenities = $room->roomAmenities->filter(
            fn ($roomAmenity) => (float) $roomAmenity->price > 0
                && $roomAmenity->hotelAmenity?->amenity !== null
        );

        // T89: dane do podsumowania (zdjęcie, ocena) i zajęte noce tego pokoju (ostrzeżenie przed wysłaniem)
        $hotel->load(['photos' => fn ($query) => $query->orderBy('order')]);
        $rating = $hotel->reviews()->visible()->avg('rating');
        $reviewCount = $hotel->reviews()->visible()->count();
        $bookedNights = $this->bookedNights($room);

        return view('bookings.create', compact('hotel', 'room', 'paidAmenities', 'rating', 'reviewCount', 'bookedNights'));
    }

    public function store(StoreBookingRequest $request, Hotel $hotel, Room $room): RedirectResponse
    {
        if ($room->hotel_id !== $hotel->id) {
            abort(404);
        }

        abort_unless($hotel->isPubliclyAvailable(), 404);

        try {
            $booking = $this->bookingService->createBooking(
                $request->user(),
                $room,
                Carbon::parse($request->validated('check_in'))->startOfDay(),
                Carbon::parse($request->validated('check_out'))->startOfDay(),
                $request->validated('extra_amenities', [])
            );
        } catch (RoomNotAvailableException $exception) {
            return back()
                ->withInput()
                ->withErrors(['check_in' => $exception->getMessage()]);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['extra_amenities' => $exception->getMessage()]);
        }

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', $booking->status === BookingStatus::Pending
                ? 'Prośba o rezerwację została wysłana i czeka na akceptację gospodarza.'
                : 'Rezerwacja została utworzona. Oczekuje na wpłatę.');
    }

    public function show(Booking $booking): View
    {
        $this->authorizeBooking($booking);

        $booking->load([
            'room.hotel',
            'room.roomAmenities.hotelAmenity.amenity',
            'extraAmenities.hotelAmenity.amenity',
        ]);

        $this->bookingService->completeIfStayEnded($booking);

        return view('bookings.show', compact('booking'));
    }

    public function pay(Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($booking);

        try {
            $this->bookingService->simulatePayment($booking);
        } catch (BookingActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Płatność została zaksięgowana.');
    }

    public function failPayment(Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($booking);

        try {
            $this->bookingService->simulatePaymentFailure($booking);
        } catch (BookingActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('error', 'Symulacja: płatność nie powiodła się.');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($booking);

        try {
            $this->bookingService->cancelBooking($booking);
        } catch (BookingActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Rezerwacja została anulowana.');
    }

    private function authorizeBooking(Booking $booking): void
    {
        abort_unless($booking->user_id === auth()->id(), 403);
    }

    /**
     * Noce (Y-m-d), w które wszystkie pokoje tego typu są zajęte – na 6 miesięcy do przodu (T89).
     *
     * @return list<string>
     */
    private function bookedNights(Room $room): array
    {
        $from = now()->startOfDay();
        $counts = [];

        \App\Models\Booking::query()
            ->where('room_id', $room->id)
            ->whereIn('status', [\App\Enums\BookingStatus::Active->value, \App\Enums\BookingStatus::Pending->value])
            ->where('check_out', '>', $from->toDateString())
            ->where('check_in', '<', $from->copy()->addMonths(6)->toDateString())
            ->get(['check_in', 'check_out'])
            ->each(function ($booking) use (&$counts, $from) {
                $night = $booking->check_in->copy()->max($from);
                while ($night->lt($booking->check_out)) {
                    $counts[$night->toDateString()] = ($counts[$night->toDateString()] ?? 0) + 1;
                    $night->addDay();
                }
            });

        return array_keys(array_filter($counts, fn ($count) => $count >= max(1, (int) $room->quantity)));
    }
}
