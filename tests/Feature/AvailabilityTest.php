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

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_booked_room_is_hidden_on_overlapping_dates_and_visible_after_checkout(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $hotel = Hotel::factory()->create([
            'name' => 'Hotel Dostępność Test',
            'status' => HotelStatus::Published,
            'instant_booking' => true,
        ]);
        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
            'quantity' => 1,
            'capacity' => 2,
            'price_per_night' => 180,
        ]);

        $day10 = now()->addDays(10)->toDateString();
        $day11 = now()->addDays(11)->toDateString();
        $day12 = now()->addDays(12)->toDateString();
        $day13 = now()->addDays(13)->toDateString();
        $day14 = now()->addDays(14)->toDateString();

        Booking::query()->create([
            'user_id' => $client->id,
            'room_id' => $room->id,
            'check_in' => $day10,
            'check_out' => $day12,
            'total_price' => 360,
            'payment_status' => PaymentStatus::Paid,
            'status' => BookingStatus::Active,
        ]);

        $this->get(route('hotels.index', [
            'check_in' => $day11,
            'check_out' => $day13,
        ]))
            ->assertOk()
            ->assertDontSee('Hotel Dostępność Test');

        $this->get(route('hotels.index', [
            'check_in' => $day12,
            'check_out' => $day14,
        ]))
            ->assertOk()
            ->assertSee('Hotel Dostępność Test');
    }
}
