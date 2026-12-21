@extends('layouts.account')

@section('title', 'Dodaj opinię — '.$hotel->name)
@section('route', 'trips')

@section('panel')
<x-ui.page-title
    eyebrow="Opinie"
    title="Jak minął pobyt?"
    text="Oceń {{ $hotel->name }} po zakończonej rezerwacji."
>
    <x-slot:actions>
        <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Wróć do oferty</x-ui.button>
    </x-slot:actions>
</x-ui.page-title>

@if ($existingReview)
    <x-ui.panel title="Masz już opinię" text="Możesz ją edytować albo wrócić do obiektu.">
        <div class="panel-foot" style="padding-top:8px;margin-top:4px;border-top:0;justify-content:flex-end;display:flex;gap:10px">
            <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Anuluj</x-ui.button>
            <x-ui.button href="{{ route('manage.hotels.reviews.edit', [$hotel, $existingReview]) }}" icon="edit">
                Edytuj opinię
            </x-ui.button>
        </div>
    </x-ui.panel>
@else
    @php
        $bookingOptions = $eligibleBookings->mapWithKeys(fn ($booking) => [
            $booking->id => '#'.$booking->id.' — '.$booking->room->name
                .' ('.$booking->check_in->format('d.m.Y').'–'.$booking->check_out->format('d.m.Y').')',
        ]);
    @endphp

    <x-ui.panel title="Twoja opinia" text="Opinię można dodać tylko po opłaconym i zakończonym pobycie.">
        <form action="{{ route('manage.hotels.reviews.store', $hotel) }}" method="POST" class="form-grid">
            @csrf

            <x-ui.field
                label="Rezerwacja"
                name="booking_id"
                type="select"
                :options="$bookingOptions"
                placeholder="Wybierz…"
                hint="Wybierz pobyt, którego dotyczy opinia."
                required
                span2
            />

            @include('reviews.partials.stars', ['rating' => 5])

            <label class="field span-2">
                <span>Komentarz *</span>
                <textarea
                    name="comment"
                    id="comment"
                    rows="4"
                    required
                    minlength="10"
                    maxlength="2000"
                    data-char-limit
                    placeholder="Co szczególnie Ci się podobało?"
                >{{ old('comment') }}</textarea>
                <small>Od 10 do 2000 znaków · opinia będzie oznaczona jako zweryfikowana</small>
                <small class="field-counter" data-char-counter>{{ mb_strlen((string) old('comment')) }} / 2000</small>
                @error('comment')
                    <small style="color:#b91c1c;align-self:flex-start">{{ $message }}</small>
                @enderror
            </label>

            <div class="span-2 panel-foot" style="padding-top:8px;margin-top:4px;border-top:0;justify-content:flex-end;display:flex;gap:10px">
                <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Anuluj</x-ui.button>
                <x-ui.button type="submit" icon="star">Opublikuj opinię</x-ui.button>
            </div>
        </form>
    </x-ui.panel>
@endif
@endsection
