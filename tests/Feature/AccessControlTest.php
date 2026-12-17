<?php

namespace Tests\Feature;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T77 – Testy uprawnień ról i dostępu do paneli (Piotr).
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserPermission $permission): User
    {
        return User::factory()->create(['permission' => $permission]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function hotelWithOwner(User $owner, array $permissions = []): Hotel
    {
        $hotel = Hotel::factory()->create(['owner_id' => $owner->id]);

        $hotel->workers()->attach($owner->id, [
            'permissions' => $permissions ?: HotelWorkerAccess::values(),
        ]);

        return $hotel;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function attachWorker(Hotel $hotel, User $worker, array $permissions): void
    {
        $hotel->workers()->attach($worker->id, [
            'permissions' => $permissions,
        ]);
    }

    public function test_guest_is_redirected_to_login_from_manage_hotels(): void
    {
        $this->get('/manage/hotels')->assertRedirect(route('login'));
    }

    public function test_client_cannot_open_manage_hotels(): void
    {
        $client = $this->user(UserPermission::Client);

        $this->actingAs($client)->get('/manage/hotels')->assertForbidden();
    }

    public function test_worker_without_bookings_permission_cannot_see_hotel_bookings(): void
    {
        $owner = $this->user(UserPermission::Owner);
        $worker = $this->user(UserPermission::Worker);
        $hotel = $this->hotelWithOwner($owner);
        $this->attachWorker($hotel, $worker, [HotelWorkerAccess::Chat->value]);

        $this->actingAs($worker)
            ->get(route('manage.hotels.bookings.index', $hotel))
            ->assertForbidden();
    }

    public function test_worker_with_bookings_permission_can_see_hotel_bookings(): void
    {
        $owner = $this->user(UserPermission::Owner);
        $worker = $this->user(UserPermission::Worker);
        $hotel = $this->hotelWithOwner($owner);
        $this->attachWorker($hotel, $worker, [HotelWorkerAccess::Bookings->value]);

        $this->actingAs($worker)
            ->get(route('manage.hotels.bookings.index', $hotel))
            ->assertOk();
    }

    public function test_owner_cannot_edit_another_owners_hotel(): void
    {
        $owner = $this->user(UserPermission::Owner);
        $otherOwner = $this->user(UserPermission::Owner);
        $foreignHotel = $this->hotelWithOwner($otherOwner);
        $this->hotelWithOwner($owner);

        $this->actingAs($owner)
            ->get(route('manage.hotels.edit', $foreignHotel))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('manage.hotels.bookings.index', $foreignHotel))
            ->assertForbidden();
    }

    public function test_owner_cannot_open_admin_panel(): void
    {
        $owner = $this->user(UserPermission::Owner);

        $this->actingAs($owner)->get('/manage/admin')->assertForbidden();
        $this->actingAs($owner)->get('/manage/admin/users')->assertForbidden();
    }

    public function test_banned_user_cannot_log_in(): void
    {
        $banned = User::factory()->create([
            'email' => 'zablokowany@example.com',
            'permission' => UserPermission::Banned,
        ]);

        $this->post('/login', [
            'email' => $banned->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_assigning_role_copies_permissions_and_access_control_respects_them(): void
    {
        $owner = $this->user(UserPermission::Owner);
        $worker = $this->user(UserPermission::Worker);
        $hotel = $this->hotelWithOwner($owner);
        $this->attachWorker($hotel, $worker, [HotelWorkerAccess::Chat->value]);

        $reception = HotelRole::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Recepcja',
            'description' => 'Obsługa gości',
            'color' => 'green',
            'permissions' => [HotelWorkerAccess::Bookings->value, HotelWorkerAccess::Chat->value],
        ]);

        // Bez uprawnienia bookings pracownik nie widzi rezerwacji.
        $this->actingAs($worker)
            ->get(route('manage.hotels.bookings.index', $hotel))
            ->assertForbidden();

        $this->actingAs($owner)
            ->put(route('manage.team.members.update', [$hotel, $worker]), [
                'role_id' => $reception->id,
                'title' => 'Recepcjonista',
            ])
            ->assertSessionHas('success');

        $row = DB::table('workers')
            ->where('hotel_id', $hotel->id)
            ->where('worker_id', $worker->id)
            ->first();

        $this->assertSame($reception->id, (int) $row->role_id);
        $this->assertSame('Recepcjonista', $row->title);
        $this->assertEqualsCanonicalizing(
            [HotelWorkerAccess::Bookings->value, HotelWorkerAccess::Chat->value],
            json_decode($row->permissions, true)
        );

        // Skopiowane uprawnienia roli działają w istniejącej kontroli dostępu.
        $this->actingAs($worker)
            ->get(route('manage.hotels.bookings.index', $hotel))
            ->assertOk();

        // Rola bez bookings odbiera dostęp.
        $chatOnly = HotelRole::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Czat',
            'color' => 'gray',
            'permissions' => [HotelWorkerAccess::Chat->value],
        ]);

        $this->actingAs($owner)
            ->put(route('manage.team.members.update', [$hotel, $worker]), ['role_id' => $chatOnly->id])
            ->assertSessionHas('success');

        $this->actingAs($worker)
            ->get(route('manage.hotels.bookings.index', $hotel))
            ->assertForbidden();
    }

    public function test_owner_cannot_assign_role_of_another_owner(): void
    {
        $owner = $this->user(UserPermission::Owner);
        $otherOwner = $this->user(UserPermission::Owner);
        $worker = $this->user(UserPermission::Worker);
        $hotel = $this->hotelWithOwner($owner);
        $this->attachWorker($hotel, $worker, [HotelWorkerAccess::Chat->value]);

        $foreignRole = HotelRole::query()->create([
            'owner_id' => $otherOwner->id,
            'name' => 'Obca rola',
            'color' => 'blue',
            'permissions' => [HotelWorkerAccess::Bookings->value],
        ]);

        $this->actingAs($owner)
            ->put(route('manage.team.members.update', [$hotel, $worker]), ['role_id' => $foreignRole->id])
            ->assertSessionHasErrors('role_id');

        $this->actingAs($worker)
            ->get(route('manage.hotels.bookings.index', $hotel))
            ->assertForbidden();
    }
}
