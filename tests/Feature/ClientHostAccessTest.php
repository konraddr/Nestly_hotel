<?php

namespace Tests\Feature;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T81 (#21) – klient bez roli gospodarza nie wchodzi do kreatora ani do panelu gospodarza,
 * a dostęp do paneli jest spójny (kreator, „Moje obiekty”, menu).
 */
class ClientHostAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserPermission $permission): User
    {
        return User::factory()->create(['permission' => $permission]);
    }

    public function test_client_cannot_create_hotels(): void
    {
        $this->assertFalse($this->user(UserPermission::Client)->canCreateHotel());
    }

    public function test_owner_and_admin_can_create_hotels(): void
    {
        $this->assertTrue($this->user(UserPermission::Owner)->canCreateHotel());
        $this->assertTrue($this->user(UserPermission::Administrator)->canCreateHotel());
    }

    public function test_worker_cannot_create_hotels(): void
    {
        $owner = $this->user(UserPermission::Owner);
        $worker = $this->user(UserPermission::Worker);
        $hotel = Hotel::factory()->create(['owner_id' => $owner->id]);
        $hotel->workers()->attach($worker->id, ['permissions' => [HotelWorkerAccess::Bookings->value]]);

        $this->assertFalse($worker->canCreateHotel());
        $this->assertTrue($worker->canAccessHotelPanel());
    }

    public function test_client_opening_wizard_is_redirected_to_become_host(): void
    {
        $client = $this->user(UserPermission::Client);

        $this->actingAs($client)
            ->get(route('manage.wizard.step', ['step' => 1]))
            ->assertRedirect(route('become-host'));
    }

    public function test_client_cannot_post_to_wizard_or_create_hotel(): void
    {
        $client = $this->user(UserPermission::Client);

        $this->actingAs($client)
            ->post(route('manage.wizard.save', ['step' => 1]), ['property_type' => 'hotel'])
            ->assertForbidden();

        $this->actingAs($client)->get(route('manage.hotels.index'))->assertForbidden();
    }

    public function test_client_does_not_see_host_menu_on_become_host_page(): void
    {
        $client = $this->user(UserPermission::Client);

        $this->actingAs($client)
            ->get(route('become-host'))
            ->assertOk()
            ->assertDontSee('Dodaj obiekt')
            ->assertDontSee('Moje obiekty');
    }

    public function test_client_must_be_verified_before_becoming_owner(): void
    {
        $client = $this->user(UserPermission::Client);

        // T85: bez weryfikacji Super Admina klient nie zostaje gospodarzem
        $this->actingAs($client)
            ->post(route('become-host.store'), ['type' => 'hotel'])
            ->assertRedirect(route('become-host').'#weryfikacja');

        $this->assertSame(UserPermission::Client, $client->fresh()->permission);

        $this->actingAs($client->fresh())
            ->get(route('manage.wizard.step', ['step' => 1]))
            ->assertRedirect(route('become-host'));
    }

    public function test_owner_opens_wizard_and_manage_hotels(): void
    {
        $owner = $this->user(UserPermission::Owner);

        $this->actingAs($owner)->get(route('manage.wizard.step', ['step' => 1]))->assertOk();
        $this->actingAs($owner)->get(route('manage.hotels.index'))->assertOk();
    }
}
