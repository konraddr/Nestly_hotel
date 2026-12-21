<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Hotel;
use App\Models\HotelAmenity;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomAmenity;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class NestlyDemoSeeder extends Seeder
{
    private const HOTEL_TARGET = 50;

    /** @var list<string> */
    private const AMENITIES = [
        'Wi-Fi',
        'Basen',
        'Parking',
        'Klimatyzacja',
        'Śniadanie',
        'Kuchnia',
        'Zwierzęta',
        'Telewizor',
        'Strefa SPA',
        'Sauna',
        'Restauracja',
        'Siłownia',
    ];

    /** @var list<array{name: string, district: string, address: string, latitude: float, longitude: float, kind: string, room_name: string, price: int, max_guests: int, bedrooms: int, bathrooms: int, amenities: list<string>, rating: float, instant: bool, cancellation: string, description: string}> */
    private const MOCK_LISTINGS = [
        [
            'name' => 'Loft z widokiem na Wisłę',
            'district' => 'Powiśle',
            'address' => 'ul. Dobra 12, Powiśle',
            'latitude' => 52.2400,
            'longitude' => 21.0290,
            'kind' => 'Apartament',
            'room_name' => 'Loft — cały apartament',
            'price' => 420,
            'max_guests' => 4,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'amenities' => ['Wi-Fi', 'Parking', 'Klimatyzacja', 'Kuchnia'],
            'rating' => 4.96,
            'instant' => true,
            'cancellation' => 'Elastyczne',
            'description' => 'Przestronny loft z panoramicznymi oknami i widokiem na Wisłę. Idealny na romantyczny weekend lub pracę zdalną: szybkie Wi-Fi, ergonomiczne biurko i ekspres do kawy. Kilka minut spacerem od bulwarów i Centrum Nauki Kopernik.',
        ],
        [
            'name' => 'Hotel Aurora Boutique & Spa',
            'district' => 'Śródmieście',
            'address' => 'ul. Nowogrodzka 25, Śródmieście',
            'latitude' => 52.2297,
            'longitude' => 21.0122,
            'kind' => 'Hotel',
            'room_name' => 'Pokój Deluxe',
            'price' => 590,
            'max_guests' => 2,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'amenities' => ['Wi-Fi', 'Basen', 'Parking', 'Śniadanie'],
            'rating' => 4.89,
            'instant' => true,
            'cancellation' => 'Umiarkowane',
            'description' => 'Butikowy hotel w sercu Śródmieścia z całorocznym basenem, strefą spa i restauracją. Pokoje Deluxe oferują łóżko king-size, wannę i bezpłatny minibar. Recepcja czynna całą dobę.',
        ],
        [
            'name' => 'Studio Mokotów Garden',
            'district' => 'Mokotów',
            'address' => 'ul. Puławska 78, Mokotów',
            'latitude' => 52.1935,
            'longitude' => 21.0350,
            'kind' => 'Apartament',
            'room_name' => 'Studio z ogródkiem',
            'price' => 250,
            'max_guests' => 2,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'amenities' => ['Wi-Fi', 'Parking', 'Śniadanie', 'Zwierzęta'],
            'rating' => 4.92,
            'instant' => false,
            'cancellation' => 'Elastyczne',
            'description' => 'Kameralne studio z prywatnym ogródkiem na zielonym Mokotowie. Cisza, dobra komunikacja i świeże pieczywo z lokalnej piekarni pod domem. Śniadanie w cenie.',
        ],
        [
            'name' => 'Rodzinny apartament Wilanów',
            'district' => 'Wilanów',
            'address' => 'ul. Klimczaka 10, Wilanów',
            'latitude' => 52.1650,
            'longitude' => 21.0900,
            'kind' => 'Apartament',
            'room_name' => 'Apartament rodzinny',
            'price' => 680,
            'max_guests' => 6,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'amenities' => ['Wi-Fi', 'Basen', 'Parking', 'Kuchnia'],
            'rating' => 4.98,
            'instant' => true,
            'cancellation' => 'Umiarkowane',
            'description' => 'Rodzinny apartament z trzema sypialniami, dostępem do basenu w budynku i podziemnym parkingiem. W pobliżu Pałac w Wilanowie i duże place zabaw.',
        ],
        [
            'name' => 'Grand Vistula Hotel',
            'district' => 'Praga',
            'address' => 'ul. Wybrzeże Szczecińskie 8, Praga',
            'latitude' => 52.2500,
            'longitude' => 21.0400,
            'kind' => 'Hotel',
            'room_name' => 'Pokój typu Superior',
            'price' => 360,
            'max_guests' => 3,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'amenities' => ['Wi-Fi', 'Basen', 'Klimatyzacja', 'Telewizor'],
            'rating' => 4.81,
            'instant' => true,
            'cancellation' => 'Restrykcyjne',
            'description' => 'Nowoczesny hotel nad Wisłą z basenem na dachu i widokiem na panoramę miasta. Doskonała baza do zwiedzania Pragi i Stadionu Narodowego.',
        ],
        [
            'name' => 'Kameralny pokój przy Starówce',
            'district' => 'Stare Miasto',
            'address' => 'ul. Piwna 16, Stare Miasto',
            'latitude' => 52.2497,
            'longitude' => 21.0122,
            'kind' => 'Pokój',
            'room_name' => 'Pokój prywatny — jedno łóżko',
            'price' => 310,
            'max_guests' => 2,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'amenities' => ['Wi-Fi', 'Śniadanie', 'Klimatyzacja'],
            'rating' => 4.90,
            'instant' => false,
            'cancellation' => 'Elastyczne',
            'description' => 'Klimatyczny pokój w zabytkowej kamienicy przy Rynku Starego Miasta. Gospodyni chętnie poleci najlepsze kawiarnie i ukryte zakątki.',
        ],
    ];

    /** @var list<array{city: string, district: string, latitude: float, longitude: float}> */
    private const DESTINATIONS = [
        ['city' => 'Kraków', 'district' => 'Kazimierz', 'latitude' => 50.0510, 'longitude' => 19.9440],
        ['city' => 'Gdańsk', 'district' => 'Śródmieście', 'latitude' => 54.3520, 'longitude' => 18.6466],
        ['city' => 'Wrocław', 'district' => 'Stare Miasto', 'latitude' => 51.1079, 'longitude' => 17.0385],
        ['city' => 'Poznań', 'district' => 'Jeżyce', 'latitude' => 52.4064, 'longitude' => 16.9252],
        ['city' => 'Zakopane', 'district' => 'Centrum', 'latitude' => 49.2992, 'longitude' => 19.9496],
        ['city' => 'Łódź', 'district' => 'Śródmieście', 'latitude' => 51.7592, 'longitude' => 19.4560],
        ['city' => 'Sopot', 'district' => 'Dolny Sopot', 'latitude' => 54.4416, 'longitude' => 18.5601],
        ['city' => 'Lublin', 'district' => 'Stare Miasto', 'latitude' => 51.2465, 'longitude' => 22.5684],
        ['city' => 'Toruń', 'district' => 'Stare Miasto', 'latitude' => 53.0138, 'longitude' => 18.5984],
        ['city' => 'Katowice', 'district' => 'Śródmieście', 'latitude' => 50.2649, 'longitude' => 19.0238],
    ];

    /** @var list<string> */
    private const SYNTHETIC_AMENITIES = [
        'Wi-Fi', 'Parking', 'Klimatyzacja', 'Kuchnia', 'Telewizor', 'Śniadanie',
        'Zwierzęta', 'Basen', 'Sauna', 'Restauracja', 'Strefa SPA', 'Siłownia',
    ];

    public function run(): void
    {
        $owner = User::query()->where('email', 'owner@demo.pl')->first();
        $reviewers = User::query()
            ->whereIn('email', ['client@demo.pl', 'client2@demo.pl'])
            ->get()
            ->keyBy('email');

        if ($owner === null || $reviewers->count() !== 2) {
            throw new RuntimeException('NestlyDemoSeeder wymaga kont z DemoSeeder. Uruchom DatabaseSeeder.');
        }

        $amenities = [];

        foreach (self::AMENITIES as $name) {
            $amenities[$name] = Amenity::query()->firstOrCreate(['name' => $name], ['icon' => Amenity::guessIcon($name)]);
        }

        foreach (self::MOCK_LISTINGS as $listing) {
            $this->seedListing($listing, $owner->id, $amenities, $reviewers);
        }

        $syntheticIndex = 1;

        while (Hotel::query()->count() < self::HOTEL_TARGET) {
            $listing = $this->syntheticListing($syntheticIndex++);
            $this->seedListing($listing, null, $amenities, $reviewers);
        }

        $this->command?->info(sprintf(
            'NestlyDemoSeeder: %d hoteli, %d pokoi, %d opinii (w tym 6 ofert z makiety).',
            Hotel::query()->count(),
            Room::query()->count(),
            Review::query()->count(),
        ));
    }

    /**
     * @param array<string, Amenity> $amenities
     * @param \Illuminate\Support\Collection<string, User> $reviewers
     * @param array<string, mixed> $listing
     */
    private function seedListing(array $listing, ?int $ownerId, array $amenities, $reviewers): void
    {
        $hotel = Hotel::query()->firstOrCreate(
            ['name' => $listing['name']],
            [
                'owner_id' => $ownerId,
                'description' => $listing['description'],
                'city' => $listing['city'] ?? 'Warszawa',
                'address' => $listing['address'],
                'latitude' => $listing['latitude'],
                'longitude' => $listing['longitude'],
            ],
        );

        $hotelExtras = [];

        if (Schema::hasColumn('hotels', 'property_type')) {
            $hotelExtras['property_type'] = $this->propertyType($listing['kind']);
        }

        if (Schema::hasColumn('hotels', 'instant_booking')) {
            $hotelExtras['instant_booking'] = $listing['instant'];
        }

        if (Schema::hasColumn('hotels', 'cancellation_policy')) {
            $hotelExtras['cancellation_policy'] = mb_strtolower($listing['cancellation']);
        }

        if (Schema::hasColumn('hotels', 'self_check_in')) {
            $hotelExtras['self_check_in'] = true;
        }

        if ($hotelExtras !== []) {
            $hotel->forceFill($hotelExtras)->save();
        }

        $hotelAmenities = [];

        foreach ($listing['amenities'] as $name) {
            $amenity = $amenities[$name] ??= Amenity::query()->firstOrCreate(['name' => $name]);
            $hotelAmenities[] = HotelAmenity::query()->firstOrCreate(
                ['hotel_id' => $hotel->id, 'amenity_id' => $amenity->id],
                ['price' => 0],
            );
        }

        $roomData = [
            'description' => 'Wygodny pokój z dostępem do udogodnień obiektu.',
            'capacity' => $listing['max_guests'],
            'price_per_night' => $listing['price'],
            'quantity' => $listing['kind'] === 'Hotel' ? 5 + ($hotel->id % 6) : 1,
        ];

        $roomExtras = [];

        if (Schema::hasColumn('rooms', 'bedrooms')) {
            $roomExtras['bedrooms'] = $listing['bedrooms'];
        }

        if (Schema::hasColumn('rooms', 'bathrooms')) {
            $roomExtras['bathrooms'] = $listing['bathrooms'];
        }

        $room = Room::query()->firstOrCreate(
            ['hotel_id' => $hotel->id, 'name' => $listing['room_name']],
            $roomData,
        );

        if ($roomExtras !== []) {
            $room->forceFill($roomExtras)->save();
        }

        foreach ($hotelAmenities as $hotelAmenity) {
            RoomAmenity::query()->firstOrCreate(
                ['room_id' => $room->id, 'hotel_amenity_id' => $hotelAmenity->id],
                ['price' => 0],
            );
        }

        $this->seedReviews($hotel, $listing['rating'], $reviewers);
    }

    /**
     * @param \Illuminate\Support\Collection<string, User> $reviewers
     */
    private function seedReviews(Hotel $hotel, float $rating, $reviewers): void
    {
        $rating = $rating >= 4.8 ? 5 : (int) round($rating);
        $reviews = [
            [
                'email' => 'client@demo.pl',
                'rating' => $rating,
                'comment' => 'Świetna lokalizacja, czysto i bardzo wygodnie. Oferta zgadzała się z opisem.',
            ],
            [
                'email' => 'client2@demo.pl',
                'rating' => $rating,
                'comment' => 'Bardzo udany pobyt i dobry kontakt z gospodarzem. Chętnie wrócę.',
            ],
        ];

        foreach ($reviews as $review) {
            Review::query()->firstOrCreate(
                [
                    'hotel_id' => $hotel->id,
                    'user_id' => $reviewers[$review['email']]->id,
                ],
                [
                    'booking_id' => null,
                    'rating' => $review['rating'],
                    'comment' => $review['comment'],
                    'is_banned' => false,
                ],
            );
        }
    }

    /** @return array<string, mixed> */
    private function syntheticListing(int $index): array
    {
        $destination = self::DESTINATIONS[($index - 1) % count(self::DESTINATIONS)];
        $kind = ['Apartament', 'Hotel', 'Dom', 'Pokój'][($index - 1) % 4];
        $amenityStart = ($index - 1) % count(self::SYNTHETIC_AMENITIES);
        $amenities = [];

        for ($offset = 0; $offset < 4; $offset++) {
            $amenities[] = self::SYNTHETIC_AMENITIES[($amenityStart + $offset * 3) % count(self::SYNTHETIC_AMENITIES)];
        }

        $title = match ($kind) {
            'Hotel' => 'Hotel miejski',
            'Dom' => 'Dom na weekend',
            'Pokój' => 'Pokój gościnny',
            default => 'Apartament',
        };

        return [
            'name' => sprintf('Nestly Demo %02d — %s, %s', $index, $title, $destination['city']),
            'city' => $destination['city'],
            'district' => $destination['district'],
            'address' => sprintf('ul. %s %d, %s', $destination['district'], 10 + $index, $destination['district']),
            'latitude' => $destination['latitude'],
            'longitude' => $destination['longitude'],
            'kind' => $kind,
            'room_name' => sprintf('Pokój standardowy %02d', $index),
            'price' => 180 + (($index * 37) % 520),
            'max_guests' => 1 + ($index % 5),
            'bedrooms' => 1 + ($index % 3),
            'bathrooms' => 1 + ($index % 2),
            'amenities' => $amenities,
            'rating' => 4.4 + (($index % 7) / 10),
            'instant' => $index % 3 !== 0,
            'cancellation' => ['Elastyczne', 'Umiarkowane', 'Restrykcyjne'][$index % 3],
            'description' => sprintf(
                'Przykładowy %s w dzielnicy %s w mieście %s. Wygodna baza do zwiedzania, pracy i krótkiego wypoczynku. Obiekt ma podstawowe wyposażenie i prosty proces zameldowania.',
                mb_strtolower($title),
                $destination['district'],
                $destination['city'],
            ),
        ];
    }

    private function propertyType(string $kind): string
    {
        return match ($kind) {
            'Hotel' => 'hotel',
            'Dom' => 'dom',
            'Pokój' => 'pokoj',
            default => 'apartament',
        };
    }
}
