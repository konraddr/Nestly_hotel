<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T91 – ustawienia platformy działają w aplikacji, a stare listy admina prowadzą do panelu.
 */
class PlatformRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_price_respects_platform_minimum(): void
    {
        Setting::set('min_price', 80);
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = Hotel::factory()->create(['owner_id' => $owner->id]);

        $payload = ['name' => 'Pokój testowy', 'description' => 'Opis pokoju testowego.', 'capacity' => 2, 'quantity' => 1];

        $this->actingAs($owner)
            ->post(route('manage.rooms.store', $hotel), $payload + ['price_per_night' => 50])
            ->assertSessionHasErrors('price_per_night');

        $this->assertSame(0, $hotel->rooms()->count());
    }

    public function test_legacy_admin_lists_redirect_to_panel_tabs(): void
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);

        $this->actingAs($admin)->get(route('manage.admin.users.index'))
            ->assertRedirect(route('manage.admin.index', ['tab' => 'users']));
        $this->actingAs($admin)->get(route('manage.admin.hotels.index'))
            ->assertRedirect(route('manage.admin.index', ['tab' => 'hosts']));

        $this->actingAs($admin)->get(route('manage.admin.index', ['tab' => 'platform']))
            ->assertOk()
            ->assertSee('Otwórz ustawienia platformy')
            ->assertDontSee('W przygotowaniu');
    }

    public function test_menus_use_clear_names(): void
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);

        $this->actingAs($owner)->get(route('manage.hotels.index'))
            ->assertOk()
            ->assertSee('Raporty i statystyki')
            ->assertSee('Pomoc i zgłoszenia')
            ->assertDontSee('Zgłoszenia i raporty');
    }
}
