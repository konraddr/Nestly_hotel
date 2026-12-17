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

class UnpaidPenaltyTest extends TestCase
{
    use RefreshDatabase;

    public function test_penalty_command_cancels_overdue_unpaid_booking_and_bans_client(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $hotel = Hotel::factory()->create([
            'status' => HotelStatus::Published,
            'instant_booking' => true,
        ]);
        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
            'quantity' => 1,
        ]);

        $booking = Booking::query()->create([
            'user_id' => $client->id,
            'room_id' => $room->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'total_price' => 300,
            'payment_status' => PaymentStatus::Pending,
            'status' => BookingStatus::Active,
        ]);

        $booking->forceFill([
            'created_at' => now()->subHours(config('bookings.unpaid_grace_hours') + 1),
        ])->save();

        $this->artisan('bookings:penalize-unpaid')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(UserPermission::Banned, $client->fresh()->permission);
    }

    public function test_penalty_command_leaves_recent_unpaid_booking_untouched(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $hotel = Hotel::factory()->create([
            'status' => HotelStatus::Published,
            'instant_booking' => true,
        ]);
        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
            'quantity' => 1,
        ]);

        $booking = Booking::query()->create([
            'user_id' => $client->id,
            'room_id' => $room->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'total_price' => 300,
            'payment_status' => PaymentStatus::Pending,
            'status' => BookingStatus::Active,
        ]);

        $this->artisan('bookings:penalize-unpaid')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Active, $booking->fresh()->status);
        $this->assertSame(UserPermission::Client, $client->fresh()->permission);
    }
}
