<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserPermission;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFormLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_review_form_uses_nestly_account_layout(): void
    {
        [$client, $hotel] = $this->seedEligibleStay();

        $this->actingAs($client)
            ->get(route('manage.hotels.reviews.create', $hotel))
            ->assertOk()
            ->assertSee('Jak minął pobyt?')
            ->assertSee('Opublikuj opinię')
            ->assertSee('Panel podróżnego')
            ->assertSee('data-star-input', false)
            ->assertDontSee('layouts.app', false)
            ->assertDontSee('card-header bg-primary', false)
            ->assertDontSee('btn btn-primary', false);
    }

    public function test_edit_review_form_uses_nestly_account_layout(): void
    {
        [$client, $hotel, $booking] = $this->seedEligibleStay();

        $review = Review::query()->create([
            'booking_id' => $booking->id,
            'user_id' => $client->id,
            'hotel_id' => $hotel->id,
            'rating' => 4,
            'comment' => 'Bardzo dobry pobyt w tym hotelu.',
            'is_banned' => false,
        ]);

        $this->actingAs($client)
            ->get(route('manage.hotels.reviews.edit', [$hotel, $review]))
            ->assertOk()
            ->assertSee('Edytuj opinię')
            ->assertSee('Zapisz zmiany')
            ->assertSee('Panel podróżnego')
            ->assertSee('data-star-input', false)
            ->assertDontSee('card-header bg-warning', false)
            ->assertDontSee('btn btn-warning', false);
    }

    /**
     * @return array{0: User, 1: Hotel, 2: Booking}
     */
    private function seedEligibleStay(): array
    {
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        $hotel = Hotel::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Hotel Opinie',
            'city' => 'Kraków',
            'address' => 'ul. Testowa 1',
            'description' => 'Opis testowy hotelu.',
        ]);

        $room = Room::factory()->create([
            'hotel_id' => $hotel->id,
            'name' => 'Pokój Deluxe',
        ]);

        $booking = Booking::query()->create([
            'user_id' => $client->id,
            'room_id' => $room->id,
            'check_in' => now()->subDays(10)->toDateString(),
            'check_out' => now()->subDays(7)->toDateString(),
            'total_price' => 900,
            'payment_status' => PaymentStatus::Paid,
            'status' => BookingStatus::Completed,
        ]);

        return [$client, $hotel, $booking];
    }
}
