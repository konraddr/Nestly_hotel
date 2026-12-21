@extends('manage.wizard._layout')

@section('step')
    @php
        $oldSelection = old('amenities');
        $checkedIds = collect($oldSelection ?? array_keys($selectedAmenities))
            ->map(fn ($id) => (int) $id)
            ->all();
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
                        <x-ui.icon :name="$amenity->iconName()" :size="20" />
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
