@extends('layouts.auth')

@section('title', 'Potwierdź adres e-mail')
@section('auth-title', 'Sprawdź skrzynkę')
@section('auth-text', 'Wysłaliśmy link aktywacyjny na Twój adres e-mail.')

@section('auth-body')
    @if (session('resent'))
        <p class="auth-note success" role="status">Wysłaliśmy nowy link weryfikacyjny.</p>
    @endif

    <div class="auth-note">
        Zanim przejdziesz dalej, kliknij link w wiadomości od Nestly.
        Jeśli wiadomość nie dotarła,
        <form class="auth-inline-form" method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button type="submit" class="text-link">wyślij ją ponownie</button>
        </form>.
    </div>
@endsection
