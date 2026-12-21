<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\HotelWorkerAccess;
use App\Enums\PaymentStatus;
use App\Enums\UserPermission;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Message;
use App\Models\Room;
use App\Models\User;
use App\Services\ChatRecipientService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatRecipientTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_who_messaged_hotel_appears_in_recipient_select_for_owner(): void
    {
        [$owner, $client, $hotel] = $this->seedHotelStaff();

        Message::query()->create([
            'sender_id' => $client->id,
            'receiver_id' => $owner->id,
            'hotel_id' => $hotel->id,
            'content' => 'Czy jest parking?',
        ]);

        $receivers = app(ChatRecipientService::class)->receiversForHotel($hotel, $owner);

        $this->assertTrue($receivers->contains('id', $client->id));
        $this->assertSame(
            $client->id,
            app(ChatRecipientService::class)->defaultReceiverId($hotel, $receivers, $owner)
        );
    }

    public function test_guest_can_only_message_the_host(): void
    {
        [$owner, $client, $hotel, $worker] = $this->seedHotelStaff();

        $receivers = app(ChatRecipientService::class)->receiversForHotel($hotel, $client);

        $this->assertSame([$owner->id], $receivers->pluck('id')->all());
        $this->assertFalse($receivers->contains('id', $client->id));
        $this->assertFalse($receivers->contains('id', $worker->id));
        $this->assertSame(
            $owner->id,
            app(ChatRecipientService::class)->defaultReceiverId($hotel, $receivers, $client)
        );
    }

    public function test_host_can_only_message_booking_guests(): void
    {
        [$owner, $client, $hotel, $worker] = $this->seedHotelStaff();
        $this->seedBooking($client, $hotel);

        $receivers = app(ChatRecipientService::class)->receiversForHotel($hotel, $owner);

        $this->assertSame([$client->id], $receivers->pluck('id')->all());
        $this->assertFalse($receivers->contains('id', $owner->id));
        $this->assertFalse($receivers->contains('id', $worker->id));
        $this->assertSame(
            $client->id,
            app(ChatRecipientService::class)->defaultReceiverId($hotel, $receivers, $owner)
        );
    }

    public function test_worker_cannot_be_chosen_as_chat_recipient(): void
    {
        [$owner, $client, $hotel, $worker] = $this->seedHotelStaff();
        $this->seedBooking($client, $hotel);

        $receivers = app(ChatRecipientService::class)->receiversForHotel($hotel, $worker);

        $this->assertSame([$client->id], $receivers->pluck('id')->all());
        $this->assertFalse($receivers->contains('id', $worker->id));
        $this->assertFalse($receivers->contains('id', $owner->id));
    }

    public function test_guest_chat_page_hides_self_and_worker_from_recipient_list(): void
    {
        [$owner, $client, $hotel, $worker] = $this->seedHotelStaff();

        $this->actingAs($client)
            ->get(route('manage.hotels.chat', $hotel))
            ->assertOk()
            ->assertSee('name="receiver_id"', false)
            ->assertSee('value="'.$owner->id.'"', false)
            ->assertDontSee('(ja)')
            ->assertDontSee('<select name="receiver_id"', false)
            ->assertDontSee('<option value="'.$client->id.'"', false)
            ->assertDontSee('<option value="'.$worker->id.'"', false);
    }

    public function test_guest_cannot_send_message_to_self_or_worker(): void
    {
        [$owner, $client, $hotel, $worker] = $this->seedHotelStaff();

        $this->actingAs($client)
            ->postJson(route('manage.hotels.messages.store', $hotel), [
                'receiver_id' => $client->id,
                'content' => 'Wiadomość do siebie',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('receiver_id');

        $this->actingAs($client)
            ->postJson(route('manage.hotels.messages.store', $hotel), [
                'receiver_id' => $worker->id,
                'content' => 'Wiadomość do pracownika',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('receiver_id');

        $this->actingAs($client)
            ->postJson(route('manage.hotels.messages.store', $hotel), [
                'receiver_id' => $owner->id,
                'content' => 'Dzień dobry, pytanie o pokój.',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('messages', [
            'sender_id' => $client->id,
            'receiver_id' => $owner->id,
            'hotel_id' => $hotel->id,
            'content' => 'Dzień dobry, pytanie o pokój.',
        ]);
    }

    /**
     * @return array{0: User, 1: User, 2: Hotel, 3: User}
     */
    private function seedHotelStaff(): array
    {
        $owner = User::factory()->create([
            'permission' => UserPermission::Owner,
            'name' => 'Anna',
        ]);
        $client = User::factory()->create([
            'permission' => UserPermission::Client,
            'name' => 'Maria',
        ]);
        $worker = User::factory()->create([
            'permission' => UserPermission::Worker,
            'name' => 'Piotr',
        ]);

        $hotel = Hotel::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Test Hotel',
            'city' => 'Kraków',
            'address' => 'ul. Testowa 1',
            'description' => 'Opis testowy hotelu.',
        ]);

        $hotel->workers()->attach($owner->id, [
            'permissions' => HotelWorkerAccess::values(),
        ]);
        $hotel->workers()->attach($worker->id, [
            'permissions' => [HotelWorkerAccess::Chat->value],
        ]);

        return [$owner, $client, $hotel, $worker];
    }

    private function seedBooking(User $client, Hotel $hotel): void
    {
        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
        ]);

        Booking::query()->create([
            'user_id' => $client->id,
            'room_id' => $room->id,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'total_price' => 400,
            'payment_status' => PaymentStatus::Pending,
            'status' => BookingStatus::Active,
        ]);
    }
}
