@extends(auth()->user()->canAccessHotelPanel() ? 'layouts.host' : 'layouts.account')

@section('title', 'Płatności i wypłaty')
@section('route', 'settings')

@section('panel')
    @php
        $money = fn ($amount): string => number_format((float) $amount, 2, ',', ' ').' zł';
        $schedule = old('payout_schedule', $user->payout_schedule ?: 'after_checkin');
        $openCardModal = isset($errors) && $errors->hasAny(['number', 'expiry', 'cvc']);
    @endphp

    <x-ui.page-title
        eyebrow="Konto"
        title="Ustawienia konta"
        text="Zarządzaj profilem, bezpieczeństwem, powiadomieniami i płatnościami."
    />

    <div class="settings">
        <nav class="settings-nav" aria-label="Sekcje ustawień">
            <a href="{{ route('profile.edit') }}">
                <x-ui.icon name="user" :size="16" />
                Profil
            </a>
            <a href="{{ route('payment-settings.index') }}" class="current">
                <x-ui.icon name="card" :size="16" />
                Płatności i wypłaty
            </a>
        </nav>

        <div class="settings-body">
            <section class="panel">
                <div class="panel-head">
                    <h2>Metody płatności</h2>
                    <x-ui.button variant="ghost" size="small" icon="plus" data-modal-open="add-card">
                        Dodaj kartę
                    </x-ui.button>
                </div>

                @if ($methods->isEmpty())
                    <p class="panel-empty">Brak zapisanych kart</p>
                @else
                    @foreach ($methods as $method)
                        <div class="method-row">
                            <span class="card-logo {{ strtolower($method->brand) }}">{{ $method->logoLabel() }}</span>
                            <span>
                                <strong>{{ $method->brand }} •••• {{ $method->last4 }}</strong>
                                <small>Ważna do {{ $method->expiresLabel() }}</small>
                            </span>
                            @if ($method->is_default)
                                <x-ui.pill color="green">Domyślna</x-ui.pill>
                            @else
                                <form method="POST" action="{{ route('payment-settings.cards.default', $method) }}">
                                    @csrf
                                    <button type="submit" class="text-link">Ustaw jako domyślną</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('payment-settings.cards.destroy', $method) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-only bordered danger" aria-label="Usuń kartę">
                                    <x-ui.icon name="trash" :size="14" />
                                </button>
                            </form>
                        </div>
                    @endforeach
                @endif
            </section>

            @if ($isHost)
                <section class="panel">
                    <div class="panel-head">
                        <h2>Wypłaty dla gospodarza</h2>
                    </div>

                    @if ($payoutMasked)
                        <p class="muted small payout-account-current">Aktualny rachunek: <strong>{{ $payoutMasked }}</strong></p>
                    @endif

                    <form method="POST" action="{{ route('payment-settings.payout.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <x-ui.field
                                label="Rachunek bankowy (IBAN)"
                                name="payout_iban"
                                placeholder="PL00 0000 0000 0000 0000 0000 0000"
                                hint="Zapisujemy rachunek, a na ekranie pokazujemy tylko ostatnie 4 cyfry."
                                span2
                            />
                            <x-ui.field
                                label="Harmonogram wypłat"
                                name="payout_schedule"
                                type="select"
                                :value="$schedule"
                                :options="[
                                    'after_checkin' => 'Po zameldowaniu',
                                    'weekly' => 'Co tydzień',
                                    'monthly' => 'Co miesiąc',
                                ]"
                                span2
                            />
                        </div>
                        <div class="panel-foot">
                            <x-ui.button type="submit">Zapisz rachunek</x-ui.button>
                        </div>
                    </form>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <h2>Historia wypłat</h2>
                        <span class="muted small">Prowizja Nestly: {{ rtrim(rtrim(number_format($commission, 2, ',', ''), '0'), ',') }}%</span>
                    </div>

                    @if ($payouts->isEmpty())
                        <p class="panel-empty">Brak opłaconych rezerwacji do wypłaty</p>
                    @else
                        <div class="table payout-history">
                            <div class="table-row head">
                                <span>Obiekt</span>
                                <span>Pobyt</span>
                                <span>Brutto</span>
                                <span>Prowizja</span>
                                <span>Netto</span>
                            </div>
                            @foreach ($payouts as $payout)
                                <div class="table-row">
                                    <span>
                                        <strong>{{ $payout['booking']->room->hotel->name }}</strong>
                                        <small>{{ $payout['booking']->user?->name }}</small>
                                    </span>
                                    <span>{{ $payout['booking']->check_in->format('d.m.Y') }} – {{ $payout['booking']->check_out->format('d.m.Y') }}</span>
                                    <span>{{ $money($payout['gross']) }}</span>
                                    <span>{{ $money($payout['fee']) }}</span>
                                    <span><strong>{{ $money($payout['net']) }}</strong></span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>

    <x-ui.modal id="add-card" title="Dodaj kartę" size="sm">
        <form method="POST" action="{{ route('payment-settings.cards.store') }}">
            @csrf
            <div class="form-grid">
                <x-ui.field
                    label="Numer karty"
                    name="number"
                    placeholder="1234 5678 9012 3456"
                    span2
                    required
                />
                <x-ui.field
                    label="Ważna do"
                    name="expiry"
                    placeholder="MM/RR"
                    required
                />
                <x-ui.field
                    label="CVC"
                    name="cvc"
                    placeholder="123"
                    required
                />
            </div>
            <p class="muted-center">
                <x-ui.icon name="lock" :size="13" />
                Zapisujemy tylko markę i ostatnie 4 cyfry. Pełny numer i CVC nie są przechowywane.
            </p>
            <div class="modal-actions">
                <x-ui.button variant="ghost" type="button" data-modal-close>Anuluj</x-ui.button>
                <x-ui.button type="submit">Dodaj kartę</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @if ($openCardModal)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('add-card');
                if (modal) modal.hidden = false;
            });
        </script>
    @endif
@endsection
