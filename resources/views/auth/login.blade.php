@extends('layouts.auth')

@section('title', 'Logowanie')
@section('auth-title', 'Witaj ponownie')
@section('auth-text', 'Zaloguj się, aby rezerwować noclegi i zarządzać swoimi obiektami.')

@section('auth-body')
    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf

        <x-ui.field label="Adres e-mail" name="email" type="email" placeholder="np. jan.kowalski@example.com" required />
        <x-ui.field label="Hasło" name="password" type="password" required />

        <div class="auth-row">
            <label class="auth-check">
                <input type="checkbox" name="remember" @checked(old('remember'))>
                Zapamiętaj mnie
            </label>

            @if (Route::has('password.request'))
                <a class="text-link" href="{{ route('password.request') }}">Nie pamiętasz hasła?</a>
            @endif
        </div>

        <x-ui.button type="submit">Zaloguj się</x-ui.button>
    </form>

    @if (Route::has('register'))
        <p class="auth-foot muted">
            Nie masz konta?
            <a class="text-link" href="{{ route('register') }}">Zarejestruj się</a>
        </p>
    @endif
@endsection
