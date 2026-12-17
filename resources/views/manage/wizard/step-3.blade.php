@extends('manage.wizard._layout')

@section('step')
    @php
        $oldSelection = old('amenities');
        $checkedIds = collect($oldSelection ?? array_keys($selectedAmenities))
            ->map(fn ($id) => (int) $id)
            ->all();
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
    @endphp

    <p class="muted wizard-lead">
        Zaznacz udogodnienia dostępne w obiekcie. Cena 0 zł oznacza, że udogodnienie jest w cenie pobytu.
    </p>

    @if ($amenities->isEmpty())
        <x-ui.empty icon="sparkles" title="Brak udogodnień"
                    text="Administrator nie dodał jeszcze żadnych udogodnień. Możesz przejść dalej." />
    @else
        <div class="wizard-amenities">
            @foreach ($amenities as $amenity)
                @php
                    $isChecked = in_array($amenity->id, $checkedIds, true);
                    $price = old('amenity_prices.'.$amenity->id, $selectedAmenities[$amenity->id] ?? 0);
                @endphp
                <div @class(['amenity-option', 'selected' => $isChecked]) data-amenity-option>
                    <label class="amenity-option-check">
                        <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked($isChecked)>
                        <x-ui.icon :name="$amenityIcon($amenity->name)" :size="20" />
                        <strong>{{ $amenity->name }}</strong>
                    </label>
                    <label class="amenity-option-price">
                        <span class="sr-only">Cena dodatku: {{ $amenity->name }}</span>
                        <input type="number" name="amenity_prices[{{ $amenity->id }}]" value="{{ $price }}"
                               min="0" step="0.01" inputmode="decimal" placeholder="0">
                        <span>zł</span>
                    </label>
                    @error('amenity_prices.'.$amenity->id)<small class="field-error">{{ $message }}</small>@enderror
                </div>
            @endforeach
        </div>
    @endif
@endsection
