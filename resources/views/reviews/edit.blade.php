@extends('layouts.account')

@section('title', 'Edytuj opinię — '.$hotel->name)
@section('route', 'trips')

@section('panel')
<x-ui.page-title
    eyebrow="Opinie"
    title="Edytuj opinię"
    text="Zaktualizuj ocenę pobytu w {{ $hotel->name }}."
>
    <x-slot:actions>
        <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Wróć do oferty</x-ui.button>
    </x-slot:actions>
</x-ui.page-title>

<x-ui.panel title="Twoja opinia" text="Zmiany będą widoczne na stronie obiektu.">
    <form action="{{ route('manage.hotels.reviews.update', [$hotel, $review]) }}" method="POST" class="form-grid">
        @csrf
        @method('PUT')

        @include('reviews.partials.stars', ['rating' => $review->rating])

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
            >{{ old('comment', $review->comment) }}</textarea>
            <small>Od 10 do 2000 znaków · opinia będzie oznaczona jako zweryfikowana</small>
                <small class="field-counter" data-char-counter>{{ mb_strlen((string) old('comment', $review->comment)) }} / 2000</small>
            @error('comment')
                <small style="color:#b91c1c;align-self:flex-start">{{ $message }}</small>
            @enderror
        </label>

        <div class="span-2 panel-foot" style="padding-top:8px;margin-top:4px;border-top:0;justify-content:flex-end;display:flex;gap:10px">
            <x-ui.button variant="ghost" href="{{ route('hotels.show', $hotel) }}">Anuluj</x-ui.button>
            <x-ui.button type="submit">Zapisz zmiany</x-ui.button>
        </div>
    </form>

    <form
        action="{{ route('manage.hotels.reviews.destroy', [$hotel, $review]) }}"
        method="POST"
        class="panel-foot"
        style="justify-content:flex-start;margin-top:16px"
        onsubmit="return confirm('Czy na pewno usunąć opinię?');"
    >
        @csrf
        @method('DELETE')
        <x-ui.button type="submit" variant="danger" size="small">Usuń opinię</x-ui.button>
    </form>
</x-ui.panel>
@endsection
