@extends('layouts.auth')

@section('title', 'Reset hasła')
@section('auth-title', 'Nie pamiętasz hasła?')
@section('auth-text', 'Podaj adres e-mail konta – wyślemy link do ustawienia nowego hasła.')

@section('auth-body')
    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf

        <x-ui.field label="Adres e-mail" name="email" type="email" placeholder="np. jan.kowalski@example.com" required />

        <x-ui.button type="submit" icon="mail">Wyślij link</x-ui.button>
    </form>

    <p class="auth-foot muted">
        <a class="text-link" href="{{ route('login') }}">Wróć do logowania</a>
    </p>
@endsection
