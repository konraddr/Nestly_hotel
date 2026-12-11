@extends('manage.wizard._layout')

@section('step')
    @php
        $value = fn (string $field, $default = null) => old($field, $wizard[$field] ?? $default);
        $instantBooking = (bool) old('instant_booking', $wizard['instant_booking'] ?? true);
        $selfCheckIn = (bool) old('self_check_in', $wizard['self_check_in'] ?? false);
        $selectedPolicy = $value('cancellation_policy', \App\Enums\CancellationPolicy::Elastyczne->value);
        $counters = [
            ['name' => 'max_guests', 'label' => 'Maksymalna liczba gości', 'min' => 1, 'max' => 50, 'default' => 2],
            ['name' => 'bedrooms', 'label' => 'Sypialnie', 'min' => 0, 'max' => 50, 'default' => 1],
            ['name' => 'bathrooms', 'label' => 'Łazienki', 'min' => 0, 'max' => 50, 'default' => 1],
        ];
    @endphp

    <div class="form-grid">
        <label class="field span-2">
            <span>Nazwa obiektu *</span>
            <input type="text" id="name" name="name" value="{{ $value('name') }}" maxlength="255"
                   placeholder="np. Słoneczny apartament przy parku" required>
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <label class="field">
            <span>Miasto *</span>
            <input type="text" id="city" name="city" value="{{ $value('city') }}" maxlength="255" required>
            @error('city')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <label class="field">
            <span>Adres *</span>
            <input type="text" id="address" name="address" value="{{ $value('address') }}" maxlength="255"
                   placeholder="np. ul. Słoneczna 5" required>
            @error('address')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <div class="span-2 wizard-map">
            @include('partials.hotel-map-form', [
                'latitude' => $wizard['latitude'] ?? null,
                'longitude' => $wizard['longitude'] ?? null,
            ])
            @error('latitude')<small class="field-error">{{ $message }}</small>@enderror
        </div>

        <div class="span-2 counters">
            @foreach ($counters as $counter)
                <div class="counter-row" data-counter>
                    <label for="{{ $counter['name'] }}">{{ $counter['label'] }}</label>
                    <div>
                        <button type="button" data-counter-step="-1" aria-label="Mniej: {{ $counter['label'] }}">
                            <x-ui.icon name="minus" :size="14" />
                        </button>
                        <input type="number" class="counter-input" id="{{ $counter['name'] }}" name="{{ $counter['name'] }}"
                               value="{{ $value($counter['name'], $counter['default']) }}"
                               min="{{ $counter['min'] }}" max="{{ $counter['max'] }}" required>
                        <button type="button" data-counter-step="1" aria-label="Więcej: {{ $counter['label'] }}">
                            <x-ui.icon name="plus" :size="14" />
                        </button>
                    </div>
                </div>
                @error($counter['name'])<small class="field-error">{{ $message }}</small>@enderror
            @endforeach
        </div>

        <div class="setting-row span-2">
            <div>
                <strong>Natychmiastowa rezerwacja</strong>
                <small>Goście rezerwują bez czekania na Twoją akceptację.</small>
            </div>
            <label class="wizard-switch">
                <input type="hidden" name="instant_booking" value="0">
                <input type="checkbox" name="instant_booking" value="1" @checked($instantBooking)>
                <span class="switch" aria-hidden="true"><span></span></span>
                <span class="sr-only">Natychmiastowa rezerwacja</span>
            </label>
        </div>

        <fieldset class="choice-group span-2">
            <legend>Zasady anulowania</legend>
            @foreach ($cancellationPolicies as $policy)
                <label @class(['checked' => $selectedPolicy === $policy->value])>
                    <input type="radio" name="cancellation_policy" value="{{ $policy->value }}"
                           @checked($selectedPolicy === $policy->value)>
                    <span>
                        <strong>{{ $policy->label() }}</strong>
                        <small>{{ $policy->description() }}</small>
                    </span>
                </label>
            @endforeach
            @error('cancellation_policy')<small class="field-error">{{ $message }}</small>@enderror
        </fieldset>

        <div class="setting-row span-2">
            <div>
                <strong>Samodzielne zameldowanie</strong>
                <small>Skrytka na klucze, zamek z kodem lub recepcja 24/7.</small>
            </div>
            <label class="wizard-switch">
                <input type="hidden" name="self_check_in" value="0">
                <input type="checkbox" name="self_check_in" value="1" @checked($selfCheckIn)>
                <span class="switch" aria-hidden="true"><span></span></span>
                <span class="sr-only">Samodzielne zameldowanie</span>
            </label>
        </div>

        <p class="hint span-2">
            <x-ui.icon name="lock" :size="14" />
            Dokładny adres udostępnimy gościom dopiero po potwierdzeniu rezerwacji.
        </p>
    </div>
@endsection

@push('styles')
    @include('partials.leaflet-assets', ['includeJs' => false])
    <link rel="stylesheet" href="{{ asset('css/hotel-map.css') }}">
@endpush

@push('scripts')
    @include('partials.leaflet-assets', ['includeJs' => true])
    <script src="{{ asset('js/hotel-map-form.js') }}"></script>
@endpush
