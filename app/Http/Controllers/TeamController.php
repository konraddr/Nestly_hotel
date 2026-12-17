<?php

namespace App\Http\Controllers;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use App\Services\HotelAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * T65 – Zespół: lista pracowników ze wszystkich hoteli właściciela i zaproszenia (Piotr).
 */
class TeamController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        // Hotele, których zespół pokazujemy: właściciel – swoje, administrator – wszystkie,
        // pracownik – te, w których może zarządzać pracownikami.
        $hotels = $this->teamHotelsFor($user);

        $members = collect();

        foreach ($hotels as $hotel) {
            $workers = $hotel->workers()->orderBy('name')->get();

            foreach ($workers as $worker) {
                $isOwner = $worker->id === $hotel->owner_id;

                $members->push([
                    'user' => $worker,
                    'hotel' => $hotel,
                    'is_owner' => $isOwner,
                    'permissions' => $isOwner
                        ? HotelWorkerAccess::values()
                        : (is_array($worker->pivot->permissions) ? $worker->pivot->permissions : []),
                ]);
            }
        }

        // Hotele, do których można zaprosić osobę (z uprawnieniami, które wolno nadać).
        $invitableHotels = $hotels
            ->filter(fn (Hotel $hotel) => $this->hotelAccess->userCanManageWorkerRoles($user, $hotel))
            ->map(fn (Hotel $hotel) => [
                'hotel' => $hotel,
                'access' => array_map(
                    fn (string $permission) => HotelWorkerAccess::from($permission),
                    $this->hotelAccess->assignableWorkerPermissionsFor($user, $hotel)
                ),
            ])
            ->values();

        $stats = [
            'members' => $members->pluck('user.id')->unique()->count(),
            'assignments' => $members->count(),
            'hotels' => $hotels->count(),
        ];

        return view('team.index', [
            'hotels' => $hotels,
            'members' => $members,
            'invitableHotels' => $invitableHotels,
            'stats' => $stats,
            'accessCases' => HotelWorkerAccess::cases(),
        ]);
    }

    /**
     * @return Collection<int, Hotel>
     */
    private function teamHotelsFor(User $user): Collection
    {
        if ($user->hasPermission(UserPermission::Administrator)) {
            return Hotel::query()->orderBy('name')->get();
        }

        $owned = Hotel::query()->where('owner_id', $user->id)->orderBy('name')->get();

        if ($owned->isNotEmpty() || $user->hasPermission(UserPermission::Owner)) {
            return $owned;
        }

        return $user->workerHotels()
            ->orderBy('name')
            ->get()
            ->filter(fn (Hotel $hotel) => $this->hotelAccess->userCanManageWorkerRoles($user, $hotel))
            ->values();
    }
}
