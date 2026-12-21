<?php

namespace App\Admin\Tabs;

use App\Enums\BookingStatus;
use App\Enums\HotelStatus;
use App\Enums\ReportStatus;
use App\Enums\UserPermission;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\Report;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OverviewTab
{
    public function data(): array
    {
        $pendingHotels = Hotel::query()
            ->where('status', HotelStatus::Pending)
            ->latest()
            ->limit(5)
            ->get();

        $settings = Setting::allValues();
        $gmv = (float) Booking::query()
            ->where('status', '!=', BookingStatus::Cancelled)
            ->sum('total_price');
        $commission = (float) ($settings['commission'] ?? 10);
        $guestFee = (float) ($settings['guest_fee'] ?? 5);

        return [
            'gmv' => $gmv,
            'platformRevenue' => $gmv * (($commission + $guestFee) / 100),
            'usersCount' => User::query()->count(),
            'unverifiedUsersCount' => $this->unverifiedUsersCount(),
            'publishedHotelsCount' => Hotel::query()->where('status', HotelStatus::Published)->count(),
            'pendingHotelsCount' => Hotel::query()->where('status', HotelStatus::Pending)->count(),
            'openReportsCount' => Report::query()->where('status', ReportStatus::Pending)->count(),
            'pendingInvitesCount' => 0,
            'pendingHotels' => $pendingHotels,
            'events' => $this->recentEvents(),
            'settings' => $settings,
            'roleBars' => $this->roleBars(),
        ];
    }

    private function unverifiedUsersCount(): int
    {
        // Aplikacja nie wymaga weryfikacji e-mail ani dokumentów — licznik zostaje przy realnych kontach bez potwierdzenia tylko wtedy, gdy pole jest używane.
        if (! User::query()->whereNotNull('email_verified_at')->exists()) {
            return 0;
        }

        return User::query()->whereNull('email_verified_at')->count();
    }

    /**
     * @return list<array{name: string, color: string, count: int, percent: int}>
     */
    private function roleBars(): array
    {
        $bars = [[
            'name' => 'Super Admin',
            'color' => 'coral',
            'count' => User::query()->where('permission', UserPermission::Administrator)->count(),
        ]];

        $roles = HotelRole::query()->orderBy('name')->get();

        if ($roles->isNotEmpty()) {
            foreach ($roles as $role) {
                $bars[] = [
                    'name' => $role->name,
                    'color' => $role->colorClass(),
                    'count' => (int) DB::table('workers')->where('role_id', $role->id)->distinct()->count('worker_id'),
                ];
            }

            $unassigned = (int) DB::table('workers')->whereNull('role_id')->distinct()->count('worker_id');
            if ($unassigned > 0) {
                $bars[] = [
                    'name' => 'Bez roli',
                    'color' => 'gray',
                    'count' => $unassigned,
                ];
            }
        } else {
            $bars[] = [
                'name' => 'Właściciel',
                'color' => 'blue',
                'count' => User::query()->where('permission', UserPermission::Owner)->count(),
            ];
            $bars[] = [
                'name' => 'Pracownik',
                'color' => 'green',
                'count' => User::query()->where('permission', UserPermission::Worker)->count(),
            ];
        }

        $total = max(1, array_sum(array_column($bars, 'count')));

        return array_map(function (array $bar) use ($total) {
            $bar['percent'] = (int) round(($bar['count'] / $total) * 100);

            return $bar;
        }, $bars);
    }

    /**
     * @return Collection<int, array{tone: string, actor: string, action: string, target: string, meta: string, at: \Illuminate\Support\Carbon|null}>
     */
    private function recentEvents(): Collection
    {
        $hotelEvents = Hotel::query()
            ->with('owner')
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(function (Hotel $hotel) {
                $status = $hotel->status ?? HotelStatus::Published;
                $created = $hotel->created_at && $hotel->updated_at
                    && $hotel->created_at->equalTo($hotel->updated_at);

                return [
                    'tone' => $status->pillColor(),
                    'actor' => $hotel->owner?->name ?? 'System',
                    'action' => $created ? 'dodaje ofertę' : 'aktualizuje ofertę',
                    'target' => $hotel->name,
                    'meta' => $hotel->updated_at?->locale('pl')->diffForHumans() ?? '',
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
                'actor' => $report->user?->name ?? 'Gość',
                'action' => 'zgłasza problem',
                'target' => 'Zgłoszenie #'.$report->id,
                'meta' => $report->created_at?->locale('pl')->diffForHumans() ?? '',
                'at' => $report->created_at,
            ]);

        $bookingEvents = Booking::query()
            ->with(['user', 'room.hotel'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Booking $booking) => [
                'tone' => $booking->status === BookingStatus::Cancelled ? 'red' : 'blue',
                'actor' => $booking->user?->name ?? 'Gość',
                'action' => $booking->status === BookingStatus::Cancelled ? 'anuluje rezerwację' : 'składa rezerwację',
                'target' => $booking->room?->hotel?->name ?? 'Obiekt',
                'meta' => $booking->created_at?->locale('pl')->diffForHumans() ?? '',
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
