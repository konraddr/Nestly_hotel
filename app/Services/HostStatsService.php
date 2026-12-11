<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class HostStatsService
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess,
    ) {}

    /**
     * @return array{
     *     revenue_this_month: float,
     *     bookings_this_month: int,
     *     occupancy_percent: int,
     *     average_rating: float|null,
     *     reviews_count: int,
     *     check_ins_today: Collection<int, Booking>,
     *     check_outs_today: Collection<int, Booking>
     * }
     */
    public function forUser(User $user): array
    {
        $hotels = $this->hotelAccess->hotelsForUser($user);
        $hotelIds = $hotels->modelKeys();

        if ($hotelIds === []) {
            return [
                'revenue_this_month' => 0.0,
                'bookings_this_month' => 0,
                'occupancy_percent' => 0,
                'average_rating' => null,
                'reviews_count' => 0,
                'check_ins_today' => collect(),
                'check_outs_today' => collect(),
            ];
        }

        $monthStart = now()->copy()->startOfMonth()->startOfDay();
        $monthEnd = now()->copy()->endOfMonth()->startOfDay();
        $today = now()->toDateString();

        $monthBookings = Booking::query()
            ->with(['user', 'room.hotel'])
            ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
            ->whereDate('check_in', '>=', $monthStart->toDateString())
            ->whereDate('check_in', '<=', $monthEnd->toDateString())
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->get();

        $revenueThisMonth = (float) $monthBookings
            ->filter(fn (Booking $booking) => $booking->payment_status === PaymentStatus::Paid)
            ->sum(fn (Booking $booking) => (float) $booking->total_price);

        $reviewsQuery = Review::query()
            ->visible()
            ->whereIn('hotel_id', $hotelIds);

        $reviewsCount = (clone $reviewsQuery)->count();
        $averageRating = $reviewsCount > 0
            ? round((float) (clone $reviewsQuery)->avg('rating'), 2)
            : null;

        $todayBookings = Booking::query()
            ->with(['user', 'room.hotel'])
            ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->where(function ($query) use ($today) {
                $query->whereDate('check_in', $today)
                    ->orWhereDate('check_out', $today);
            })
            ->orderBy('check_in')
            ->get();

        return [
            'revenue_this_month' => $revenueThisMonth,
            'bookings_this_month' => $monthBookings->count(),
            'occupancy_percent' => $this->occupancyPercent($hotelIds, $monthStart, $monthEnd),
            'average_rating' => $averageRating,
            'reviews_count' => $reviewsCount,
            'check_ins_today' => $todayBookings
                ->filter(fn (Booking $booking) => $booking->check_in->toDateString() === $today)
                ->values(),
            'check_outs_today' => $todayBookings
                ->filter(fn (Booking $booking) => $booking->check_out->toDateString() === $today)
                ->values(),
        ];
    }

    /**
     * @param  list<int|string>  $hotelIds
     */
    private function occupancyPercent(array $hotelIds, Carbon $monthStart, Carbon $monthEnd): int
    {
        $daysInMonth = $monthStart->daysInMonth;
        $capacityNights = ((int) Room::query()
            ->whereIn('hotel_id', $hotelIds)
            ->sum('quantity')) * $daysInMonth;

        if ($capacityNights <= 0) {
            return 0;
        }

        $nextMonthStart = $monthStart->copy()->addMonth();

        $bookings = Booking::query()
            ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
            ->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Active->value,
                BookingStatus::Completed->value,
            ])
            ->where('check_in', '<', $nextMonthStart->toDateString())
            ->where('check_out', '>', $monthStart->toDateString())
            ->get(['check_in', 'check_out']);

        $bookedNights = 0;

        foreach ($bookings as $booking) {
            $overlapStart = $booking->check_in->greaterThan($monthStart)
                ? $booking->check_in->copy()->startOfDay()
                : $monthStart->copy();
            $overlapEnd = $booking->check_out->lessThan($nextMonthStart)
                ? $booking->check_out->copy()->startOfDay()
                : $nextMonthStart->copy();

            if ($overlapStart->lt($overlapEnd)) {
                $bookedNights += $overlapStart->diffInDays($overlapEnd);
            }
        }

        return (int) round(($bookedNights / $capacityNights) * 100);
    }
}
