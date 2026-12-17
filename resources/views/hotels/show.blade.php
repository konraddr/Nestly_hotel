@extends('layouts.nestly')

@section('title', $hotel->name)
@section('route', 'listing')

@section('content')
    @php
        $hotel->loadMissing(['owner', 'rooms']);

        $plural = fn (int $n, string $one, string $few, string $many) => $n === 1
            ? $one
            : (($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20)) ? $few : $many);

        $reviewCount = $hotelReviews->count();
        $averageRating = $reviewCount > 0 ? (float) $hotelReviews->avg('rating') : null;

        $propertyType = $hotel->property_type;
        $cancellationPolicy = $hotel->cancellation_policy;

        // Układ obiektu liczony z pokoi (pola bedrooms / bathrooms / capacity z T43)
        $maxGuests = (int) $hotel->rooms->max('capacity');
        $bedrooms = (int) $hotel->rooms->max('bedrooms');
        $bathrooms = (int) $hotel->rooms->max('bathrooms');
        $layoutParts = array_filter([
            $maxGuests > 0 ? 'do '.$maxGuests.' '.$plural($maxGuests, 'gościa', 'gości', 'gości') : null,
            $bedrooms > 0 ? $bedrooms.' '.$plural($bedrooms, 'sypialnia', 'sypialnie', 'sypialni') : null,
            $bathrooms > 0 ? $bathrooms.' '.$plural($bathrooms, 'łazienka', 'łazienki', 'łazienek') : null,
            $hotel->rooms->count().' '.$plural($hotel->rooms->count(), 'typ pokoju', 'typy pokoi', 'typów pokoi'),
        ]);

        $ownerName = $hotel->owner?->name;
        $ownerInitials = collect(preg_split('/\s+/', trim((string) $ownerName)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        $amenityIcon = function (string $name): string {
            $name = mb_strtolower($name);

            return match (true) {
                str_contains($name, 'wi-fi') || str_contains($name, 'wifi') || str_contains($name, 'internet') => 'wifi',
                str_contains($name, 'basen') => 'pool',
                str_contains($name, 'parking') || str_contains($name, 'garaż') => 'parking',
                str_contains($name, 'klimatyz') => 'snow',
                str_contains($name, 'śniad') || str_contains($name, 'kaw') || str_contains($name, 'ekspres') => 'coffee',
                str_contains($name, 'kuch') || str_contains($name, 'aneks') => 'kitchen',
                str_contains($name, 'zwierz') || str_contains($name, 'pies') => 'paw',
                str_contains($name, 'telew') || str_contains($name, 'tv') => 'tv',
                str_contains($name, 'łóż') || str_contains($name, 'pościel') => 'bed',
                str_contains($name, 'łazien') || str_contains($name, 'wann') || str_contains($name, 'prysz') => 'bath',
                default => 'check',
            };
        };

        $canManageRooms = auth()->check()
            && app(\App\Services\HotelAccessService::class)->userCanAccess(auth()->user(), $hotel, \App\Enums\HotelWorkerAccess::Rooms);

        $backUrl = url()->previous();
        if ($backUrl === url()->current() || $backUrl === request()->fullUrl()) {
            $backUrl = route('hotels.index');
        }

        $hasCoordinates = $hotel->latitude && $hotel->longitude;
        $paginationView = view()->exists('vendor.pagination.nestly') ? 'vendor.pagination.nestly' : null;
    @endphp

    <main class="page detail-page">
        <a class="back-link" href="{{ $backUrl }}">
            <x-ui.icon name="left" :size="16" />
            Wróć do wyników
        </a>

        <div class="detail-head">
            <div>
                <h1>{{ $hotel->name }}</h1>
                <p>
                    <span class="rating">
                        <x-ui.icon name="star" :size="14" />
                        @if ($averageRating !== null)
                            {{ number_format($averageRating, 2, ',', ' ') }}
                            <em>({{ $reviewCount }} {{ $plural($reviewCount, 'opinia', 'opinie', 'opinii') }})</em>
                        @else
                            <em>Brak opinii</em>
                        @endif
                    </span>
                    <span class="sep"></span>
                    <x-ui.icon name="pin" :size="14" />
                    {{ $hotel->city }}@if ($hotel->address), {{ $hotel->address }}@endif
                    @if ($propertyType)
                        <span class="sep"></span>
                        <span class="badge inline">
                            <x-ui.icon name="home" :size="13" />
                            {{ $propertyType->label() }}
                        </span>
                    @endif
                </p>
            </div>
        </div>

        @include('partials.hotel-public-photo-gallery')

        <div class="detail-layout">
            <div class="detail-main">
                <section class="host-row">
                    <div>
                        <h2>{{ $propertyType?->label() ?? 'Obiekt' }} · {{ $hotel->city }}</h2>
                        @if ($layoutParts !== [])
                            <p>{{ implode(' · ', $layoutParts) }}</p>
                        @endif
                    </div>
                    @if ($ownerName)
                        <div class="host-chip">
                            <span class="avatar">{{ $ownerInitials ?: '?' }}</span>
                            <div>
                                <small>Gospodarz</small>
                                <strong>{{ $ownerName }}</strong>
                            </div>
                        </div>
                    @endif
                </section>

                @if ($hotel->instant_booking || $cancellationPolicy || $hotel->self_check_in)
                    <section class="highlights">
                        @if ($hotel->instant_booking)
                            <div>
                                <x-ui.icon name="zap" :size="20" />
                                <span>
                                    <strong>Natychmiastowa rezerwacja</strong>
                                    <small>Potwierdzenie od razu, bez czekania na gospodarza.</small>
                                </span>
                            </div>
                        @endif
                        @if ($cancellationPolicy)
                            <div>
                                <x-ui.icon name="shield" :size="20" />
                                <span>
                                    <strong>Zasady anulowania: {{ $cancellationPolicy->label() }}</strong>
                                    <small>{{ $cancellationPolicy->description() }}</small>
                                </span>
                            </div>
                        @endif
                        @if ($hotel->self_check_in)
                            <div>
                                <x-ui.icon name="door" :size="20" />
                                <span>
                                    <strong>Samodzielne zameldowanie</strong>
                                    <small>Skrytka na klucze lub recepcja 24/7.</small>
                                </span>
                            </div>
                        @endif
                    </section>
                @endif

                <section class="detail-section">
                    <h3>O obiekcie</h3>
                    <p>{{ $hotel->description }}</p>
                </section>

                <section class="detail-section" id="lokalizacja">
                    <h3><x-ui.icon name="map" :size="18" /> Gdzie się znajdziesz</h3>
                    <p>{{ $hotel->address }}, {{ $hotel->city }}</p>
                    @if ($hasCoordinates)
                        <div id="hotel-map-show"
                             class="detail-map"
                             data-lat="{{ $hotel->latitude }}"
                             data-lng="{{ $hotel->longitude }}"
                             data-address="{{ $hotel->address }}, {{ $hotel->city }}">
                        </div>
                    @else
                        <p class="hint"><x-ui.icon name="info" :size="14" /> Obiekt nie ma jeszcze zapisanej lokalizacji na mapie.</p>
                    @endif
                </section>

                <section class="detail-section">
                    <h3>Udogodnienia</h3>
                    @if ($hotel->amenities->isNotEmpty())
                        <ul class="amenity-grid">
                            @foreach ($hotel->amenities as $amenity)
                                <li>
                                    <x-ui.icon :name="$amenityIcon($amenity->name)" :size="20" />
                                    <span>
                                        {{ $amenity->name }}
                                        <small class="amenity-price">
                                            @if ((float) $amenity->pivot->price > 0)
                                                {{ number_format((float) $amenity->pivot->price, 2, ',', ' ') }} zł
                                            @else
                                                w cenie
                                            @endif
                                        </small>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="hint">Gospodarz nie przypisał jeszcze udogodnień.</p>
                    @endif
                </section>

                <section class="detail-section" id="pokoje">
                    <div class="detail-section-head">
                        <h3>
                            <x-ui.icon name="bed" :size="18" />
                            @if ($staySearch['active'])
                                Wolne pokoje w wybranym terminie
                            @else
                                Dostępne pokoje
                            @endif
                        </h3>
                        <form method="GET" action="{{ route('hotels.show', $hotel) }}" class="room-sort">
                            @foreach (request()->except(['room_sort', 'page']) as $key => $value)
                                @if (is_array($value))
                                    @continue
                                @endif
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <label for="room_sort">Sortuj:</label>
                            <select id="room_sort" name="room_sort" onchange="this.form.submit()">
                                <option value="price_asc" @selected($roomSort === 'price_asc')>Cena rosnąco</option>
                                <option value="price_desc" @selected($roomSort === 'price_desc')>Cena malejąco</option>
                                <option value="name_asc" @selected($roomSort === 'name_asc')>Nazwa A–Z</option>
                                <option value="name_desc" @selected($roomSort === 'name_desc')>Nazwa Z–A</option>
                                <option value="capacity_asc" @selected($roomSort === 'capacity_asc')>Miejsca rosnąco</option>
                                <option value="capacity_desc" @selected($roomSort === 'capacity_desc')>Miejsca malejąco</option>
                            </select>
                            <noscript><button type="submit" class="ghost-button small">Pokaż</button></noscript>
                        </form>
                    </div>

                    @if ($canManageRooms)
                        <x-ui.button variant="ghost" size="small" icon="plus" class="room-add"
                                     href="{{ route('manage.rooms.create', $hotel) }}">
                            Dodaj pokój (panel)
                        </x-ui.button>
                    @endif

                    <div class="room-list">
                        @forelse ($rooms as $room)
                            <article class="room-card">
                                <div class="room-card-head">
                                    <div>
                                        <h4>{{ $room->name }}</h4>
                                        <div class="room-meta">
                                            <x-ui.pill color="gray">{{ $room->capacity }} os.</x-ui.pill>
                                            @if ($room->bedrooms)
                                                <x-ui.pill color="gray">{{ $room->bedrooms }} {{ $plural((int) $room->bedrooms, 'sypialnia', 'sypialnie', 'sypialni') }}</x-ui.pill>
                                            @endif
                                            @if ($room->bathrooms)
                                                <x-ui.pill color="gray">{{ $room->bathrooms }} {{ $plural((int) $room->bathrooms, 'łazienka', 'łazienki', 'łazienek') }}</x-ui.pill>
                                            @endif
                                            <x-ui.pill color="blue">{{ $room->quantity }} szt.</x-ui.pill>
                                        </div>
                                    </div>
                                    <p class="room-price">
                                        <strong>{{ number_format((float) $room->price_per_night, 0, ',', ' ') }} zł</strong>
                                        <span>/ noc</span>
                                    </p>
                                </div>

                                @if ($room->description)
                                    <p class="room-description">{{ Str::limit($room->description, 160) }}</p>
                                @endif

                                @if ($room->photos->isNotEmpty())
                                    <div class="room-photos">
                                        @foreach ($room->photos as $photo)
                                            <button type="button"
                                                    data-lightbox-open="room-{{ $room->id }}"
                                                    data-lightbox-index="{{ $loop->index }}">
                                                <img src="{{ $photo->url() }}" alt="{{ $room->name }}, zdjęcie {{ $loop->iteration }}" loading="lazy">
                                            </button>
                                        @endforeach
                                    </div>
                                    @include('partials.photo-lightbox', ['lightboxId' => 'room-'.$room->id, 'photos' => $room->photos])
                                @endif

                                @if ($room->roomAmenities->isNotEmpty())
                                    <div class="room-amenities">
                                        <p>
                                            <strong>W standardzie:</strong>
                                            @forelse ($room->standardAmenities() as $roomAmenity)
                                                <span class="room-amenity">
                                                    <x-ui.icon name="check" :size="13" />
                                                    {{ $roomAmenity->hotelAmenity->amenity->name }}
                                                </span>
                                            @empty
                                                <span class="muted">—</span>
                                            @endforelse
                                        </p>
                                        <p>
                                            <strong>Opcjonalnie płatne (wybór przy rezerwacji):</strong>
                                            @forelse ($room->optionalPaidAmenities() as $roomAmenity)
                                                <span class="room-amenity">
                                                    {{ $roomAmenity->hotelAmenity->amenity->name }}
                                                    — {{ number_format((float) $roomAmenity->price, 2, ',', ' ') }} zł
                                                </span>
                                            @empty
                                                <span class="muted">Brak płatnych dodatków.</span>
                                            @endforelse
                                        </p>
                                    </div>
                                @endif

                                <div class="room-card-actions">
                                    @auth
                                        <x-ui.button variant="primary" size="small" icon="calendar"
                                                     href="{{ route('bookings.create', [$hotel, $room]).($stayQuery !== [] ? '?'.http_build_query($stayQuery) : '') }}">
                                            Rezerwuj
                                        </x-ui.button>
                                    @else
                                        <x-ui.button variant="ghost" size="small" icon="user" href="{{ route('login') }}">
                                            Zaloguj się, aby zarezerwować
                                        </x-ui.button>
                                    @endauth
                                </div>
                            </article>
                        @empty
                            <x-ui.empty icon="bed"
                                        :title="$staySearch['active'] ? 'Brak wolnych pokoi w podanym terminie.' : 'Brak dostępnych pokoi.'"
                                        :text="$staySearch['active'] ? 'Spróbuj zmienić daty lub liczbę gości.' : null" />
                        @endforelse
                    </div>

                    @if ($rooms->hasPages())
                        <div class="room-pagination">
                            {{ $paginationView ? $rooms->links($paginationView) : $rooms->links() }}
                        </div>
                    @endif
                </section>

                @include('partials.hotel-reviews-public')

                <section class="detail-section contact-host">
                    <div>
                        <h3>Masz pytania do gospodarza?</h3>
                        <p>Napisz wiadomość – rozmowa trafi do Twojej skrzynki odbiorczej.</p>
                    </div>
                    <div class="contact-host-actions">
                        @auth
                            <x-ui.button variant="ghost" icon="chat" href="{{ route('manage.hotels.chat', $hotel) }}">
                                Napisz wiadomość
                            </x-ui.button>
                            <x-ui.button variant="text" size="small" icon="flag"
                                         href="{{ route('manage.reports.create', ['hotel' => $hotel->id, 'prefill' => 'Hotel: '.$hotel->name.' ('.$hotel->city.')']) }}">
                                Zgłoś problem z tym obiektem
                            </x-ui.button>
                        @else
                            <x-ui.button variant="ghost" icon="chat" href="{{ route('login') }}">
                                Zaloguj się, aby napisać
                            </x-ui.button>
                        @endauth
                    </div>
                </section>
            </div>

            @includeIf('hotels.partials.booking-panel', ['hotel' => $hotel])
        </div>
    </main>
@endsection

@if ($hotel->latitude && $hotel->longitude)
    @push('styles')
        @include('partials.leaflet-assets', ['includeJs' => false])
        <link rel="stylesheet" href="{{ asset('css/hotel-map.css') }}">
    @endpush

    @push('scripts')
        @include('partials.leaflet-assets', ['includeJs' => true])
        <script src="{{ asset('js/hotel-map-show.js') }}"></script>
    @endpush
@endif
