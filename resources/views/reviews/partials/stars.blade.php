@php
    $selectedRating = (int) old('rating', $rating ?? 5);
@endphp

<div class="span-2">
    <label class="field">
        <span>Ocena *</span>
        <input type="hidden" name="rating" id="rating" value="{{ $selectedRating }}" required>
        <div class="star-input" data-star-input>
            @for ($i = 1; $i <= 5; $i++)
                <button
                    type="button"
                    data-star="{{ $i }}"
                    class="{{ $i <= $selectedRating ? 'on' : '' }}"
                    aria-label="{{ $i }} {{ $i === 1 ? 'gwiazdka' : 'gwiazdki' }}"
                >
                    <x-ui.icon name="star" :size="30" />
                </button>
            @endfor
        </div>
        @error('rating')
            <small style="color:#b91c1c;align-self:flex-start">{{ $message }}</small>
        @enderror
    </label>
</div>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-star-input]').forEach((group) => {
                const input = document.getElementById('rating');
                const buttons = Array.from(group.querySelectorAll('[data-star]'));

                const paint = (value) => {
                    buttons.forEach((button) => {
                        button.classList.toggle('on', Number(button.dataset.star) <= value);
                    });
                };

                buttons.forEach((button) => {
                    button.addEventListener('click', () => {
                        const value = Number(button.dataset.star);
                        if (input) {
                            input.value = String(value);
                        }
                        paint(value);
                    });
                });
            });
        </script>
    @endpush
@endonce
