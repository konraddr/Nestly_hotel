<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Models\Amenity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T87 – katalog udogodnień z ikonami (tylko administrator).
 */
class AmenityCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['permission' => UserPermission::Administrator]);
    }

    public function test_admin_adds_amenity_with_icon(): void
    {
        $this->actingAs($this->admin())
            ->post(route('manage.amenities.store'), ['name' => 'Sejf w pokoju', 'icon' => 'lock'])
            ->assertRedirect(route('manage.amenities.index'));

        $amenity = Amenity::query()->where('name', 'Sejf w pokoju')->first();
        $this->assertSame('lock', $amenity->icon);
        $this->assertSame('lock', $amenity->iconName());
    }

    public function test_icon_is_required_and_must_be_from_the_list(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('manage.amenities.store'), ['name' => 'Bez ikony'])
            ->assertSessionHasErrors('icon');

        $this->actingAs($admin)
            ->post(route('manage.amenities.store'), ['name' => 'Zła ikona', 'icon' => 'rakieta'])
            ->assertSessionHasErrors('icon');

        $this->assertSame(0, Amenity::query()->count());
    }

    public function test_admin_changes_icon_and_catalog_uses_nestly_modal(): void
    {
        $admin = $this->admin();
        $amenity = Amenity::query()->create(['name' => 'Basen']);

        $this->assertSame('pool', $amenity->iconName()); // dopasowanie po nazwie, gdy brak ikony

        $this->actingAs($admin)
            ->put(route('manage.amenities.update', $amenity), ['name' => 'Basen kryty', 'icon' => 'sparkles'])
            ->assertRedirect(route('manage.amenities.index'));

        $this->assertSame('sparkles', $amenity->fresh()->icon);

        $this->actingAs($admin)
            ->get(route('manage.amenities.index'))
            ->assertOk()
            ->assertSee('Basen kryty')
            ->assertSee('data-modal-open="deleteAmenity'.$amenity->id.'"', false)
            ->assertDontSee('modal fade', false);

        $this->actingAs($admin)->get(route('manage.amenities.create'))->assertOk()->assertSee('Wi-Fi / internet');
    }

    public function test_owner_cannot_manage_catalog(): void
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);

        $this->actingAs($owner)
            ->post(route('manage.amenities.store'), ['name' => 'Próba', 'icon' => 'wifi'])
            ->assertForbidden();
    }
}
