<?php

namespace App\Http\Controllers;

use App\Enums\HotelWorkerAccess;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\HotelAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * T67 – Profil pracownika w zespole hotelu (Daniel).
 */
class StaffProfileController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess
    ) {}

    public function show(Request $request, Hotel $hotel, User $user): View
    {
        $this->authorizeStaffView($request->user(), $hotel, $user);

        $assignment = $this->assignment($hotel, $user);
        abort_if($assignment === null, 404);

        $isOwner = $user->id === $hotel->owner_id;
        $permissions = $isOwner
            ? HotelWorkerAccess::values()
            : (is_array($assignment->permissions)
                ? $assignment->permissions
                : (json_decode((string) $assignment->permissions, true) ?: []));

        $role = null;
        if (! empty($assignment->role_id) && class_exists(HotelRole::class)) {
            $role = HotelRole::query()->find($assignment->role_id);
        }

        return view('hotel-workers.show', [
            'hotel' => $hotel,
            'member' => $user,
            'assignment' => $assignment,
            'isOwner' => $isOwner,
            'permissions' => $permissions,
            'role' => $role,
            'title' => $assignment->title ?? null,
            'notes' => $assignment->notes ?? null,
            'canManage' => $this->hotelAccess->userCanManageWorkerRoles($request->user(), $hotel),
            'activity' => $this->activityFor($user),
            'hasAuditLog' => Schema::hasTable('audit_logs'),
        ]);
    }

    public function updateNotes(Request $request, Hotel $hotel, User $user): RedirectResponse
    {
        $this->authorizeStaffView($request->user(), $hotel, $user);
        abort_unless($this->hotelAccess->userCanManageWorkerRoles($request->user(), $hotel), 403);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $updated = DB::table('workers')
            ->where('hotel_id', $hotel->id)
            ->where('worker_id', $user->id)
            ->update(['notes' => $validated['notes'] ?? null]);

        abort_if($updated === 0, 404);

        return redirect()
            ->route('manage.staff.show', [$hotel, $user])
            ->with('success', 'Notatka została zapisana.');
    }

    private function authorizeStaffView(User $actor, Hotel $hotel, User $member): void
    {
        $this->hotelAccess->authorizeHotelAccess($actor, $hotel);

        $belongs = $hotel->workers()->whereKey($member->id)->exists()
            || $hotel->owner_id === $member->id;

        abort_unless($belongs, 404);
    }

    private function assignment(Hotel $hotel, User $user): ?object
    {
        return DB::table('workers')
            ->where('hotel_id', $hotel->id)
            ->where('worker_id', $user->id)
            ->first();
    }

    /**
     * @return list<object>
     */
    private function activityFor(User $user): array
    {
        if (! Schema::hasTable('audit_logs')) {
            return [];
        }

        $query = DB::table('audit_logs')->orderByDesc('id')->limit(8);

        if (Schema::hasColumn('audit_logs', 'user_id')) {
            $query->where('user_id', $user->id);
        } elseif (Schema::hasColumn('audit_logs', 'actor_id')) {
            $query->where('actor_id', $user->id);
        } else {
            return [];
        }

        return $query->get()->all();
    }
}
