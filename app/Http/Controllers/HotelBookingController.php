<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingActionException;
use App\Models\Booking;
use App\Models\Hotel;
use App\Enums\BookingStatus;
use App\Enums\HotelWorkerAccess;
use App\Services\BookingService;
use App\Services\HotelAccessService;
use App\Services\HotelBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HotelBookingController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess,
        private readonly HotelBookingService $hotelBookingService,
        private readonly BookingService $bookingService
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request, Hotel $hotel): View
    {
        $this->hotelAccess->authorizeHotelCapability(auth()->user(), $hotel, HotelWorkerAccess::Bookings);

        $allBookings = $this->hotelBookingService
            ->bookingsForHotel($hotel)
            ->each(fn (Booking $booking) => $this->bookingService->completeIfStayEnded($booking));

        $requestedStatus = $request->query('status', 'all');
        $statusFilter = is_string($requestedStatus)
            && in_array($requestedStatus, ['all', ...array_map(fn (BookingStatus $status) => $status->value, BookingStatus::cases())], true)
                ? $requestedStatus
                : 'all';
        $status = BookingStatus::tryFrom($statusFilter);
        $statusCounts = ['all' => $allBookings->count()];

        foreach (BookingStatus::cases() as $bookingStatus) {
            $statusCounts[$bookingStatus->value] = $allBookings
                ->filter(fn (Booking $booking) => $booking->status === $bookingStatus)
                ->count();
        }

        $bookings = $status === null
            ? $allBookings
            : $allBookings->filter(fn (Booking $booking) => $booking->status === $status)->values();

        return view('bookings.manage.index', compact('hotel', 'bookings', 'statusFilter', 'statusCounts'));
    }

    public function show(Hotel $hotel, Booking $booking): View
    {
        $this->hotelAccess->authorizeHotelCapability(auth()->user(), $hotel, HotelWorkerAccess::Bookings);
        abort_unless($this->hotelBookingService->bookingBelongsToHotel($booking, $hotel), 404);

        $booking->load([
            'user',
            'room.hotel',
            'room.roomAmenities.hotelAmenity.amenity',
            'extraAmenities.hotelAmenity.amenity',
        ]);

        $this->bookingService->completeIfStayEnded($booking);

        return view('bookings.manage.show', compact('hotel', 'booking'));
    }

    public function cancel(Hotel $hotel, Booking $booking): RedirectResponse
    {
        $this->hotelAccess->authorizeHotelCapability(auth()->user(), $hotel, HotelWorkerAccess::Bookings);
        abort_unless($this->hotelBookingService->bookingBelongsToHotel($booking, $hotel), 404);

        try {
            $this->bookingService->cancelBooking($booking);
        } catch (BookingActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('manage.hotels.bookings.index', $hotel)
            ->with('success', 'Rezerwacja została anulowana.');
    }
}
