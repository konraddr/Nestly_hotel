@php
    $standardAmenities = $room->standardAmenities();
    $paidRoomAmenities = $room->optionalPaidAmenities();
@endphp

@if ($standardAmenities->isNotEmpty())
    <section class="trip-show-amenities">
        <h4>Udogodnienia w cenie</h4>
        <ul class="amenity-list">
            @foreach ($standardAmenities as $roomAmenity)
                <li>
                    {{ $roomAmenity->hotelAmenity->amenity->name }}
                    <span>W cenie</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($paidRoomAmenities->isNotEmpty())
    <section class="trip-show-amenities">
        <h4>Opcjonalne udogodnienia</h4>
        <ul class="amenity-list">
            @foreach ($paidRoomAmenities as $roomAmenity)
                @php
                    $selectedExtra = $booking?->extraAmenities?->first(
                        fn ($extra) => $extra->hotel_amenity_id === $roomAmenity->hotel_amenity_id
                    );
                @endphp
                <li>
                    {{ $roomAmenity->hotelAmenity->amenity->name }}
                    <span>
                        {{ number_format((float) ($selectedExtra?->price ?? $roomAmenity->price), 0, ',', ' ') }} zł
                        @if ($selectedExtra) · wybrane @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
