<?php

namespace App\Http\Controllers;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\HotelAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * T66 – Role i uprawnienia: CRUD ról pod /manage/zespol/role oraz nadawanie roli i tytułu
 * pracownikowi (Piotr).
 *
 * Rola to zapisany zestaw uprawnień. Po nadaniu roli jej uprawnienia są kopiowane do
 * workers.permissions, więc HotelAccessService działa bez zmian. Zmiana uprawnień roli
 * aktualizuje workers.permissions wszystkich przypisań z tą rolą.
 */
class HotelRoleController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess
    ) {}

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('manage.team.index', ['tab' => 'roles']);
    }

    public function create(Request $request): View
    {
        $this->authorizeRoleManagement($request->user());

        return view('team.roles.form', [
            'role' => new HotelRole(['color' => 'blue', 'permissions' => []]),
            'groups' => $this->permissionGroups(),
            'colors' => HotelRole::COLORS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeRoleManagement($user);

        $data = $this->validated($request, $user);

        HotelRole::query()->create($data + ['owner_id' => $user->id]);

        return redirect()
            ->route('manage.team.index', ['tab' => 'roles'])
            ->with('success', 'Rola została utworzona.');
    }

    public function edit(Request $request, HotelRole $role): View
    {
        $this->authorizeRole($request->user(), $role);

        return view('team.roles.form', [
            'role' => $role,
            'groups' => $this->permissionGroups(),
            'colors' => HotelRole::COLORS,
        ]);
    }

    public function update(Request $request, HotelRole $role): RedirectResponse
    {
        $this->authorizeRole($request->user(), $role);

        $data = $this->validated($request, $request->user(), $role);

        DB::transaction(function () use ($role, $data) {
            $role->update($data);

            // Pracownicy z tą rolą dostają jej aktualne uprawnienia.
            DB::table('workers')
                ->where('role_id', $role->id)
                ->update(['permissions' => json_encode($role->permissionValues())]);
        });

        return redirect()
            ->route('manage.team.index', ['tab' => 'roles'])
            ->with('success', 'Rola została zapisana.');
    }

    public function destroy(Request $request, HotelRole $role): RedirectResponse
    {
        $this->authorizeRole($request->user(), $role);

        // role_id w workers ustawia się na NULL (nullOnDelete); skopiowane uprawnienia zostają.
        $role->delete();

        return redirect()
            ->route('manage.team.index', ['tab' => 'roles'])
            ->with('success', 'Rola została usunięta. Pracownicy zachowali dotychczasowe uprawnienia.');
    }

    /**
     * Nadanie roli i tytułu pracownikowi w danym obiekcie.
     * Uprawnienia roli są kopiowane do workers.permissions.
     */
    public function assign(Request $request, Hotel $hotel, User $user): RedirectResponse
    {
        $actor = $request->user();
        $this->hotelAccess->authorizeWorkerRoleManagement($actor, $hotel);

        abort_unless($hotel->workers()->whereKey($user->id)->exists(), 404);

        if ($hotel->owner_id === $user->id) {
            return back()->with('error', 'Właściciel obiektu ma pełny dostęp – nie nadaje się mu roli.');
        }

        if (
            $user->id === $actor->id
            && ! $this->hotelAccess->userIsHotelOwner($actor, $hotel)
            && ! $actor->hasPermission(UserPermission::Administrator)
        ) {
            return back()->with('error', 'Nie możesz zmieniać własnej roli.');
        }

        $ownerId = $this->rolesOwnerIdFor($actor, $hotel);

        $validated = $request->validate([
            'role_id' => [
                'nullable',
                'integer',
                Rule::exists('hotel_roles', 'id')->where(fn ($query) => $query->where('owner_id', $ownerId)),
            ],
            'title' => ['nullable', 'string', 'max:64'],
        ], [
            'role_id.exists' => 'Wybrana rola nie istnieje.',
            'title.max' => 'Tytuł może mieć maksymalnie 64 znaki.',
        ]);

        $update = [
            'title' => filled($validated['title'] ?? null) ? trim($validated['title']) : null,
        ];

        $roleId = $validated['role_id'] ?? null;

        if ($roleId !== null) {
            $role = HotelRole::query()->findOrFail($roleId);
            $permissions = $role->permissionValues();

            if ($permissions === []) {
                return back()->with('error', 'Ta rola nie ma żadnych uprawnień.');
            }

            // Pracownik nie może nadać uprawnień, których sam nie ma.
            $assignable = $this->hotelAccess->assignableWorkerPermissionsFor($actor, $hotel);
            if (array_diff($permissions, $assignable) !== []) {
                return back()->with('error', 'Nie możesz nadać tej roli – zawiera uprawnienia, których nie możesz przydzielać.');
            }

            $update['role_id'] = $role->id;
            $update['permissions'] = json_encode($permissions);
        } elseif ($request->boolean('clear_role')) {
            $update['role_id'] = null;
        }

        DB::table('workers')
            ->where('hotel_id', $hotel->id)
            ->where('worker_id', $user->id)
            ->update($update);

        return back()->with('success', 'Rola i tytuł pracownika zostały zapisane.');
    }

    /**
     * Role należą do właściciela obiektu. Gdy obiekt nie ma właściciela, do administratora, który je tworzy.
     */
    public function rolesOwnerIdFor(User $actor, Hotel $hotel): int
    {
        return $hotel->owner_id ?? $actor->id;
    }

    private function authorizeRoleManagement(User $user): void
    {
        abort_unless(
            $user->hasPermission(UserPermission::Administrator, UserPermission::Owner),
            403
        );
    }

    private function authorizeRole(User $user, HotelRole $role): void
    {
        $this->authorizeRoleManagement($user);

        abort_unless(
            $role->owner_id === $user->id || $user->hasPermission(UserPermission::Administrator),
            403
        );
    }

    /**
     * @return array{name: string, description: ?string, color: string, permissions: string}
     */
    private function validated(Request $request, User $user, ?HotelRole $role = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:3',
                'max:64',
                Rule::unique('hotel_roles', 'name')
                    ->where(fn ($query) => $query->where('owner_id', $role?->owner_id ?? $user->id))
                    ->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'color' => ['required', 'string', Rule::in(HotelRole::COLORS)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(HotelWorkerAccess::values())],
        ], [
            'name.required' => 'Podaj nazwę roli.',
            'name.min' => 'Nazwa roli musi mieć co najmniej 3 znaki.',
            'name.unique' => 'Rola o tej nazwie już istnieje.',
            'color.in' => 'Wybierz kolor z listy.',
            'permissions.required' => 'Wybierz co najmniej jedno uprawnienie.',
            'permissions.min' => 'Wybierz co najmniej jedno uprawnienie.',
        ]);

        $permissions = array_values(array_intersect(HotelWorkerAccess::values(), $validated['permissions']));

        return [
            'name' => trim($validated['name']),
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            'color' => $validated['color'],
            'permissions' => json_encode($permissions),
        ];
    }

    /**
     * Grupy uprawnień jak w makiecie, ograniczone do HotelWorkerAccess.
     *
     * @return list<array{label: string, icon: string, items: list<array{key: string, label: string, text: string}>}>
     */
    public function permissionGroups(): array
    {
        return [
            ['label' => 'Obiekty', 'icon' => 'home', 'items' => [
                ['key' => 'hotel', 'label' => 'Edycja hotelu', 'text' => 'Dane obiektu, opis i udogodnienia'],
                ['key' => 'rooms', 'label' => 'Pokoje', 'text' => 'Dodawanie i edycja pokoi oraz cen'],
                ['key' => 'photos', 'label' => 'Zdjęcia', 'text' => 'Galeria obiektu i pokoi'],
            ]],
            ['label' => 'Rezerwacje', 'icon' => 'calendar', 'items' => [
                ['key' => 'bookings', 'label' => 'Rezerwacje', 'text' => 'Lista rezerwacji, akceptowanie i anulowanie'],
            ]],
            ['label' => 'Komunikacja', 'icon' => 'chat', 'items' => [
                ['key' => 'chat', 'label' => 'Czat', 'text' => 'Rozmowy z gośćmi obiektu'],
            ]],
            ['label' => 'Zespół', 'icon' => 'users', 'items' => [
                ['key' => 'workers', 'label' => 'Pracownicy', 'text' => 'Zapraszanie pracowników i zmiana ich uprawnień'],
            ]],
        ];
    }
}
