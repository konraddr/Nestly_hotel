@extends('layouts.auth')

@section('title', 'Potwierdź hasło')
@section('auth-title', 'Potwierdź hasło')
@section('auth-text', 'To bezpieczna część konta. Wpisz hasło, aby kontynuować.')

@section('auth-body')
    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
        @csrf

        <x-ui.field label="Hasło" name="password" type="password" required />

        <x-ui.button type="submit" icon="shield">Potwierdź</x-ui.button>
    </form>

    @if (Route::has('password.request'))
        <p class="auth-foot muted">
            <a class="text-link" href="{{ route('password.request') }}">Nie pamiętasz hasła?</a>
        </p>
    @endif
@endsection
