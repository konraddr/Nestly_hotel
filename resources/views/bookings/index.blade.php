@extends('layouts.account')

@section('title', 'Moje rezerwacje')
@section('route', 'trips')

@section('panel')
@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;
    use App\Models\Booking;
    use Illuminate\Support\Carbon;

    $today = Carbon::today();
    $tab = request('tab', 'upcoming');
    if (! in_array($tab, ['upcoming', 'past', 'cancelled'], true)) {
        $tab = 'upcoming';
    }

    $nightsLabel = function (int $nights): string {
        if ($nights === 1) {
            return '1 noc';
        }
        if ($nights >= 2 && $nights <= 4) {
            return $nights.' noce';
        }

        return $nights.' nocy';
    };

    $guestsLabel = function (int $guests): string {
        return $guests === 1 ? '1 gość' : $guests.' gości';
    };

    $formatRange = function (Booking $booking): string {
        return $booking->check_in->locale('pl')->isoFormat('D MMM')
            .' – '
            .$booking->check_out->locale('pl')->isoFormat('D MMM YYYY');
    };

    $money = function ($amount): string {
        return number_format((float) $amount, 0, ',', ' ').' zł';
    };

    $photoUrl = function (Booking $booking): ?string {
        $hotel = $booking->room->hotel;
        $photo = $hotel->photos->first() ?? $booking->room->photos->first();

        return $photo?->url();
    };

    $statusPill = function (Booking $booking): array {
        return match ($booking->status) {
            BookingStatus::Pending => ['color' => 'amber', 'label' => $booking->status->label()],
            BookingStatus::Active => [
                'color' => $booking->payment_status === PaymentStatus::Paid ? 'green' : 'amber',
                'label' => $booking->status->label(),
            ],
            BookingStatus::Completed => ['color' => 'gray', 'label' => $booking->status->label()],
            BookingStatus::Cancelled => ['color' => 'red', 'label' => $booking->status->label()],
        };
    };

    $paymentPill = function (Booking $booking): array {
        if ($booking->status === BookingStatus::Pending) {
            return ['color' => 'amber', 'label' => 'Po akceptacji', 'icon' => 'clock'];
        }

        if ($booking->status === BookingStatus::Cancelled) {
            return ['color' => 'gray', 'label' => 'Anulowana', 'icon' => null];
        }

        return match ($booking->payment_status) {
            PaymentStatus::Paid => ['color' => 'green', 'label' => 'Opłacona', 'icon' => 'check'],
            PaymentStatus::Failed => ['color' => 'red', 'label' => 'Nieudana', 'icon' => 'alert'],
            PaymentStatus::Pending => ['color' => 'amber', 'label' => 'Nieopłacona', 'icon' => 'clock'],
        };
    };

    $upcoming = $bookings
        ->filter(fn (Booking $b) => in_array($b->status, [BookingStatus::Pending, BookingStatus::Active], true) && $b->check_out->gte($today))
        ->sortBy('check_in')
        ->values();

    $past = $bookings
        ->filter(fn (Booking $b) => $b->status === BookingStatus::Completed
            || ($b->status !== BookingStatus::Cancelled && $b->check_out->lt($today)))
        ->sortByDesc('check_out')
        ->values();

    $cancelled = $bookings
        ->filter(fn (Booking $b) => $b->status === BookingStatus::Cancelled)
        ->sortByDesc('check_in')
        ->values();

    $groups = [
        'upcoming' => $upcoming,
        'past' => $past,
        'cancelled' => $cancelled,
    ];

    $list = $groups[$tab];
    $next = $upcoming->first(fn (Booking $booking) => $booking->status === BookingStatus::Active);
    $unpaid = $upcoming->filter(fn (Booking $b) => $b->canPay())->values();
@endphp

<x-ui.page-title
    eyebrow="Podróże"
    title="Moje rezerwacje"
    text="Wszystkie Twoje pobyty, płatności i kontakt z gospodarzami w jednym miejscu."
>
    <x-slot:actions>
        <x-ui.button href="{{ route('hotels.index') }}" icon="search">Znajdź nocleg</x-ui.button>
    </x-slot:actions>
</x-ui.page-title>

@if ($next)
    @php
        $nextHotel = $next->room->hotel;
        $nextPhoto = $photoUrl($next);
        $daysUntil = max(0, (int) $today->diffInDays($next->check_in, false));
        $daysWord = $daysUntil === 1 ? 'dzień' : 'dni';
    @endphp
    <section class="next-trip">
        @if ($nextPhoto)
            <img src="{{ $nextPhoto }}" alt="">
        @endif
        <div>
            <span class="eyebrow light">
                Najbliższy wyjazd · za {{ $daysUntil }} {{ $daysWord }}
            </span>
            <h2>{{ $nextHotel->name }}</h2>
            <p>
                <x-ui.icon name="calendar" :size="15" />
                {{ $formatRange($next) }}
                <x-ui.icon name="pin" :size="15" />
                {{ $nextHotel->city }}@if ($nextHotel->address), {{ $nextHotel->address }}@endif
            </p>
            <div class="countdown">
                <div>
                    <small>Zameldowanie</small>
                    <strong>od 15:00</strong>
                </div>
                <div>
                    <small>Wymeldowanie</small>
                    <strong>do 11:00</strong>
                </div>
                <div>
                    <small>Kod do skrytki</small>
                    <strong>{{ $next->payment_status === PaymentStatus::Paid ? '4821' : 'po płatności' }}</strong>
                </div>
            </div>
        </div>
    </section>
@endif

@if ($unpaid->isNotEmpty())
    <div class="callout warning">
        <x-ui.icon name="alert" :size="18" />
        <span>
            <strong>Masz {{ $unpaid->count() }} nieopłacon{{ $unpaid->count() === 1 ? 'ą rezerwację' : 'e rezerwacje' }}.</strong>
            Opłać {{ $unpaid->count() === 1 ? 'ją' : 'je' }} przed terminem, aby uniknąć dodatkowej opłaty lub anulowania.
        </span>
        <button type="button" class="small-button" data-modal-open="pay-{{ $unpaid->first()->id }}">
            Zapłać teraz
        </button>
    </div>
@endif

<div class="tabs" role="tablist">
    <a href="{{ route('bookings.index', ['tab' => 'upcoming']) }}" @class(['current' => $tab === 'upcoming']) role="tab">
        Nadchodzące
        <b>{{ $upcoming->count() }}</b>
    </a>
    <a href="{{ route('bookings.index', ['tab' => 'past']) }}" @class(['current' => $tab === 'past']) role="tab">
        Zakończone
        <b>{{ $past->count() }}</b>
    </a>
    <a href="{{ route('bookings.index', ['tab' => 'cancelled']) }}" @class(['current' => $tab === 'cancelled']) role="tab">
        Anulowane
        <b>{{ $cancelled->count() }}</b>
    </a>
</div>

<div class="booking-list">
    @forelse ($list as $booking)
        @php
            $hotel = $booking->room->hotel;
            $nights = (int) $booking->check_in->diffInDays($booking->check_out);
            $roomTotal = (float) $booking->room->price_per_night * max($nights, 1);
            $fees = max(0, (float) $booking->total_price - $roomTotal);
            $img = $photoUrl($booking);
            $status = $statusPill($booking);
            $payment = $paymentPill($booking);
            $owner = $hotel->owner;
            $initials = $owner
                ? mb_strtoupper(mb_substr($owner->name ?? '', 0, 1).mb_substr($owner->last_name ?? '', 0, 1))
                : 'N';
            $ownerName = trim(($owner->name ?? '').' '.($owner->last_name ?? '')) ?: 'Gospodarz';
            $canReview = $booking->qualifiesForReview() && ! $booking->review;
        @endphp

        <article class="trip-card" id="booking-{{ $booking->id }}">
            <div class="trip-main">
                <a class="trip-image" href="{{ route('hotels.show', $hotel) }}">
                    @if ($img)
                        <img src="{{ $img }}" alt="{{ $hotel->name }}">
                    @else
                        <span class="trip-image-fallback" aria-hidden="true"></span>
                    @endif
                </a>

                <div class="trip-info">
                    <div class="trip-pills">
                        <x-ui.pill :color="$status['color']"><i></i>{{ $status['label'] }}</x-ui.pill>
                        <x-ui.pill :color="$payment['color']">
                            @if ($payment['icon'])
                                <x-ui.icon :name="$payment['icon']" :size="12" />
                            @endif
                            {{ $payment['label'] }}
                        </x-ui.pill>
                    </div>
                    <h3>{{ $hotel->name }}</h3>
                    <p class="muted">
                        <x-ui.icon name="pin" :size="14" />
                        {{ $hotel->city }}@if ($hotel->address), {{ $hotel->address }}@endif
                    </p>
                    <p class="trip-meta">
                        <span>
                            <x-ui.icon name="calendar" :size="14" />
                            {{ $formatRange($booking) }}
                        </span>
                        <span>
                            <x-ui.icon name="users" :size="14" />
                            {{ $guestsLabel((int) $booking->room->capacity) }}
                        </span>
                        <span>#{{ $booking->id }}</span>
                    </p>
                </div>

                <div class="trip-side">
                    <strong>{{ $money($booking->total_price) }}</strong>
                    <small>{{ $nightsLabel($nights) }}</small>
                    <div class="trip-actions">
                        @if ($tab === 'upcoming' && $booking->canPay())
                            <button type="button" class="primary-button small" data-modal-open="pay-{{ $booking->id }}">
                                Zapłać
                            </button>
                        @endif

                        @if ($tab === 'past' && $canReview)
                            <x-ui.button
                                size="small"
                                href="{{ route('manage.hotels.reviews.create', $hotel) }}"
                            >
                                Oceń pobyt
                            </x-ui.button>
                        @endif

                        @if ($tab !== 'upcoming')
                            <x-ui.button size="small" variant="ghost" href="{{ route('hotels.show', $hotel) }}">
                                Zarezerwuj ponownie
                            </x-ui.button>
                        @endif

                        <button
                            type="button"
                            class="icon-only bordered"
                            aria-label="Szczegóły"
                            aria-expanded="false"
                            data-trip-toggle
                        >
                            <x-ui.icon name="chevron" :size="16" />
                        </button>
                    </div>
                </div>
            </div>

            <div class="trip-details" hidden>
                <div>
                    <h4>Szczegóły płatności</h4>
                    <dl class="price-breakdown compact">
                        <div>
                            <dt>{{ number_format((float) $booking->room->price_per_night, 0, ',', ' ') }} zł × {{ $nightsLabel($nights) }}</dt>
                            <dd>{{ $money($roomTotal) }}</dd>
                        </div>
                        <div>
                            <dt>Opłaty i podatki</dt>
                            <dd>{{ $money($fees) }}</dd>
                        </div>
                        <div class="total">
                            <dt>Razem</dt>
                            <dd>{{ $money($booking->total_price) }}</dd>
                        </div>
                    </dl>
                    @if ($booking->canPay())
                        <p class="due">
                            Status płatności:
                            <strong>{{ $booking->payment_status->label() }}</strong>
                        </p>
                    @endif
                </div>

                <div>
                    <h4>Gospodarz</h4>
                    <div class="host-chip">
                        <span class="avatar">{{ $initials }}</span>
                        <div>
                            <strong>{{ $ownerName }}</strong>
                            <small>{{ $booking->room->name }}</small>
                        </div>
                    </div>
                    @if ($hotel->cancellation_policy)
                        <p class="muted small">
                            Zasady anulowania: <strong>{{ $hotel->cancellation_policy->label() }}</strong>
                        </p>
                    @endif
                </div>

                <div class="detail-buttons">
                    <x-ui.button variant="ghost" icon="chat" href="{{ route('manage.hotels.chat', $hotel) }}">
                        Napisz do gospodarza
                    </x-ui.button>
                    <x-ui.button variant="ghost" icon="download" href="{{ route('bookings.show', $booking) }}">
                        Szczegóły
                    </x-ui.button>
                    @if (Route::has('manage.reports.create'))
                        <x-ui.button variant="ghost" icon="flag" href="{{ route('manage.reports.create') }}">
                            Zgłoś problem
                        </x-ui.button>
                    @endif
                    @if ($tab === 'upcoming' && $booking->canCancel())
                        <button type="button" class="ghost-button danger" data-modal-open="cancel-{{ $booking->id }}">
                            <x-ui.icon name="close" :size="16" />
                            Anuluj rezerwację
                        </button>
                    @endif
                </div>
            </div>
        </article>

        @if ($booking->canPay())
            <x-ui.modal :id="'pay-'.$booking->id" title="Opłać rezerwację" size="sm">
                <div class="pay-amount">
                    <small>Do zapłaty · #{{ $booking->id }}</small>
                    <strong>{{ $money($booking->total_price) }}</strong>
                </div>
                <p class="muted-center">
                    Symulacja płatności testowej — bez prawdziwej bramki.
                </p>
                <x-slot:actions>
                    <form action="{{ route('bookings.pay', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="primary-button wide">
                            <x-ui.icon name="lock" :size="16" />
                            Zapłać {{ $money($booking->total_price) }}
                        </button>
                    </form>
                    <form action="{{ route('bookings.fail-payment', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="ghost-button wide">Symuluj nieudaną płatność</button>
                    </form>
                </x-slot:actions>
            </x-ui.modal>
        @endif

        @if ($booking->canCancel())
            <x-ui.modal :id="'cancel-'.$booking->id" title="Anulować rezerwację?" size="sm">
                <p>
                    Zgodnie z zasadami anulowania obiektu otrzymasz zwrot na kartę w ciągu 5 dni
                    roboczych. Tej operacji nie można cofnąć.
                </p>
                <x-slot:actions>
                    <button type="button" class="ghost-button" data-modal-close>Wróć</button>
                    <form action="{{ route('bookings.cancel', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="danger-button">Tak, anuluj</button>
                    </form>
                </x-slot:actions>
            </x-ui.modal>
        @endif
    @empty
        <x-ui.empty
            icon="suitcase"
            :title="$tab === 'upcoming'
                ? 'Brak zaplanowanych podróży'
                : ($tab === 'past' ? 'Brak zakończonych pobytów' : 'Brak anulowanych rezerwacji')"
            text="Zacznij planować kolejny wyjazd."
        >
            <x-ui.button href="{{ route('hotels.index') }}">Odkrywaj noclegi</x-ui.button>
        </x-ui.empty>
    @endforelse
</div>

@push('scripts')
<script>
document.querySelectorAll('[data-trip-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const card = button.closest('.trip-card');
        const details = card?.querySelector('.trip-details');
        const icon = button.querySelector('svg');
        if (!card || !details) return;
        const open = details.hasAttribute('hidden');
        details.hidden = !open;
        card.classList.toggle('open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        icon?.classList.toggle('flip', open);
    });
});
</script>
@endpush
@endsection
