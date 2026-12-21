<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Aktywne sesje</h2>
            <p class="muted">Urządzenia zalogowane na Twoje konto.</p>
        </div>
        @if ($sessions->contains(fn (array $session) => ! $session['is_current']))
            <form method="POST" action="{{ route('profile.sessions.destroy-others') }}">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="text" size="small">Wyloguj pozostałe</x-ui.button>
            </form>
        @endif
    </div>

    @if (! $sessionTrackingAvailable)
        <x-ui.empty
            icon="lock"
            title="Brak danych o sesjach"
            text="Zarządzanie sesjami wymaga zapisywania sesji w bazie danych."
        />
    @elseif ($sessions->isEmpty())
        <x-ui.empty
            icon="lock"
            title="Nie znaleziono aktywnych sesji"
            text="Po ponownym zalogowaniu bieżące urządzenie pojawi się na tej liście."
        />
    @else
        @foreach ($sessions as $session)
            <div class="session-row">
                <x-ui.icon :name="str_contains($session['device'], 'iOS') || str_contains($session['device'], 'Android') ? 'smartphone' : 'grid'" :size="18" />
                <span>
                    <strong>{{ $session['device'] }}</strong>
                    <small>
                        {{ $session['ip_address'] ? 'IP '.$session['ip_address'].' · ' : '' }}{{ $session['last_activity'] }}
                    </small>
                </span>
                @if ($session['is_current'])
                    <x-ui.pill color="green">To urządzenie</x-ui.pill>
                @else
                    <form method="POST" action="{{ route('profile.sessions.destroy', $session['id']) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="ghost" size="small">Wyloguj</x-ui.button>
                    </form>
                @endif
            </div>
        @endforeach
    @endif
</section>
