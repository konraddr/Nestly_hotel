<?php

namespace Tests\Feature;

use App\Enums\HotelStatus;
use App\Models\Hotel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T84 – mapa w katalogu (pinezki z wizytówką + mapa gęstości) dostaje wszystkie opublikowane
 * obiekty spełniające filtry, a nie tylko 12 z bieżącej strony listy.
 */
class HotelHeatmapTest extends TestCase
{
    use RefreshDatabase;

    public function test_heatmap_contains_all_published_hotels_not_only_current_page(): void
    {
        Hotel::factory()->count(15)->create(['status' => HotelStatus::Published]);
        Hotel::factory()->create(['status' => HotelStatus::Pending]);
        Hotel::factory()->create(['status' => HotelStatus::Published, 'latitude' => null, 'longitude' => null]);

        $response = $this->get(route('hotels.index'))->assertOk();

        $mapHotels = $response->viewData('mapHotels');

        $this->assertCount(15, $mapHotels);
        $this->assertCount(12, $response->viewData('hotels'));
        $this->assertSame(
            ['id', 'name', 'city', 'address', 'type', 'lat', 'lng', 'price', 'rating', 'reviews', 'photo', 'url'],
            array_keys($mapHotels->first())
        );
        $response->assertSee('Gęstość obiektów');
    }

    public function test_heatmap_respects_city_filter(): void
    {
        Hotel::factory()->count(3)->create(['city' => 'Gdańsk']);
        Hotel::factory()->count(5)->create(['city' => 'Kraków']);

        $response = $this->get(route('hotels.index', ['city' => 'Gdańsk']))->assertOk();

        $this->assertCount(3, $response->viewData('mapHotels'));
    }
}
