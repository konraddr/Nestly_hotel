{{-- T59 – Konrad: niezapłacone rezerwacje --}}
@extends('layouts.host')

@section('title', 'Niezapłacone rezerwacje')
@section('route', 'unpaid')

@php
    $money = fn ($v) => number_format((float) $v, 2, ',', ' ').' zł';
    $graceDays = intdiv($graceHours, 24);
@endphp

@section('panel')
    <x-ui.page-title eyebrow="Panel gospodarza" title="Niezapłacone rezerwacje"
        text="Monitoruj zaległe płatności i podejmuj działania jednym kliknięciem.">
        @if ($counts['all'] > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('manage.unpaid.remind-all') }}">
                    @csrf
                    <x-ui.button variant="ghost" type="submit" icon="bell">Przypomnij wszystkim</x-ui.button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-title>

    <div class="stats-grid three">
        <x-ui.stat icon="wallet" label="Łącznie do zapłaty" :value="$money($totalDue)" :hint="$counts['all'].' rezerwacji'" />
        <x-ui.stat icon="alert" label="Po terminie" :value="$counts['overdue']"
            :hint="$counts['overdue'] ? 'Wymagają działania' : 'Wszystko w terminie'" />
        <x-ui.stat icon="receipt" label="Naliczone kary" :value="$money($penalties)" />
    </div>

    <div class="callout info">
        <x-ui.icon name="info" :size="18" />
        <span>
            Gość ma <strong>{{ $graceDays >= 1 ? $graceDays.' '.($graceDays === 1 ? 'dzień' : 'dni') : $graceHours.' h' }}</strong>
            na opłacenie rezerwacji. Po terminie możesz naliczyć karę (do 20%), oznaczyć wpłatę ręcznie
            albo anulować rezerwację. Przeterminowane rezerwacje system anuluje też automatycznie.
        </span>
    </div>

    <div class="segmented spaced">
        @foreach (['all' => 'Wszystkie', 'overdue' => 'Po terminie', 'soon' => 'Termin < 24 h'] as $key => $label)
            <button type="button" @class(['current' => $filter === $key])
                    onclick="window.location='{{ route('manage.unpaid.index', $key === 'all' ? [] : ['filter' => $key]) }}'">
                {{ $label }} ({{ $counts[$key] }})
            </button>
        @endforeach
    </div>

    <div class="unpaid-list">
        @forelse ($bookings as $booking)
            @php
                $guest = $booking->user;
                $initials = $guest ? mb_strtoupper(mb_substr($guest->name, 0, 1).mb_substr($guest->last_name ?: mb_substr($guest->name, 1), 0, 1)) : '?';
                $hotel = $booking->room->hotel;
                if ($booking->is_overdue) {
                    $dueLabel = 'Po terminie '.$booking->due_at->diffForHumans(null, true);
                    $dueTone = 'red';
                } else {
                    $dueLabel = 'Termin za '.now()->diffForHumans($booking->due_at, true);
                    $dueTone = $booking->hours_left <= 24 ? 'amber' : 'gray';
                }
            @endphp

            <article @class(['unpaid-card', 'overdue' => $booking->is_overdue])>
                <div class="unpaid-guest">
                    <span class="avatar">{{ $initials }}</span>
                    <div>
                        <strong>{{ trim(($guest->name ?? 'Gość').' '.($guest->last_name ?? '')) }}</strong>
                        <small>#{{ $booking->id }} · {{ $booking->room->name }}</small>
                    </div>
                </div>

                <div class="unpaid-stay">
                    <strong>{{ $hotel->name }}</strong>
                    <small>{{ $booking->check_in->format('d.m') }} – {{ $booking->check_out->format('d.m.Y') }}</small>
                </div>

                <div class="unpaid-due">
                    <x-ui.pill :color="$dueTone"><x-ui.icon name="clock" :size="12" /> {{ $dueLabel }}</x-ui.pill>
                    <small>{{ $booking->payment_reminders ? 'Przypomnienia: '.$booking->payment_reminders : 'Bez przypomnień' }}</small>
                </div>

                <div class="unpaid-amount">
                    <strong>{{ $money((float) $booking->total_price + (float) $booking->late_fee) }}</strong>
                    @if ((float) $booking->late_fee > 0)
                        <small class="penalty">w tym kara {{ $money($booking->late_fee) }}</small>
                    @else
                        <small>do zapłaty</small>
                    @endif
                </div>

                <div class="unpaid-actions">
                    <form method="POST" action="{{ route('manage.unpaid.remind', $booking) }}">
                        @csrf
                        <x-ui.button variant="ghost" size="small" type="submit" icon="bell">Przypomnij</x-ui.button>
                    </form>

                    @if ((float) $booking->late_fee > 0)
                        <x-ui.button variant="ghost" size="small" class="warn" icon="receipt" disabled>Kara naliczona</x-ui.button>
                    @elseif ($booking->is_overdue)
                        <x-ui.button variant="ghost" size="small" class="warn" icon="receipt" data-modal-open="fee-{{ $booking->id }}">Nalicz karę</x-ui.button>
                    @else
                        <x-ui.button variant="ghost" size="small" class="warn" icon="receipt" disabled
                            title="Karę można naliczyć po terminie płatności">Nalicz karę</x-ui.button>
                    @endif

                    <form method="POST" action="{{ route('manage.unpaid.paid', $booking) }}">
                        @csrf
                        <x-ui.button size="small" type="submit" icon="check">Opłacona</x-ui.button>
                    </form>

                    @if (Route::has('inbox.show'))
                        <a href="{{ route('inbox.show', $hotel) }}" class="icon-only bordered" title="Czat z gościem" aria-label="Czat z gościem">
                            <x-ui.icon name="chat" :size="15" />
                        </a>
                    @endif

                    <button type="button" class="icon-only bordered danger" title="Anuluj rezerwację" aria-label="Anuluj rezerwację"
                            data-modal-open="cancel-{{ $booking->id }}">
                        <x-ui.icon name="close" :size="15" />
                    </button>
                </div>
            </article>

            @if ($booking->is_overdue && (float) $booking->late_fee == 0)
                <x-ui.modal id="fee-{{ $booking->id }}" title="Nalicz karę za opóźnienie" size="sm">
                    <form id="fee-form-{{ $booking->id }}" method="POST" action="{{ route('manage.unpaid.late-fee', $booking) }}">
                        @csrf
                        <p class="modal-text">Rezerwacja #{{ $booking->id }} – {{ $money($booking->total_price) }}. Wybierz wysokość kary:</p>
                        <x-ui.field label="Kara" name="percent" type="select" :value="10"
                            :options="collect($penaltyOptions)->mapWithKeys(fn ($p) => [$p => $p.'% – '.$money($booking->total_price * $p / 100)])->all()" />
                        <p class="muted small">Gość dostanie powiadomienie o naliczonej karze.</p>
                    </form>
                    <x-slot:actions>
                        <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
                        <x-ui.button variant="danger" type="submit" form="fee-form-{{ $booking->id }}">Nalicz karę</x-ui.button>
                    </x-slot:actions>
                </x-ui.modal>
            @endif

            <x-ui.modal id="cancel-{{ $booking->id }}" title="Anulować rezerwację?" size="sm">
                <form id="cancel-form-{{ $booking->id }}" method="POST"
                      action="{{ route('manage.hotels.bookings.cancel', [$hotel, $booking]) }}">
                    @csrf
                    <p class="modal-text">
                        Rezerwacja #{{ $booking->id }} ({{ $hotel->name }}) zostanie anulowana, a termin się zwolni.
                    </p>
                </form>
                <x-slot:actions>
                    <x-ui.button variant="ghost" data-modal-close>Wróć</x-ui.button>
                    <x-ui.button variant="danger" type="submit" form="cancel-form-{{ $booking->id }}">Anuluj rezerwację</x-ui.button>
                </x-slot:actions>
            </x-ui.modal>
        @empty
            <section class="panel">
                <x-ui.empty icon="check" title="Brak zaległych płatności"
                    text="Wszystkie rezerwacje w tej kategorii są opłacone." />
            </section>
        @endforelse
    </div>
@endsection
