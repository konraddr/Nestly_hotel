<?php

namespace App\Http\Controllers;

use App\Enums\BookingNotificationEvent;
use App\Enums\BookingStatus;
use App\Enums\HotelWorkerAccess;
use App\Models\Booking;
use App\Services\BookingNotificationService;
use App\Services\HotelAccessService;
use Illuminate\Http\RedirectResponse;

class BookingRequestController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess,
        private readonly BookingNotificationService $notifications
    ) {}

    public function accept(Booking $booking): RedirectResponse
    {
        return $this->resolve($booking, BookingStatus::Active, BookingNotificationEvent::Accepted, 'Prośba o rezerwację zaakceptowana.');
    }

    public function reject(Booking $booking): RedirectResponse
    {
        return $this->resolve($booking, BookingStatus::Cancelled, BookingNotificationEvent::Rejected, 'Prośba o rezerwację odrzucona.');
    }

    private function resolve(Booking $booking, BookingStatus $status, BookingNotificationEvent $event, string $message): RedirectResponse
    {
        $booking->loadMissing(['room.hotel', 'user']);
        $this->hotelAccess->authorizeHotelCapability(auth()->user(), $booking->room->hotel, HotelWorkerAccess::Bookings);
        abort_unless($booking->status === BookingStatus::Pending, 404);

        $booking->update(['status' => $status]);
        $this->notifications->notify($booking, $event);

        return back()->with('success', $message);
    }
}
