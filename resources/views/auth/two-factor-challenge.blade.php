{{-- T72 – Konrad: drugi krok logowania --}}
@extends('layouts.auth')

@section('title', 'Kod weryfikacyjny')
@section('auth-title', 'Weryfikacja dwuetapowa')
@section('auth-text', 'Otwórz aplikację uwierzytelniającą w telefonie i wpisz 6-cyfrowy kod dla Nestly.')

@section('auth-body')
    <form method="POST" action="{{ route('two-factor.verify') }}" class="auth-form" id="tfa-code-form">
        @csrf
        <x-ui.field label="Kod z aplikacji" name="code" placeholder="np. 123456" />
        <x-ui.button type="submit" icon="shield">Zweryfikuj</x-ui.button>
    </form>

    <details class="auth-note" @if ($errors->has('recovery_code')) open @endif>
        <summary>Nie masz dostępu do telefonu? Użyj kodu zapasowego</summary>
        <form method="POST" action="{{ route('two-factor.verify') }}" class="auth-form">
            @csrf
            <x-ui.field label="Kod zapasowy" name="recovery_code" placeholder="np. AB12-CD34" />
            <x-ui.button variant="ghost" type="submit">Zaloguj kodem zapasowym</x-ui.button>
        </form>
    </details>

    <p class="auth-foot muted">
        <a class="text-link" href="{{ route('login') }}">Wróć do logowania</a>
    </p>
@endsection
