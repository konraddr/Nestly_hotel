{{-- T87 – formularz udogodnienia (nazwa + ikona), wspólny dla dodawania i edycji --}}
@php
    use App\Models\Amenity;

    $selectedIcon = old('icon', $amenity?->icon ?? ($amenity ? Amenity::guessIcon($amenity->name) : null));
@endphp

<form action="{{ $action }}" method="POST" class="amenity-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-ui.field label="Nazwa" name="name" :value="$amenity?->name" placeholder="np. Basen, Wi-Fi, Parking" required />

    <fieldset class="icon-picker">
        <legend>Ikona *</legend>
        <p class="muted small">Ikona pokazuje się gościom na stronie obiektu i w kreatorze oferty.</p>
        <div class="icon-grid" role="radiogroup" aria-label="Ikona udogodnienia">
            @foreach (Amenity::ICONS as $icon => $label)
                <label @class(['icon-option', 'selected' => $selectedIcon === $icon]) title="{{ $label }}">
                    <input type="radio" name="icon" value="{{ $icon }}" @checked($selectedIcon === $icon) required>
                    <x-ui.icon :name="$icon" :size="22" />
                    <small>{{ $label }}</small>
                </label>
            @endforeach
        </div>
        @error('icon') <small class="verify-error">{{ $message }}</small> @enderror
    </fieldset>

    <div class="amenity-preview" data-amenity-preview>
        <span class="muted small">Podgląd:</span>
        <span class="amenity-chip">
            <x-ui.icon :name="$selectedIcon ?: 'check'" :size="18" />
            <span data-preview-name>{{ old('name', $amenity?->name) ?: 'Nazwa udogodnienia' }}</span>
        </span>
    </div>

    <div class="amenity-form-actions">
        <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
        <x-ui.button variant="ghost" :href="route('manage.amenities.index')">Anuluj</x-ui.button>
    </div>
</form>

@push('scripts')
    <script>
        document.querySelectorAll('.amenity-form').forEach(form => {
            const nameInput = form.querySelector('input[name="name"]');
            const previewName = form.querySelector('[data-preview-name]');
            const previewIcon = form.querySelector('[data-amenity-preview] svg');
            form.addEventListener('change', event => {
                if (event.target.name !== 'icon') return;
                form.querySelectorAll('.icon-option').forEach(option => {
                    option.classList.toggle('selected', option.querySelector('input').checked);
                });
                const picked = event.target.closest('.icon-option').querySelector('svg');
                if (picked && previewIcon) previewIcon.replaceWith(picked.cloneNode(true));
            });
            nameInput?.addEventListener('input', () => {
                previewName.textContent = nameInput.value.trim() || 'Nazwa udogodnienia';
            });
        });
    </script>
@endpush
