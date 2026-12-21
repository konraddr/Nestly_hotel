@php
    $photo = $hotel->photos->first();
    $minPrice = $hotel->rooms->min('price_per_night');
    $query = array_filter([
        'check_in' => $staySearch['check_in'] ?? null,
        'check_out' => $staySearch['check_out'] ?? null,
        'guests' => $staySearch['guests'] ?? null,
    ], fn ($value) => filled($value));
    $showUrl = route('hotels.show', $hotel).($query !== [] ? '?'.http_build_query($query) : '');
@endphp

<article class="listing-card">
    <a href="{{ $showUrl }}" class="listing-card-link">
        <div class="carousel">
            @if ($photo)
                <div class="carousel-track">
                    <img src="{{ route('photos.show', $photo) }}"
                         alt="{{ $hotel->name }}"
                         loading="lazy">
                </div>
            @endif

            @if ($hotel->property_type)
                <span class="badge">{{ $hotel->property_type->label() }}</span>
            @endif
        </div>

        <div class="listing-body">
            <div class="listing-title-row">
                <h3>{{ $hotel->name }}</h3>
            </div>

            <p class="location">
                <x-ui.icon name="pin" :size="14" />
                {{ $hotel->address }}@if ($hotel->city), {{ $hotel->city }}@endif
            </p>

            @if ($hotel->amenities->isNotEmpty())
                <ul class="amenities">
                    @foreach ($hotel->amenities->take(3) as $amenity)
                        <li title="{{ $amenity->name }}"><x-ui.icon :name="$amenity->iconName()" :size="13" /> {{ $amenity->name }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="listing-footer">
                <p class="price">
                    @if ($minPrice !== null)
                        <span>od</span>
                        <strong>{{ number_format((float) $minPrice, 0, ',', ' ') }} zł</strong>
                        <span>/ noc</span>
                    @else
                        <span>Cena niedostępna</span>
                    @endif
                </p>
            </div>
        </div>
    </a>
</article>
