<?php

namespace App\Services;

use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Blokowanie i odblokowanie kont (T69, wydzielone w T86).
 * Przed blokadą zapamiętuje poprzednią rolę, żeby po odblokowaniu ją przywrócić.
 * Oferty zablokowanego gospodarza znikają z katalogu (Hotel::scopePublished).
 */
class UserBanService
{
    public function ban(User $user): void
    {
        if ($user->isBanned()) {
            return;
        }

        Cache::put(
            $this->cacheKey($user),
            $user->permission?->value ?? UserPermission::Client->value,
            now()->addYear()
        );

        $user->update(['permission' => UserPermission::Banned]);
    }

    public function unban(User $user): void
    {
        if (! $user->isBanned()) {
            return;
        }

        $user->update(['permission' => $this->restorePermission($user)]);
    }

    private function restorePermission(User $user): UserPermission
    {
        $cached = Cache::pull($this->cacheKey($user));
        $restored = is_numeric($cached) ? UserPermission::tryFrom((int) $cached) : null;

        if ($restored !== null && $restored !== UserPermission::Banned) {
            return $restored;
        }

        if (Hotel::query()->where('owner_id', $user->id)->exists()) {
            return UserPermission::Owner;
        }

        if ($user->workerHotels()->exists()) {
            return UserPermission::Worker;
        }

        return UserPermission::Client;
    }

    private function cacheKey(User $user): string
    {
        return 'admin.user.permission_before_ban.'.$user->id;
    }
}
