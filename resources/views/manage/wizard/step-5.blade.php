@extends('manage.wizard._layout')

@section('step')
    @php
        $value = fn (string $field, $default = null) => old($field, $wizard[$field] ?? $default);
        $suggested = $suggestedPrice ?? 300;
        $currentPrice = $value('price_per_night', $suggested);
    @endphp

    <div class="form-grid">
        <label class="field span-2">
            <span>Opis *</span>
            <textarea id="description" name="description" rows="5" required minlength="40" maxlength="5000" data-char-limit
                      placeholder="Opisz, co wyróżnia Twój obiekt, okolicę i to, co goście pokochają.">{{ $value('description') }}</textarea>
            <small class="field-counter" data-char-counter>{{ mb_strlen((string) $value('description')) }} / 5000</small>
            @error('description')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <label class="field">
            <span>Nazwa pokoju *</span>
            <input type="text" id="room_name" name="room_name" value="{{ $value('room_name', $wizard['name'] ?? '') }}"
                   maxlength="255" required placeholder="np. Pokój dwuosobowy">
            @error('room_name')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <label class="field">
            <span>Cena za noc *</span>
            <div class="input-affix">
                <input type="number" id="price_per_night" name="price_per_night" min="{{ (int) \App\Models\Setting::get('min_price', 50) }}" max="100000" step="0.01"
                       value="{{ $currentPrice }}" required>
                <span>zł</span>
            </div>
            @error('price_per_night')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <div class="ai-price span-2">
            <x-ui.icon name="sparkles" :size="18" />
            <div>
                <strong>Sugerowana cena: {{ $suggested }} zł</strong>
                <small>Na podstawie typu obiektu, liczby sypialni i miasta.</small>
            </div>
            <button type="button" class="ghost-button small" data-apply-price="{{ $suggested }}">Zastosuj</button>
        </div>

        <label class="field">
            <span>Liczba pokoi *</span>
            <input type="number" id="quantity" name="quantity" min="1" value="{{ $value('quantity', 1) }}" required>
            @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
        </label>

        <label class="field">
            <span>Pojemność (goście) *</span>
            <input type="number" id="capacity" name="capacity" min="1"
                   value="{{ $value('capacity', $wizard['max_guests'] ?? 2) }}" required>
            @error('capacity')<small class="field-error">{{ $message }}</small>@enderror
        </label>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-apply-price]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const input = document.getElementById('price_per_night');
                    if (input) input.value = button.dataset.applyPrice;
                });
            });
        });
    </script>
@endpush
