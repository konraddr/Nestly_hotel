<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\HotelStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserPermission;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_book_pay_and_cancel_a_free_room(): void
    {
        [$client, $hotel, $room] = $this->publishedStay(pricePerNight: 200);
        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();

        $response = $this->actingAs($client)->post(route('bookings.store', [$hotel, $room]), [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $booking = Booking::query()->first();

        $this->assertNotNull($booking);
        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'user_id' => $client->id,
            'room_id' => $room->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'total_price' => 400,
            'payment_status' => PaymentStatus::Pending->value,
            'status' => BookingStatus::Active->value,
        ]);
        $this->assertSame('400.00', $booking->total_price);

        $this->actingAs($client)
            ->post(route('bookings.pay', $booking))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $booking->fresh()->payment_status);

        $this->actingAs($client)
            ->post(route('bookings.cancel', $booking))
            ->assertRedirect(route('bookings.index'));

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_client_cannot_cancel_someone_elses_booking(): void
    {
        [$ownerClient, $hotel, $room] = $this->publishedStay();
        $otherClient = User::factory()->create(['permission' => UserPermission::Client]);

        $booking = Booking::query()->create([
            'user_id' => $ownerClient->id,
            'room_id' => $room->id,
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
            'total_price' => 400,
            'payment_status' => PaymentStatus::Pending,
            'status' => BookingStatus::Active,
        ]);

        $this->actingAs($otherClient)
            ->post(route('bookings.cancel', $booking))
            ->assertForbidden();

        $this->assertSame(BookingStatus::Active, $booking->fresh()->status);
        $this->assertSame($hotel->id, $booking->room->hotel_id);
    }

    /**
     * @return array{0: User, 1: Hotel, 2: Room}
     */
    private function publishedStay(float $pricePerNight = 200): array
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = Hotel::factory()->create([
            'owner_id' => $owner->id,
            'status' => HotelStatus::Published,
            'instant_booking' => true,
        ]);
        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
            'price_per_night' => $pricePerNight,
            'quantity' => 1,
            'capacity' => 2,
        ]);

        return [$client, $hotel, $room];
    }
}
