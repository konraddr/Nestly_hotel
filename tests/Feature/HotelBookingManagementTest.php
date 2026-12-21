<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\HotelWorkerAccess;
use App\Enums\PaymentStatus;
use App\Enums\UserPermission;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelBookingManagementTest extends TestCase
{
    use RefreshDatabase;

    private function hotelFor(User $owner): Hotel
    {
        $hotel = Hotel::factory()->create(['owner_id' => $owner->id]);
        $hotel->workers()->attach($owner->id, [
            'permissions' => HotelWorkerAccess::values(),
        ]);

        return $hotel;
    }

    private function booking(Room $room, User $guest, BookingStatus $status): Booking
    {
        return Booking::query()->create([
            'user_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => now()->addDays(8)->toDateString(),
            'check_out' => now()->addDays(11)->toDateString(),
            'total_price' => 750,
            'payment_status' => PaymentStatus::Pending,
            'status' => $status,
        ]);
    }

    public function test_booking_list_filters_by_status_and_unknown_status_shows_all(): void
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = $this->hotelFor($owner);
        $room = Room::factory()->create(['hotel_id' => $hotel->id]);
        $pendingGuest = User::factory()->create(['name' => 'Pending Guest']);
        $activeGuest = User::factory()->create(['name' => 'Active Guest']);
        $this->booking($room, $pendingGuest, BookingStatus::Pending);
        $this->booking($room, $activeGuest, BookingStatus::Active);

        $this->actingAs($owner)
            ->get(route('manage.hotels.bookings.index', ['hotel' => $hotel, 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending Guest')
            ->assertDontSee('Active Guest')
            ->assertSee('Oczekujące');

        $this->actingAs($owner)
            ->get(route('manage.hotels.bookings.index', ['hotel' => $hotel, 'status' => 'unknown']))
            ->assertOk()
            ->assertSee('Pending Guest')
            ->assertSee('Active Guest');
    }

    public function test_pending_booking_details_offer_request_actions(): void
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $hotel = $this->hotelFor($owner);
        $room = Room::factory()->create(['hotel_id' => $hotel->id]);
        $guest = User::factory()->create(['name' => 'Pending Guest']);
        $booking = $this->booking($room, $guest, BookingStatus::Pending);

        $this->actingAs($owner)
            ->get(route('manage.hotels.bookings.show', [$hotel, $booking]))
            ->assertOk()
            ->assertSee('Akceptuj prośbę')
            ->assertSee('Odrzuć prośbę')
            ->assertSee(route('manage.booking-requests.accept', $booking))
            ->assertSee(route('manage.booking-requests.reject', $booking));
    }
}
