{{-- T71 – Konrad: zmiana hasła. Weryfikację dwuetapową dopisze T72. --}}
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Zmiana hasła</h2>
            <p class="muted">Używaj co najmniej 8 znaków, najlepiej z cyfrą i dużą literą.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="name" value="{{ $user->name }}">
        <input type="hidden" name="last_name" value="{{ $user->last_name }}">
        <input type="hidden" name="email" value="{{ $user->email }}">
        <input type="hidden" name="phone" value="{{ $user->phone }}">

        <div class="form-grid">
            <x-ui.field label="Aktualne hasło" name="current_password" type="password" span2 required />
            <x-ui.field label="Nowe hasło" name="password" type="password" required />
            <x-ui.field label="Powtórz nowe hasło" name="password_confirmation" type="password" required />
        </div>

        <div class="panel-foot">
            <x-ui.button type="submit" icon="lock">Zmień hasło</x-ui.button>
        </div>
    </form>
</section>

@includeIf('profile.tabs.partials.two-factor')
