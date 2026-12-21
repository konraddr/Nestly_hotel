@extends('layouts.nestly')

@section('title', 'Rezerwacja — '.$room->name)
@section('route', 'listing')

{{-- T89: ekran rezerwacji w układzie „formularz + podsumowanie” (wcześniej jedna kolumna bez marginesów) --}}
@section('content')
    @php
        $checkIn = old('check_in', request('check_in', now()->toDateString()));
        $checkOut = old('check_out', request('check_out', now()->addDay()->toDateString()));
        try {
            $nights = max(1, (int) \Illuminate\Support\Carbon::parse($checkIn)->diffInDays(\Illuminate\Support\Carbon::parse($checkOut)));
        } catch (\Throwable) {
            $nights = 1;
        }
        $guests = max(1, min((int) request('guests', 1), (int) $room->capacity));
        $selectedExtras = array_map('intval', old('extra_amenities', []));
        $extrasTotal = $paidAmenities
            ->whereIn('id', $selectedExtras)
            ->sum(fn ($amenity) => (float) $amenity->price);
        $roomTotal = (float) $room->price_per_night * $nights;
        $bookingTotal = $roomTotal + $extrasTotal;
        $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' zł';
        $nightsLabel = fn (int $n) => $n.' '.($n === 1 ? 'noc' : ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20) ? 'noce' : 'nocy'));
        $standardAmenities = $room->standardAmenities();
        $photo = $hotel->photos->first();
        $policy = $hotel->cancellation_policy;
        $graceHours = (int) config('bookings.unpaid_grace_hours', 48);
        $user = auth()->user();
    @endphp

    <main class="page checkout-page">
        <a href="{{ route('hotels.show', $hotel) }}?{{ http_build_query(array_filter(['check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => $guests])) }}"
           class="back-link text-link">
            <x-ui.icon name="left" :size="16" />
            Wróć do oferty
        </a>

        <h1 class="checkout-title">Potwierdź i zarezerwuj</h1>

        <form action="{{ route('bookings.store', [$hotel, $room]) }}" method="POST"
              class="detail-layout checkout-layout"
              data-booking-form
              data-room-rate="{{ $room->price_per_night }}"
              data-booked='@json($bookedNights ?? [])'>
            @csrf

            <div class="detail-main">
                {{-- 1. termin --}}
                <section class="checkout-section">
                    <h2><span class="step-no">1</span> Twój pobyt</h2>

                    <div class="form-grid checkout-dates">
                        <x-ui.field label="Zameldowanie" name="check_in" type="date" :value="$checkIn" required />
                        <x-ui.field label="Wymeldowanie" name="check_out" type="date" :value="$checkOut" required />
                    </div>

                    <p class="checkout-conflict" data-booking-conflict hidden>
                        <x-ui.icon name="alert" :size="16" />
                        W wybranym terminie ten pokój jest już zajęty. Zmień daty albo wróć do oferty i wybierz inny pokój.
                    </p>

                    <div class="checkout-meta">
                        <span><x-ui.icon name="users" :size="16" /> {{ $guests }} {{ $guests === 1 ? 'gość' : 'gości' }} (maks. {{ $room->capacity }})</span>
                        <span><x-ui.icon name="bed" :size="16" /> {{ $room->name }}</span>
                        @if ($hotel->instant_booking)
                            <span><x-ui.icon name="zap" :size="16" /> Rezerwacja natychmiastowa</span>
                        @else
                            <span><x-ui.icon name="clock" :size="16" /> Gospodarz potwierdzi rezerwację</span>
                        @endif
                    </div>
                </section>

                {{-- 2. dodatki --}}
                @if ($paidAmenities->isNotEmpty())
                    <section class="checkout-section">
                        <h2><span class="step-no">2</span> Dodatki do pobytu</h2>
                        <p class="muted">Zaznacz, co chcesz dokupić. Cena dotyczy całego pobytu.</p>

                        <div class="extra-grid">
                            @foreach ($paidAmenities as $roomAmenity)
                                @php $amenity = $roomAmenity->hotelAmenity->amenity; @endphp
                                <label class="extra-option">
                                    <input type="checkbox"
                                           name="extra_amenities[]"
                                           value="{{ $roomAmenity->id }}"
                                           data-extra-price="{{ $roomAmenity->price }}"
                                           @checked(in_array($roomAmenity->id, $selectedExtras, true))>
                                    <span class="extra-icon"><x-ui.icon :name="$amenity->iconName()" :size="20" /></span>
                                    <span class="extra-body">
                                        <strong>{{ $amenity->name }}</strong>
                                        <small>+ {{ $money($roomAmenity->price) }}</small>
                                    </span>
                                    <span class="extra-check"><x-ui.icon name="check" :size="14" /></span>
                                </label>
                            @endforeach
                        </div>
                        @error('extra_amenities')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </section>
                @endif

                {{-- w cenie --}}
                @if ($standardAmenities->isNotEmpty())
                    <section class="checkout-section">
                        <h2><span class="step-no">{{ $paidAmenities->isNotEmpty() ? 3 : 2 }}</span> W cenie pobytu</h2>
                        <ul class="included-list">
                            @foreach ($standardAmenities as $roomAmenity)
                                <li>
                                    <x-ui.icon :name="$roomAmenity->hotelAmenity->amenity->iconName()" :size="18" />
                                    {{ $roomAmenity->hotelAmenity->amenity->name }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- zasady --}}
                <section class="checkout-section">
                    <h2><x-ui.icon name="shield" :size="18" /> Zasady rezerwacji</h2>
                    <ul class="rules-list">
                        @if ($policy)
                            <li>
                                <strong>Anulowanie: {{ $policy->label() }}</strong>
                                <span>{{ $policy->description() }}</span>
                            </li>
                        @endif
                        <li>
                            <strong>Płatność</strong>
                            <span>Opłać rezerwację w ciągu {{ $graceHours }} h od jej złożenia. Nieopłacona rezerwacja jest automatycznie anulowana.</span>
                        </li>
                        @if ($hotel->self_check_in)
                            <li>
                                <strong>Samodzielne zameldowanie</strong>
                                <span>Instrukcję dostaniesz w wiadomości przed przyjazdem.</span>
                            </li>
                        @endif
                    </ul>
                </section>

                {{-- dane --}}
                @if ($user)
                    <section class="checkout-section">
                        <h2><x-ui.icon name="user" :size="18" /> Rezerwujesz jako</h2>
                        <p class="checkout-user">
                            <strong>{{ trim($user->name.' '.($user->last_name ?? '')) }}</strong>
                            <span class="muted">{{ $user->email }}</span>
                        </p>
                    </section>
                @endif
            </div>

            {{-- podsumowanie --}}
            <aside class="booking-card checkout-summary">
                <div class="summary-hotel">
                    @if ($photo)
                        <img src="{{ $photo->url() }}" alt="{{ $hotel->name }}">
                    @endif
                    <div>
                        @if ($hotel->property_type)
                            <small class="summary-type">{{ $hotel->property_type->label() }}</small>
                        @endif
                        <strong>{{ $hotel->name }}</strong>
                        <small class="muted">{{ $hotel->city }}</small>
                        <small class="summary-rating">
                            ★ {{ $rating ? number_format((float) $rating, 2, ',', ' ') : 'Nowość' }}
                            @if ($reviewCount) <span class="muted">({{ $reviewCount }} opinii)</span> @endif
                        </small>
                    </div>
                </div>

                <dl class="summary-stay">
                    <div>
                        <dt>Termin</dt>
                        <dd data-summary-dates>
                            {{ \Illuminate\Support\Carbon::parse($checkIn)->format('d.m') }} – {{ \Illuminate\Support\Carbon::parse($checkOut)->format('d.m.Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt>Pokój</dt>
                        <dd>{{ $room->name }}</dd>
                    </div>
                </dl>

                <dl class="price-breakdown">
                    <div>
                        <dt>{{ $money($room->price_per_night) }} × <span data-nights>{{ $nightsLabel($nights) }}</span></dt>
                        <dd data-room-total>{{ $money($roomTotal) }}</dd>
                    </div>
                    <div>
                        <dt>Dodatki</dt>
                        <dd data-extra-total>{{ $money($extrasTotal) }}</dd>
                    </div>
                    <div class="total">
                        <dt>Razem</dt>
                        <dd data-booking-total>{{ $money($bookingTotal) }}</dd>
                    </div>
                </dl>

                <x-ui.button type="submit" class="wide" icon="calendar" data-checkout-submit>Potwierdź rezerwację</x-ui.button>
                <p class="muted-center">Płatność wykonasz w następnym kroku (symulacja).</p>
            </aside>
        </form>
    </main>

    @push('scripts')
        <script src="{{ asset('js/booking-panel.js') }}" defer></script>
        <script>
            // T89: termin w podsumowaniu + ostrzeżenie o zajętych dniach
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.querySelector('[data-booking-form][data-booked]');
                if (!form) return;
                const checkIn = form.querySelector('[name="check_in"]');
                const checkOut = form.querySelector('[name="check_out"]');
                const dates = form.querySelector('[data-summary-dates]');
                const conflict = form.querySelector('[data-booking-conflict]');
                const submit = form.querySelector('[data-checkout-submit]');
                let booked = new Set();
                try { booked = new Set(JSON.parse(form.dataset.booked || '[]')); } catch (e) { /* brak danych */ }

                const addDay = (value) => new Date(Date.parse(value + 'T00:00:00Z') + 86400000).toISOString().slice(0, 10);
                const fmt = (value, withYear) => {
                    const [y, m, d] = value.split('-');
                    return withYear ? `${d}.${m}.${y}` : `${d}.${m}`;
                };

                const update = () => {
                    if (checkIn.value) checkOut.min = addDay(checkIn.value);
                    if (checkIn.value && checkOut.value && dates) {
                        dates.textContent = `${fmt(checkIn.value)} – ${fmt(checkOut.value, true)}`;
                    }
                    let busy = false;
                    for (let day = checkIn.value; day && checkOut.value && day < checkOut.value; day = addDay(day)) {
                        if (booked.has(day)) { busy = true; break; }
                    }
                    conflict.hidden = !busy;
                    submit.disabled = busy;
                };

                checkIn.addEventListener('change', update);
                checkOut.addEventListener('change', update);
                update();
            });
        </script>
    @endpush
@endsection
