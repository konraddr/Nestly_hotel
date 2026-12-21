<?php

namespace Tests\Feature;

use App\Enums\HotelStatus;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_shows_overview_and_stub_tabs(): void
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);

        $this->actingAs($admin)
            ->get(route('manage.admin.index'))
            ->assertOk()
            ->assertSee('Panel Super Admina')
            ->assertSee('Wartość rezerwacji (GMV)')
            ->assertSee('Aktywne oferty')
            ->assertSee('Wymaga uwagi')
            ->assertSee('Role w zespole')
            ->assertSee('AI Vibe Search')
            ->assertSee('Ostatnie zdarzenia');

        $this->actingAs($admin)
            ->get(route('manage.admin.index', ['tab' => 'users']))
            ->assertOk()
            ->assertSee('Szukaj użytkownika');
    }

    public function test_pending_offer_is_hidden_until_admin_approves_and_blocked_offer_disappears(): void
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = Hotel::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Nowa Oferta Moderacji',
            'status' => HotelStatus::Pending,
        ]);

        $this->get(route('hotels.index'))
            ->assertOk()
            ->assertDontSee('Nowa Oferta Moderacji');

        $this->get(route('hotels.show', $hotel))->assertNotFound();

        $this->actingAs($admin)
            ->get(route('manage.admin.index', ['tab' => 'moderation']))
            ->assertOk()
            ->assertSee('Nowa Oferta Moderacji')
            ->assertSee('Zatwierdź')
            ->assertSee('Odrzuć')
            ->assertDontSee('Zablokuj');

        $this->actingAs($admin)
            ->patch(route('manage.admin.moderation.approve', $hotel))
            ->assertRedirect(route('manage.admin.index', ['tab' => 'moderation', 'status' => 'pending']));

        $this->assertSame(HotelStatus::Published, $hotel->fresh()->status);

        $this->get(route('hotels.index'))
            ->assertOk()
            ->assertSee('Nowa Oferta Moderacji');

        $this->actingAs($admin)
            ->get(route('manage.admin.index', ['tab' => 'moderation', 'status' => 'published']))
            ->assertOk()
            ->assertSee('Zablokuj');

        $this->actingAs($admin)
            ->patch(route('manage.admin.moderation.block', $hotel), ['status' => 'published'])
            ->assertRedirect();

        $this->assertSame(HotelStatus::Blocked, $hotel->fresh()->status);

        // komunikat „zablokowano …” z nazwą oferty zostaje w sesji do następnej strony – czyścimy go,
        // żeby sprawdzać sam katalog, a nie powiadomienie
        $this->flushSession();

        $this->get(route('hotels.index'))
            ->assertOk()
            ->assertDontSee('Nowa Oferta Moderacji');

        $this->actingAs($admin)
            ->get(route('manage.admin.index', ['tab' => 'moderation', 'status' => 'blocked']))
            ->assertOk()
            ->assertSee('Przywróć');

        $this->actingAs($admin)
            ->patch(route('manage.admin.moderation.restore', $hotel), ['status' => 'blocked'])
            ->assertRedirect();

        $this->assertSame(HotelStatus::Published, $hotel->fresh()->status);
    }

    public function test_admin_can_reject_pending_offer_back_to_draft(): void
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = Hotel::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Oferta Do Poprawy',
            'status' => HotelStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->patch(route('manage.admin.moderation.reject', $hotel), [
                'reason' => 'Niepełny opis',
            ])
            ->assertRedirect(route('manage.admin.index', ['tab' => 'moderation', 'status' => 'pending']));

        $this->assertSame(HotelStatus::Draft, $hotel->fresh()->status);

        $this->flushSession(); // usuwa komunikat z nazwą oferty, zostaje sam katalog

        $this->get(route('hotels.index'))
            ->assertOk()
            ->assertDontSee('Oferta Do Poprawy');
    }

    public function test_host_created_hotel_starts_as_pending(): void
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);

        $this->actingAs($owner)
            ->post(route('manage.hotels.store'), [
                'name' => 'Kreator Testowy',
                'city' => 'Kraków',
                'address' => 'ul. Testowa 1',
                'description' => 'Opis nowej oferty gospodarza do weryfikacji.',
            ])
            ->assertRedirect(route('manage.hotels.index'));

        $hotel = Hotel::query()->where('name', 'Kreator Testowy')->first();

        $this->assertNotNull($hotel);
        $this->assertSame(HotelStatus::Pending, $hotel->status);

        $this->get(route('hotels.index'))
            ->assertDontSee('Kreator Testowy');
    }

    public function test_owner_cannot_approve_or_block_offers(): void
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = Hotel::factory()->create([
            'owner_id' => $owner->id,
            'status' => HotelStatus::Pending,
        ]);

        $this->actingAs($owner)
            ->patch(route('manage.admin.moderation.approve', $hotel))
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('manage.admin.moderation.reject', $hotel))
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('manage.admin.moderation.block', $hotel))
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('manage.admin.moderation.restore', $hotel))
            ->assertForbidden();
    }
}
