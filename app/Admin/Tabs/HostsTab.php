<?php

namespace App\Admin\Tabs;

use App\Enums\HotelStatus;
use App\Enums\UserPermission;
use App\Models\HostVerification;
use App\Models\User;

/**
 * Zakładka „Gospodarze” (T86): gospodarze z obiektami, typ weryfikacji, blokada konta
 * i włączanie / wyłączanie pojedynczych obiektów.
 */
class HostsTab
{
    public function data(): array
    {
        $q = trim((string) request('q', ''));

        $hosts = User::query()
            ->where(function ($query) {
                $query->where('permission', UserPermission::Owner)
                    ->orWhereHas('ownedHotels');
            })
            ->where('permission', '!=', UserPermission::Administrator)
            ->with(['ownedHotels' => fn ($query) => $query->orderBy('name')])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->whereLike('name', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('last_name', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('email', '%'.$q.'%', caseSensitive: false)
                        ->orWhereHas('ownedHotels', fn ($hotels) => $hotels->whereLike('name', '%'.$q.'%', caseSensitive: false));
                });
            })
            ->orderBy('name')
            ->get();

        $verifications = HostVerification::query()
            ->whereIn('user_id', $hosts->pluck('id'))
            ->where('status', HostVerification::STATUS_APPROVED)
            ->get()
            ->keyBy('user_id');

        return [
            'q' => $q,
            'hosts' => $hosts,
            'verifications' => $verifications,
            'blockedHotels' => $hosts->flatMap->ownedHotels->where('status', HotelStatus::Blocked)->count(),
            'bannedHosts' => $hosts->filter->isBanned()->count(),
        ];
    }
}
