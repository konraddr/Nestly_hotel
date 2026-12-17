<?php

namespace App\Http\Controllers;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\HotelAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

        // T66: role i tytuły zapisane w tabeli workers (pivot nie udostępnia tych kolumn).
        $assignments = DB::table('workers')
            ->whereIn('hotel_id', $hotels->pluck('id'))
            ->get()
            ->keyBy(fn ($row) => $row->hotel_id.'-'.$row->worker_id);

        $roles = HotelRole::query()
            ->whereIn('owner_id', $this->roleOwnerIdsFor($user, $hotels))
            ->orderBy('name')
            ->get();
        $rolesById = $roles->keyBy('id');

        $members = collect();

        foreach ($hotels as $hotel) {
            $workers = $hotel->workers()->orderBy('name')->get();

            foreach ($workers as $worker) {
                $isOwner = $worker->id === $hotel->owner_id;
                $assignment = $assignments->get($hotel->id.'-'.$worker->id);
                $role = $assignment?->role_id ? $rolesById->get($assignment->role_id) : null;
                $canManage = ! $isOwner
                    && $this->hotelAccess->userCanManageWorkerRoles($user, $hotel)
                    && (
                        $worker->id !== $user->id
                        || $this->hotelAccess->userIsHotelOwner($user, $hotel)
                        || $user->hasPermission(UserPermission::Administrator)
                    );

                $members->push([
                    'user' => $worker,
                    'hotel' => $hotel,
                    'is_owner' => $isOwner,
                    'role' => $role,
                    'role_id' => $assignment?->role_id,
                    'title' => $assignment?->title,
                    'can_manage' => $canManage,
                    'roles' => $roles->where('owner_id', $hotel->owner_id ?? $user->id)->values(),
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
            'roles' => $roles,
            'permissionGroups' => app(HotelRoleController::class)->permissionGroups(),
            'canManageRoles' => $user->hasPermission(UserPermission::Administrator, UserPermission::Owner),
            'tab' => $request->query('tab') === 'roles' ? 'roles' : 'members',
        ]);
    }

    /**
     * Właściciele, których role pokazujemy.
     *
     * @param  Collection<int, Hotel>  $hotels
     * @return list<int>
     */
    private function roleOwnerIdsFor(User $user, Collection $hotels): array
    {
        return $hotels->pluck('owner_id')
            ->push($user->id)
            ->filter()
            ->unique()
            ->values()
            ->all();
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
