<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Services\HotelAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess,
    ) {}

    public function index(Request $request): View
    {
        $report = $this->buildReport($request);

        return view('manage.analytics.index', $report);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->buildReport($request);
        $filename = 'raport-nestly-'.$report['period'].'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Obiekt',
                'Miasto',
                'Rezerwacje',
                'Noce',
                'Przychód (PLN)',
                'Obłożenie (%)',
                'Średnia cena za noc (PLN)',
            ], ';');

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['hotel']->name,
                    $row['hotel']->city,
                    $row['bookings'],
                    $row['nights'],
                    number_format($row['revenue'], 2, ',', ''),
                    $row['occupancy'],
                    number_format($row['adr'], 2, ',', ''),
                ], ';');
            }

            fputcsv($handle, [
                'Razem',
                '',
                $report['totals']['bookings'],
                $report['totals']['nights'],
                number_format($report['totals']['revenue'], 2, ',', ''),
                $report['totals']['occupancy'],
                number_format($report['totals']['adr'], 2, ',', ''),
            ], ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{
     *     hotels: Collection<int, Hotel>,
     *     period: string,
     *     hotelId: int|null,
     *     periodLabel: string,
     *     rangeStart: Carbon,
     *     rangeEnd: Carbon,
     *     totals: array{revenue: float, bookings: int, nights: int, occupancy: int, adr: float},
     *     rows: list<array{hotel: Hotel, bookings: int, nights: int, revenue: float, occupancy: int, adr: float}>,
     *     chart: list<array{label: string, value: float, height: int, current: bool}>,
     *     chartCaption: string
     * }
     */
    private function buildReport(Request $request): array
    {
        $user = $request->user();
        $hotels = $this->hotelAccess->hotelsForUser($user)->load(['photos', 'rooms']);

        $period = (string) $request->query('period', 'month');
        if (! in_array($period, ['30d', 'month', 'year'], true)) {
            $period = 'month';
        }

        $hotelId = $request->filled('hotel_id') ? $request->integer('hotel_id') : null;
        if ($hotelId !== null && ! $hotels->contains('id', $hotelId)) {
            $hotelId = null;
        }

        $selectedHotels = $hotelId === null
            ? $hotels
            : $hotels->where('id', $hotelId)->values();

        [$rangeStart, $rangeEnd, $periodLabel] = $this->periodRange($period);
        $hotelIds = $selectedHotels->modelKeys();

        $rows = [];
        $totals = [
            'revenue' => 0.0,
            'bookings' => 0,
            'nights' => 0,
            'occupancy' => 0,
            'adr' => 0.0,
        ];

        $paidBookings = collect();
        $allPeriodBookings = collect();

        if ($hotelIds !== []) {
            $allPeriodBookings = Booking::query()
                ->with('room')
                ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
                ->where('status', '!=', BookingStatus::Cancelled->value)
                ->whereDate('check_in', '>=', $rangeStart->toDateString())
                ->whereDate('check_in', '<=', $rangeEnd->toDateString())
                ->get();

            $paidBookings = $allPeriodBookings
                ->filter(fn (Booking $booking) => $booking->payment_status === PaymentStatus::Paid)
                ->values();
        }

        foreach ($selectedHotels as $hotel) {
            $hotelBookings = $allPeriodBookings->filter(
                fn (Booking $booking) => (int) $booking->room->hotel_id === (int) $hotel->id
            );
            $hotelPaid = $paidBookings->filter(
                fn (Booking $booking) => (int) $booking->room->hotel_id === (int) $hotel->id
            );

            $revenue = (float) $hotelPaid->sum(fn (Booking $booking) => (float) $booking->total_price);
            $bookingsCount = $hotelBookings->count();
            $nights = $this->bookedNights([(int) $hotel->id], $rangeStart, $rangeEnd);
            $occupancy = $this->occupancyPercent([(int) $hotel->id], $rangeStart, $rangeEnd);
            $adr = $nights > 0 ? round($revenue / $nights, 2) : 0.0;

            $rows[] = [
                'hotel' => $hotel,
                'bookings' => $bookingsCount,
                'nights' => $nights,
                'revenue' => $revenue,
                'occupancy' => $occupancy,
                'adr' => $adr,
            ];

            $totals['revenue'] += $revenue;
            $totals['bookings'] += $bookingsCount;
            $totals['nights'] += $nights;
        }

        $totals['occupancy'] = $hotelIds === []
            ? 0
            : $this->occupancyPercent($hotelIds, $rangeStart, $rangeEnd);
        $totals['adr'] = $totals['nights'] > 0
            ? round($totals['revenue'] / $totals['nights'], 2)
            : 0.0;

        $chart = $this->revenueChart($paidBookings, $period, $rangeStart, $rangeEnd);

        return [
            'hotels' => $hotels,
            'period' => $period,
            'hotelId' => $hotelId,
            'periodLabel' => $periodLabel,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'totals' => $totals,
            'rows' => $rows,
            'chart' => $chart,
            'chartCaption' => $period === 'year' ? 'Przychód według miesięcy' : 'Przychód według dni',
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function periodRange(string $period): array
    {
        return match ($period) {
            '30d' => [
                now()->copy()->subDays(29)->startOfDay(),
                now()->copy()->endOfDay(),
                'Ostatnie 30 dni',
            ],
            'year' => [
                now()->copy()->startOfYear()->startOfDay(),
                now()->copy()->endOfYear()->startOfDay(),
                'Ten rok',
            ],
            default => [
                now()->copy()->startOfMonth()->startOfDay(),
                now()->copy()->endOfMonth()->startOfDay(),
                'Ten miesiąc',
            ],
        };
    }

    /**
     * @param  list<int>  $hotelIds
     */
    private function occupancyPercent(array $hotelIds, Carbon $rangeStart, Carbon $rangeEnd): int
    {
        $days = $rangeStart->copy()->startOfDay()->diffInDays($rangeEnd->copy()->startOfDay()) + 1;
        $capacityNights = ((int) Room::query()
            ->whereIn('hotel_id', $hotelIds)
            ->sum('quantity')) * max(1, $days);

        if ($capacityNights <= 0) {
            return 0;
        }

        $bookedNights = $this->bookedNights($hotelIds, $rangeStart, $rangeEnd);

        return (int) round(($bookedNights / $capacityNights) * 100);
    }

    /**
     * @param  list<int>  $hotelIds
     */
    private function bookedNights(array $hotelIds, Carbon $rangeStart, Carbon $rangeEnd): int
    {
        if ($hotelIds === []) {
            return 0;
        }

        $rangeEndExclusive = $rangeEnd->copy()->startOfDay()->addDay();

        $bookings = Booking::query()
            ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
            ->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Active->value,
                BookingStatus::Completed->value,
            ])
            ->whereDate('check_in', '<', $rangeEndExclusive->toDateString())
            ->whereDate('check_out', '>', $rangeStart->toDateString())
            ->get(['check_in', 'check_out']);

        $nights = 0;

        foreach ($bookings as $booking) {
            $overlapStart = $booking->check_in->greaterThan($rangeStart)
                ? $booking->check_in->copy()->startOfDay()
                : $rangeStart->copy()->startOfDay();
            $overlapEnd = $booking->check_out->lessThan($rangeEndExclusive)
                ? $booking->check_out->copy()->startOfDay()
                : $rangeEndExclusive->copy();

            if ($overlapStart->lt($overlapEnd)) {
                $nights += $overlapStart->diffInDays($overlapEnd);
            }
        }

        return $nights;
    }

    /**
     * @param  Collection<int, Booking>  $paidBookings
     * @return list<array{label: string, value: float, height: int, current: bool}>
     */
    private function revenueChart(Collection $paidBookings, string $period, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $buckets = [];

        if ($period === 'year') {
            $cursor = $rangeStart->copy()->startOfMonth();
            $end = $rangeEnd->copy()->startOfMonth();

            while ($cursor->lte($end)) {
                $key = $cursor->format('Y-m');
                $buckets[$key] = [
                    'label' => $cursor->locale('pl')->isoFormat('MMM'),
                    'value' => 0.0,
                    'current' => $cursor->isSameMonth(now()),
                ];
                $cursor->addMonth();
            }

            foreach ($paidBookings as $booking) {
                $key = $booking->check_in->format('Y-m');
                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $booking->total_price;
                }
            }
        } else {
            $cursor = $rangeStart->copy()->startOfDay();
            $end = $rangeEnd->copy()->startOfDay();

            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $buckets[$key] = [
                    'label' => $cursor->format('d.m'),
                    'value' => 0.0,
                    'current' => $cursor->isToday(),
                ];
                $cursor->addDay();
            }

            foreach ($paidBookings as $booking) {
                $key = $booking->check_in->toDateString();
                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $booking->total_price;
                }
            }
        }

        $values = array_map(fn (array $bucket) => $bucket['value'], array_values($buckets));
        $max = max(1, ...($values === [] ? [0] : $values));

        return array_values(array_map(function (array $bucket) use ($max) {
            $bucket['height'] = (int) round(($bucket['value'] / $max) * 100);

            return $bucket;
        }, $buckets));
    }
}
