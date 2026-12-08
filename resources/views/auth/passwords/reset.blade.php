@extends('layouts.auth')

@section('title', 'Nowe hasło')
@section('auth-title', 'Ustaw nowe hasło')
@section('auth-text', 'Wpisz nowe hasło do swojego konta.')

@section('auth-body')
    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-ui.field label="Adres e-mail" name="email" type="email" :value="$email ?? null" required />
        <x-ui.field label="Nowe hasło" name="password" type="password" hint="Co najmniej 8 znaków." required />
        <x-ui.field label="Powtórz nowe hasło" name="password_confirmation" type="password" required />

        <x-ui.button type="submit" icon="lock">Zapisz nowe hasło</x-ui.button>
    </form>
@endsection
