<?php

namespace Tests\Feature;

use App\Enums\HotelStatus;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T86 – Super Admin blokuje gospodarza albo wyłącza pojedynczy obiekt.
 */
class AdminHostManagementTest extends TestCase
{
    use RefreshDatabase;

    private function setUpHost(): array
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $owner = User::factory()->create(['permission' => UserPermission::Owner, 'email' => 'gospodarz@test.pl']);
        $first = Hotel::factory()->create(['owner_id' => $owner->id, 'name' => 'Pierwszy Obiekt Testowy']);
        $second = Hotel::factory()->create(['owner_id' => $owner->id, 'name' => 'Drugi Obiekt Testowy']);

        return [$admin, $owner, $first, $second];
    }

    public function test_hosts_tab_lists_hosts_with_their_properties(): void
    {
        [$admin] = $this->setUpHost();

        $this->actingAs($admin)
            ->get(route('manage.admin.index', ['tab' => 'hosts']))
            ->assertOk()
            ->assertSee('gospodarz@test.pl')
            ->assertSee('Pierwszy Obiekt Testowy')
            ->assertSee('Zablokuj gospodarza')
            ->assertSee('Wyłącz obiekt');
    }

    public function test_admin_disables_single_property_with_reason_and_enables_it_again(): void
    {
        [$admin, $owner, $first, $second] = $this->setUpHost();

        $this->actingAs($admin)
            ->patch(route('manage.admin.hosts.hotel', $first))
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->patch(route('manage.admin.hosts.hotel', $first), ['reason' => 'Nieaktualne zdjęcia'])
            ->assertRedirect(route('manage.admin.index', ['tab' => 'hosts']));

        $this->assertSame(HotelStatus::Blocked, $first->fresh()->status);
        $this->assertSame(1, $owner->notifications()->count());

        $this->flushSession();
        auth()->logout();

        $this->get(route('hotels.index'))
            ->assertDontSee('Pierwszy Obiekt Testowy')
            ->assertSee('Drugi Obiekt Testowy');
        $this->get(route('hotels.show', $first))->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('manage.admin.hosts.hotel', $first))
            ->assertRedirect();

        $this->assertSame(HotelStatus::Published, $first->fresh()->status);
    }

    public function test_banning_host_hides_all_his_offers_and_unbanning_restores_them(): void
    {
        [$admin, $owner, $first, $second] = $this->setUpHost();

        $this->actingAs($admin)
            ->patch(route('manage.admin.hosts.toggle', $owner), ['reason' => 'Naruszenie regulaminu'])
            ->assertRedirect(route('manage.admin.index', ['tab' => 'hosts']));

        $this->assertTrue($owner->fresh()->isBanned());
        $this->assertSame(0, Hotel::query()->published()->count());

        $this->flushSession();
        auth()->logout();

        $this->get(route('hotels.index'))->assertDontSee('Pierwszy Obiekt Testowy')->assertDontSee('Drugi Obiekt Testowy');
        $this->get(route('hotels.show', $second))->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('manage.admin.hosts.toggle', $owner))
            ->assertRedirect();

        $this->assertSame(UserPermission::Owner, $owner->fresh()->permission);
        $this->assertSame(2, Hotel::query()->published()->count());
    }

    public function test_banning_requires_reason(): void
    {
        [$admin, $owner] = $this->setUpHost();

        $this->actingAs($admin)
            ->patch(route('manage.admin.hosts.toggle', $owner))
            ->assertSessionHasErrors('reason');

        $this->assertFalse($owner->fresh()->isBanned());
    }

    public function test_owner_cannot_use_admin_host_actions(): void
    {
        [, $owner, $first] = $this->setUpHost();
        $otherOwner = User::factory()->create(['permission' => UserPermission::Owner]);

        $this->actingAs($otherOwner)
            ->patch(route('manage.admin.hosts.hotel', $first), ['reason' => 'Próba bez uprawnień'])
            ->assertForbidden();

        $this->actingAs($otherOwner)
            ->patch(route('manage.admin.hosts.toggle', $owner), ['reason' => 'Próba bez uprawnień'])
            ->assertForbidden();
    }
}
