<?php

namespace App\Admin\Tabs;

use App\Enums\BookingStatus;
use App\Enums\HotelStatus;
use App\Enums\ReportStatus;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Report;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;

class OverviewTab
{
    public function data(): array
    {
        $pendingHotels = Hotel::query()
            ->where('status', HotelStatus::Pending)
            ->latest()
            ->limit(5)
            ->get();

        return [
            'usersCount' => User::query()->count(),
            'hotelsCount' => Hotel::query()->count(),
            'publishedHotelsCount' => Hotel::query()->where('status', HotelStatus::Published)->count(),
            'bookingsThisMonth' => Booking::query()
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->where('status', '!=', BookingStatus::Cancelled)
                ->count(),
            'openReportsCount' => Report::query()->where('status', ReportStatus::Pending)->count(),
            'pendingHotelsCount' => Hotel::query()->where('status', HotelStatus::Pending)->count(),
            'blockedHotelsCount' => Hotel::query()->where('status', HotelStatus::Blocked)->count(),
            'pendingHotels' => $pendingHotels,
            'events' => $this->recentEvents(),
            'settings' => Setting::allValues(),
        ];
    }

    /**
     * @return Collection<int, array{tone: string, title: string, meta: string, at: \Illuminate\Support\Carbon}>
     */
    private function recentEvents(): Collection
    {
        $hotelEvents = Hotel::query()
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(function (Hotel $hotel) {
                $status = $hotel->status ?? HotelStatus::Published;

                return [
                    'tone' => $status->pillColor(),
                    'title' => 'Oferta „'.$hotel->name.'” · '.$status->label(),
                    'meta' => ($hotel->city ?: 'Brak miasta').' · '.$hotel->updated_at?->format('d.m.Y H:i'),
                    'at' => $hotel->updated_at,
                ];
            });

        $reportEvents = Report::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Report $report) => [
                'tone' => $report->status === ReportStatus::Pending ? 'amber' : 'green',
                'title' => 'Zgłoszenie #'.$report->id.' · '.$report->status->label(),
                'meta' => ($report->user?->name ?? 'Gość').' · '.$report->created_at?->format('d.m.Y H:i'),
                'at' => $report->created_at,
            ]);

        $bookingEvents = Booking::query()
            ->with(['user', 'room.hotel'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Booking $booking) => [
                'tone' => $booking->status === BookingStatus::Cancelled ? 'red' : 'blue',
                'title' => 'Rezerwacja #'.$booking->id.' · '.$booking->status->label(),
                'meta' => ($booking->room?->hotel?->name ?? 'Obiekt').' · '.($booking->user?->name ?? 'Gość').' · '.$booking->created_at?->format('d.m.Y H:i'),
                'at' => $booking->created_at,
            ]);

        return $hotelEvents
            ->concat($reportEvents)
            ->concat($bookingEvents)
            ->sortByDesc(fn (array $event) => $event['at']?->timestamp ?? 0)
            ->values()
            ->take(6);
    }
}
