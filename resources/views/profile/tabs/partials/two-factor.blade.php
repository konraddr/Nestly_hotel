{{-- T72 – Konrad: weryfikacja dwuetapowa w zakładce Bezpieczeństwo --}}
@php
    $twoFactor = app(\App\Services\TwoFactorService::class);
    $setupSecret = session('tfa_setup_secret');
    $recoveryCodes = session('tfa_recovery_codes');
@endphp

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Weryfikacja dwuetapowa (2FA)</h2>
            <p class="muted">Przy logowaniu oprócz hasła podasz 6-cyfrowy kod z aplikacji w telefonie.</p>
        </div>
        @if ($user->hasTwoFactorEnabled())
            <x-ui.pill color="green">Włączona</x-ui.pill>
        @else
            <x-ui.pill color="gray">Wyłączona</x-ui.pill>
        @endif
    </div>

    @if ($recoveryCodes)
        {{-- Kody zapasowe pokazujemy tylko raz, zaraz po włączeniu / wygenerowaniu --}}
        <div class="callout warning">
            <x-ui.icon name="alert" :size="18" />
            <span>
                <strong>Zapisz kody zapasowe w bezpiecznym miejscu.</strong>
                Każdy działa jeden raz – użyjesz ich, jeśli stracisz telefon. Nie pokażemy ich ponownie.
            </span>
        </div>
        <div class="tfa-codes">
            @foreach ($recoveryCodes as $code)
                <code>{{ $code }}</code>
            @endforeach
        </div>
    @endif

    @if ($user->hasTwoFactorEnabled())
        <div class="setting-row">
            <div>
                <strong>Włączona od {{ $user->two_factor_confirmed_at->format('d.m.Y') }}</strong>
                <small>Pozostało kodów zapasowych: {{ count($user->two_factor_recovery_codes ?? []) }} z 8.</small>
            </div>
            <div class="tfa-actions">
                <x-ui.button variant="ghost" size="small" data-modal-open="tfa-codes">Nowe kody zapasowe</x-ui.button>
                <x-ui.button variant="danger" size="small" data-modal-open="tfa-disable">Wyłącz</x-ui.button>
            </div>
        </div>

        <x-ui.modal id="tfa-codes" title="Wygenerować nowe kody?" size="sm">
            <form id="tfa-codes-form" method="POST" action="{{ route('two-factor.codes') }}">
                @csrf
                <p class="modal-text">Stare kody zapasowe przestaną działać. Potwierdź hasłem.</p>
                <x-ui.field label="Hasło" name="password" type="password" required />
            </form>
            <x-slot:actions>
                <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
                <x-ui.button type="submit" form="tfa-codes-form">Generuj</x-ui.button>
            </x-slot:actions>
        </x-ui.modal>

        <x-ui.modal id="tfa-disable" title="Wyłączyć weryfikację dwuetapową?" size="sm">
            <form id="tfa-disable-form" method="POST" action="{{ route('two-factor.disable') }}">
                @csrf
                @method('DELETE')
                <p class="modal-text">Twoje konto będzie chronione tylko hasłem. Potwierdź hasłem.</p>
                <x-ui.field label="Hasło" name="password" type="password" required />
            </form>
            <x-slot:actions>
                <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
                <x-ui.button variant="danger" type="submit" form="tfa-disable-form">Wyłącz 2FA</x-ui.button>
            </x-slot:actions>
        </x-ui.modal>
    @elseif ($setupSecret)
        @php($qr = $twoFactor->qrSvg($twoFactor->otpauthUrl($user, $setupSecret)))
        <div class="tfa-setup">
            <div class="tfa-qr">
                @if ($qr)
                    {!! $qr !!}
                @else
                    <x-ui.icon name="lock" :size="40" />
                @endif
            </div>
            <div class="tfa-steps">
                <ol>
                    <li>Zainstaluj w telefonie aplikację <strong>Google Authenticator</strong> lub <strong>Microsoft Authenticator</strong>.</li>
                    <li>W aplikacji wybierz „Dodaj konto” i zeskanuj kod QR{{ $qr ? '' : ' (tu: wpisz klucz ręcznie)' }}.</li>
                    <li>Wpisz poniżej 6-cyfrowy kod, który pokaże aplikacja.</li>
                </ol>
                <p class="muted small">Klucz do wpisania ręcznie:</p>
                <code class="tfa-secret">{{ trim(chunk_split($setupSecret, 4, ' ')) }}</code>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="tfa-confirm">
                    @csrf
                    <x-ui.field label="Kod z aplikacji" name="code" placeholder="np. 123456" required />
                    <x-ui.button type="submit" icon="check">Potwierdź i włącz</x-ui.button>
                </form>
                <form method="POST" action="{{ route('two-factor.cancel') }}">
                    @csrf
                    <button type="submit" class="text-link">Anuluj konfigurację</button>
                </form>
            </div>
        </div>
    @else
        <div class="setting-row">
            <div>
                <strong>Dodatkowa ochrona konta</strong>
                <small>Nawet jeśli ktoś pozna Twoje hasło, nie zaloguje się bez telefonu.</small>
            </div>
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <x-ui.button type="submit" icon="shield">Włącz 2FA</x-ui.button>
            </form>
        </div>
    @endif
</section>

