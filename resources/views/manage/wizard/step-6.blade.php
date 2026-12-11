@extends('manage.wizard._layout')

@section('step')
    @php
        $typeLabel = \App\Enums\PropertyType::tryFrom((string) ($wizard['property_type'] ?? ''))?->label()
            ?? ($wizard['property_type'] ?? '—');
        $policy = \App\Enums\CancellationPolicy::tryFrom((string) ($wizard['cancellation_policy'] ?? ''));
        $cover = $photos[0] ?? null;
        $isEdit = filled($wizard['hotel_id'] ?? null);
        $checks = [
            ['ok' => filled($wizard['property_type'] ?? null), 'label' => 'Typ obiektu', 'step' => 1],
            ['ok' => filled($wizard['name'] ?? null) && filled($wizard['city'] ?? null), 'label' => 'Lokalizacja i układ', 'step' => 2],
            ['ok' => array_key_exists('amenities', $wizard), 'label' => 'Udogodnienia', 'step' => 3],
            ['ok' => count($photos) > 0, 'label' => 'Zdjęcia', 'step' => 4],
            ['ok' => filled($wizard['description'] ?? null) && filled($wizard['price_per_night'] ?? null), 'label' => 'Opis i cena', 'step' => 5],
        ];
    @endphp

    <div class="summary-layout">
        <div class="summary-preview">
            <p class="muted small">Tak goście zobaczą Twoją ofertę</p>
            <article class="listing-card">
                @if ($cover)
                    <img src="{{ $photoUrls[$cover] }}" alt="" style="width:100%;height:180px;object-fit:cover;border-radius:16px">
                @endif
                <div style="padding:12px 4px">
                    <p class="listing-type">{{ $typeLabel }} · {{ $wizard['city'] ?? '' }}</p>
                    <h3>{{ $wizard['name'] ?? 'Bez nazwy' }}</h3>
                    <p class="muted">{{ \Illuminate\Support\Str::limit($wizard['description'] ?? '', 140) }}</p>
                    <strong>{{ number_format((float) ($wizard['price_per_night'] ?? 0), 0, ',', ' ') }} zł / noc</strong>
                </div>
            </article>

            <dl class="summary-meta" style="margin-top:16px;display:grid;gap:8px">
                <div><strong>Adres:</strong> {{ $wizard['address'] ?? '—' }}, {{ $wizard['city'] ?? '' }}</div>
                <div><strong>Pokój:</strong> {{ $wizard['room_name'] ?? '—' }} · {{ $wizard['quantity'] ?? 1 }} szt. · do {{ $wizard['capacity'] ?? '—' }} gości</div>
                <div><strong>Układ:</strong> {{ $wizard['bedrooms'] ?? 0 }} syp. · {{ $wizard['bathrooms'] ?? 0 }} łaz.</div>
                <div><strong>Anulowanie:</strong> {{ $policy?->label() ?? '—' }}</div>
                <div>
                    <strong>Udogodnienia:</strong>
                    @forelse ($amenities as $amenity)
                        {{ $amenity->name }}@if (! $loop->last), @endif
                    @empty
                        brak
                    @endforelse
                </div>
                <div><strong>Zdjęcia:</strong> {{ count($photos) }}</div>
            </dl>
        </div>

        <ul class="checklist">
            @foreach ($checks as $check)
                <li class="{{ $check['ok'] ? 'ok' : 'bad' }}">
                    <x-ui.icon :name="$check['ok'] ? 'check' : 'alert'" :size="15" />
                    <span>
                        <strong>{{ $check['label'] }}</strong>
                        <small>{{ $check['ok'] ? 'Gotowe' : 'Uzupełnij ten krok' }}</small>
                    </span>
                    @unless ($check['ok'])
                        @if ($check['step'] <= 3)
                            <a class="text-link" href="{{ route('manage.wizard.step', ['step' => $check['step']]) }}">Uzupełnij</a>
                        @else
                            <a class="text-link" href="{{ route('manage.wizard.finish.step', ['step' => $check['step']]) }}">Uzupełnij</a>
                        @endif
                    @endunless
                </li>
            @endforeach
            <li class="ok">
                <x-ui.icon name="shield" :size="15" />
                <span>
                    <strong>{{ $isEdit ? 'Zapis zmian' : 'Publikacja' }}</strong>
                    <small>{{ $isEdit ? 'Zmiany pojawią się w katalogu po zapisaniu.' : 'Oferta trafi do katalogu i panelu gospodarza.' }}</small>
                </span>
            </li>
        </ul>
    </div>
@endsection

@section('wizard-footer')
    <a href="{{ route('manage.hotels.index') }}" class="ghost-button">
        Zapisz i wyjdź
    </a>
    <div>
        <a href="{{ route('manage.wizard.finish.step', ['step' => 5]) }}" class="ghost-button">
            <x-ui.icon name="left" :size="16" />
            Wstecz
        </a>
        <button type="submit" class="primary-button">
            {{ filled($wizard['hotel_id'] ?? null) ? 'Zapisz zmiany' : 'Opublikuj' }}
            <x-ui.icon name="check" :size="16" />
        </button>
    </div>
@endsection
