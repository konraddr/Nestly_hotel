<?php

namespace Tests\Feature;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_sees_hotel_conversation_and_can_open_thread(): void
    {
        [$owner, $client, $hotel] = $this->seedChatPair();

        Message::query()->create([
            'sender_id' => $client->id,
            'receiver_id' => $owner->id,
            'hotel_id' => $hotel->id,
            'content' => 'Dzień dobry, pytanie o zameldowanie.',
            'is_read' => true,
        ]);

        $this->actingAs($client)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Wiadomości')
            ->assertSee($hotel->name);

        $this->actingAs($client)
            ->get(route('inbox.show', $hotel))
            ->assertOk()
            ->assertSee('id="hotel-chat"', false)
            ->assertSee('data-poll-url', false)
            ->assertSee('data-store-url', false)
            ->assertSee('id="chat-form"', false)
            ->assertSee('id="chat-messages"', false)
            ->assertSee('id="chat-submit"', false);
    }

    public function test_owner_sees_conversations_grouped_by_guest(): void
    {
        [$owner, $client, $hotel] = $this->seedChatPair();

        Message::query()->create([
            'sender_id' => $client->id,
            'receiver_id' => $owner->id,
            'hotel_id' => $hotel->id,
            'content' => 'Czy jest parking?',
            'is_read' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee($client->name)
            ->assertSee($hotel->name);

        $this->actingAs($owner)
            ->get(route('inbox.show', ['hotel' => $hotel, 'peer' => $client->id]))
            ->assertOk()
            ->assertSee('id="hotel-chat"', false)
            ->assertSee((string) $client->id);
    }

    /**
     * @return array{0: User, 1: User, 2: Hotel}
     */
    private function seedChatPair(): array
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $client = User::factory()->create([
            'permission' => UserPermission::Client,
            'name' => 'Anna',
            'last_name' => 'Gość',
        ]);

        $hotel = Hotel::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Hotel Skrzynka',
            'city' => 'Kraków',
            'address' => 'ul. Testowa 1',
            'description' => 'Opis testowy hotelu.',
        ]);

        $hotel->workers()->attach($owner->id, [
            'permissions' => HotelWorkerAccess::values(),
        ]);

        return [$owner, $client, $hotel];
    }
}
