<?php

namespace App\Http\Controllers;

use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminUserBanController extends Controller
{
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->backToUsers($request, 'Nie możesz zablokować własnego konta.', 'error');
        }

        if ($user->isBanned()) {
            $user->update(['permission' => $this->restorePermission($user)]);

            return $this->backToUsers($request, 'Konto '.$user->email.' zostało odblokowane.');
        }

        Cache::put(
            $this->cacheKey($user),
            $user->permission?->value ?? UserPermission::Client->value,
            now()->addYear()
        );

        $user->update(['permission' => UserPermission::Banned]);

        return $this->backToUsers($request, 'Konto '.$user->email.' zostało zablokowane.');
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

    private function backToUsers(Request $request, string $message, string $flash = 'success'): RedirectResponse
    {
        $query = ['tab' => 'users'];
        $search = trim((string) $request->input('q', ''));

        if ($search !== '') {
            $query['q'] = $search;
        }

        return redirect()
            ->route('manage.admin.index', $query)
            ->with($flash, $message);
    }
}
