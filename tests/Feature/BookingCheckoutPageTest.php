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

/**
 * T89 – ekran rezerwacji: układ formularz + podsumowanie i informacja o zajętych dniach.
 */
class BookingCheckoutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_page_shows_summary_and_booked_nights(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = Hotel::factory()->create(['owner_id' => $owner->id, 'status' => HotelStatus::Published, 'name' => 'Willa Testowa']);
        $room = Room::factory()->create(['hotel_id' => $hotel->id, 'price_per_night' => 213, 'quantity' => 1, 'capacity' => 4]);

        Booking::query()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'total_price' => 426,
            'payment_status' => PaymentStatus::Pending,
            'status' => BookingStatus::Active,
        ]);

        $response = $this->actingAs($client)
            ->get(route('bookings.create', [$hotel, $room]).'?check_in='.now()->addDay()->toDateString().'&check_out='.now()->addDays(3)->toDateString().'&guests=2')
            ->assertOk()
            ->assertSee('Potwierdź i zarezerwuj')
            ->assertSee('Willa Testowa')
            ->assertSee('Zasady rezerwacji')
            ->assertSee('2 gości (maks. 4)')
            ->assertSee('426 zł');

        $booked = $response->viewData('bookedNights');
        $this->assertSame([now()->addDays(5)->toDateString(), now()->addDays(6)->toDateString()], $booked);
    }
}
