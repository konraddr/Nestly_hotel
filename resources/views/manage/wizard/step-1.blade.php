@extends('manage.wizard._layout')

@section('step')
    <fieldset class="wizard-fieldset">
        <legend class="sr-only">Typ obiektu</legend>
        <div class="kind-grid">
            @foreach ($types as $value => $label)
                <label @class(['selected' => $selectedType === $value])>
                    <input type="radio" class="wizard-radio" name="property_type" value="{{ $value }}"
                           @checked($selectedType === $value) required>
                    <x-ui.icon :name="$typeTiles[$value]['icon'] ?? 'home'" :size="26" />
                    <strong>{{ $label }}</strong>
                    <small>{{ $typeTiles[$value]['text'] ?? '' }}</small>
                </label>
            @endforeach
        </div>
    </fieldset>

    <p class="hint wizard-hint">
        <x-ui.icon name="info" :size="14" />
        Typ obiektu możesz później zmienić – wróć do tego kroku przyciskiem „Wstecz”.
    </p>
@endsection
