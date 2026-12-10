<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\HotelWorkerAccess;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Hotel;
use App\Notifications\PaymentReminderNotification;
use App\Services\HotelAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * T59 – niezapłacone rezerwacje w obiektach gospodarza.
 */
class UnpaidBookingController extends Controller
{
    public const PENALTY_OPTIONS = [5, 10, 15, 20];

    public function __construct(private HotelAccessService $hotelAccess) {}

    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), ['overdue', 'soon'], true) ? $request->query('filter') : 'all';

        $unpaid = $this->unpaidQuery($request)
            ->with(['user', 'room.hotel'])
            ->orderBy('created_at')
            ->get()
            ->map(function (Booking $booking) {
                $booking->due_at = $this->dueAt($booking);
                $booking->is_overdue = now()->greaterThan($booking->due_at);
                $booking->hours_left = (int) now()->diffInHours($booking->due_at, false);

                return $booking;
            });

        $shown = match ($filter) {
            'overdue' => $unpaid->where('is_overdue', true),
            'soon' => $unpaid->where('is_overdue', false)->where('hours_left', '<=', 24),
            default => $unpaid,
        };

        return view('manage.unpaid.index', [
            'bookings' => $shown->values(),
            'filter' => $filter,
            'counts' => [
                'all' => $unpaid->count(),
                'overdue' => $unpaid->where('is_overdue', true)->count(),
                'soon' => $unpaid->where('is_overdue', false)->where('hours_left', '<=', 24)->count(),
            ],
            'totalDue' => $unpaid->sum(fn (Booking $b) => (float) $b->total_price + (float) $b->late_fee),
            'penalties' => $unpaid->sum(fn (Booking $b) => (float) $b->late_fee),
            'graceHours' => (int) config('bookings.unpaid_grace_hours', 48),
            'penaltyOptions' => self::PENALTY_OPTIONS,
        ]);
    }

    public function remind(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        $this->sendReminder($booking);

        return back()->with('success', 'Wysłano przypomnienie do: '.$booking->user->name.'.');
    }

    public function remindAll(Request $request): RedirectResponse
    {
        $bookings = $this->unpaidQuery($request)->with(['user', 'room.hotel'])->get();

        $bookings->each(fn (Booking $booking) => $this->sendReminder($booking));

        return back()->with('success', 'Wysłano przypomnienia: '.$bookings->count().'.');
    }

    public function lateFee(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        $data = $request->validate([
            'percent' => ['required', 'integer', 'in:'.implode(',', self::PENALTY_OPTIONS)],
        ]);

        if ((float) $booking->late_fee > 0) {
            return back()->with('error', 'Kara dla tej rezerwacji została już naliczona.');
        }

        if (now()->lessThanOrEqualTo($this->dueAt($booking))) {
            return back()->with('error', 'Karę można naliczyć dopiero po terminie płatności.');
        }

        $booking->update([
            'late_fee' => round((float) $booking->total_price * $data['percent'] / 100, 2),
        ]);

        $booking->user?->notify(new PaymentReminderNotification($booking->fresh('room.hotel'), lateFee: true));

        return back()->with('success', 'Naliczono karę '.$data['percent'].'% za rezerwację #'.$booking->id.'.');
    }

    public function markPaid(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        $booking->update(['payment_status' => PaymentStatus::Paid]);

        return back()->with('success', 'Rezerwacja #'.$booking->id.' oznaczona jako opłacona.');
    }

    /**
     * Nieopłacone, nieanulowane rezerwacje w obiektach, do których użytkownik ma dostęp do rezerwacji.
     */
    private function unpaidQuery(Request $request)
    {
        return Booking::query()
            ->where('payment_status', PaymentStatus::Pending->value)
            ->whereIn('status', [BookingStatus::Active->value, BookingStatus::Pending->value])
            ->whereHas('room', fn ($room) => $room->whereIn('hotel_id', $this->hotelIds($request)));
    }

    private function hotelIds(Request $request): array
    {
        $user = $request->user();

        return $this->hotelAccess->hotelsForUser($user)
            ->merge(Hotel::query()->where('owner_id', $user->id)->get())
            ->filter(fn (Hotel $hotel) => $this->hotelAccess->userCanAccess($user, $hotel, HotelWorkerAccess::Bookings))
            ->pluck('id')
            ->unique()
            ->values()
            ->all();
    }

    private function authorizeBooking(Request $request, Booking $booking): void
    {
        $booking->loadMissing('room.hotel', 'user');

        abort_unless(
            $booking->room && in_array($booking->room->hotel_id, $this->hotelIds($request), true),
            403
        );

        abort_unless($booking->payment_status === PaymentStatus::Pending, 422, 'Ta rezerwacja jest już opłacona.');
    }

    private function sendReminder(Booking $booking): void
    {
        $booking->user?->notify(new PaymentReminderNotification($booking));

        $booking->update([
            'payment_reminders' => $booking->payment_reminders + 1,
            'last_reminded_at' => now(),
        ]);
    }

    private function dueAt(Booking $booking): Carbon
    {
        return $booking->created_at->copy()->addHours((int) config('bookings.unpaid_grace_hours', 48));
    }
}
