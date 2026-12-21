<form method="POST" action="{{ route('profile.notifications.update') }}">
    @csrf
    @method('PUT')

    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Kanały powiadomień</h2>
                <p class="muted">Wybierz, gdzie chcesz otrzymywać powiadomienia.</p>
            </div>
        </div>

        @foreach ([
            'push' => ['Web Push', 'Powiadomienia w przeglądarce na urządzeniach z aktywną zgodą.'],
            'email' => ['E-mail', $user->email],
        ] as $channel => [$label, $description])
            @php($enabled = (bool) old('channels.'.$channel, $notificationSettings['channels'][$channel]))
            <div class="setting-row">
                <div>
                    <strong>{{ $label }}</strong>
                    <small>{{ $description }}</small>
                </div>
                <input type="hidden" name="channels[{{ $channel }}]" value="0">
                <label @class(['switch', 'on' => $enabled]) data-switch>
                    <input
                        type="checkbox"
                        name="channels[{{ $channel }}]"
                        value="1"
                        @checked($enabled)
                        aria-label="{{ $label }}"
                    >
                    <span></span>
                </label>
            </div>
        @endforeach

        <div class="setting-row">
            <div>
                <strong>SMS</strong>
                <small>Wysyłka SMS nie jest dostępna w tej wersji aplikacji.</small>
            </div>
            <x-ui.pill color="gray">Niedostępne</x-ui.pill>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>O czym informować</h2>
                <p class="muted">Wyłączenie kategorii wstrzyma powiadomienia w aplikacji i aktywnych kanałach.</p>
            </div>
        </div>

        @foreach ([
            'bookings' => ['Rezerwacje i płatności', 'Nowe rezerwacje, zmiany statusu i przypomnienia o płatności.'],
            'messages' => ['Wiadomości', 'Nowe wiadomości od gości i gospodarzy.'],
            'marketing' => ['Oferty i inspiracje', 'Promocje, rekomendacje i nowości.'],
        ] as $topic => [$label, $description])
            @php($enabled = (bool) old('topics.'.$topic, $notificationSettings['topics'][$topic]))
            <div class="setting-row">
                <div>
                    <strong>{{ $label }}</strong>
                    <small>{{ $description }}</small>
                </div>
                <input type="hidden" name="topics[{{ $topic }}]" value="0">
                <label @class(['switch', 'on' => $enabled]) data-switch>
                    <input
                        type="checkbox"
                        name="topics[{{ $topic }}]"
                        value="1"
                        @checked($enabled)
                        aria-label="{{ $label }}"
                    >
                    <span></span>
                </label>
            </div>
        @endforeach

        <div class="panel-foot">
            <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
        </div>
    </section>
</form>
