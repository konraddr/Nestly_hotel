@extends('layouts.auth')

@section('title', 'Rejestracja')
@section('auth-width', 'wide')
@section('auth-title', 'Załóż konto Nestly')
@section('auth-text', 'Rezerwuj noclegi w kilka minut, a gdy zechcesz – zostań gospodarzem.')

@section('auth-body')
    <form method="POST" action="{{ route('register') }}" class="auth-form">
        @csrf

        <div class="auth-grid">
            <x-ui.field label="Imię" name="name" required />
            <x-ui.field label="Nazwisko" name="last_name" />
        </div>

        <div class="auth-grid">
            <x-ui.field label="Adres e-mail" name="email" type="email" placeholder="np. jan.kowalski@example.com" required />
            <x-ui.field label="Telefon" name="phone" placeholder="np. 600 100 200" />
        </div>

        <div class="auth-grid">
            <x-ui.field label="Hasło" name="password" type="password" hint="Co najmniej 8 znaków." required />
            <x-ui.field label="Powtórz hasło" name="password_confirmation" type="password" required />
        </div>

        <x-ui.button type="submit" icon="user">Zarejestruj się</x-ui.button>
    </form>

    <p class="auth-foot muted">
        Masz już konto?
        <a class="text-link" href="{{ route('login') }}">Zaloguj się</a>
    </p>
@endsection
