{{-- Pasek wyszukiwania Nestly – wzór Explore.tsx search-zone / search-pill (T46) --}}
<section class="search-zone">
    <form method="GET" action="{{ route('hotels.index') }}" class="search-pill">
        @foreach (['city', 'sort', 'type'] as $keep)
            @if (filled(request($keep)))
                <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
            @endif
        @endforeach

        <label class="search-segment">
            <span>Gdzie jedziesz?</span>
            <input type="search"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Szukaj miejsc"
                   aria-label="Gdzie jedziesz?">
        </label>

        <div class="search-segment">
            <span>Zameldowanie - Wymeldowanie</span>
            <div class="date-pair">
                <input type="date"
                       name="check_in"
                       value="{{ request('check_in') }}"
                       aria-label="Zameldowanie">
                <span>–</span>
                <input type="date"
                       name="check_out"
                       value="{{ request('check_out') }}"
                       min="{{ request('check_in') }}"
                       aria-label="Wymeldowanie">
            </div>
        </div>

        <label class="search-segment guests">
            <span>Liczba gości</span>
            <input type="number"
                   name="guests"
                   min="1"
                   max="12"
                   value="{{ request('guests') }}"
                   placeholder="Dodaj gości"
                   aria-label="Liczba gości">
        </label>

        <button type="submit" class="search-submit" aria-label="Szukaj">
            <x-ui.icon name="search" :size="19" />
            <span>Szukaj</span>
        </button>
    </form>
</section>
