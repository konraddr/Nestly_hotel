{{-- Układ ekranów logowania i rejestracji (T51 – Konrad) --}}
@extends('layouts.nestly')

@section('route', 'settings')

@section('content')
    <main class="auth-page">
        <div class="auth-shell @yield('auth-width')">
            <aside class="auth-aside" aria-hidden="true">
                <div class="auth-aside-top">
                    <span class="auth-brand">
                        <span class="auth-brand-mark"><x-ui.icon name="logo" :size="20" /></span>
                        nestly
                    </span>
                    <h2>Znajdź miejsce, w którym poczujesz się jak w domu.</h2>
                    <p>Hotele, apartamenty, domy i pokoje – rezerwujesz w kilka minut, a gospodarze zarządzają wszystkim w jednym miejscu.</p>
                </div>

                <ul class="auth-perks">
                    <li>
                        <span><x-ui.icon name="zap" :size="18" /></span>
                        <div><strong>Szybka rezerwacja</strong><small>Wybierasz termin, pokój i gotowe.</small></div>
                    </li>
                    <li>
                        <span><x-ui.icon name="star" :size="18" /></span>
                        <div><strong>Prawdziwe opinie</strong><small>Oceny wystawiają tylko goście po pobycie.</small></div>
                    </li>
                    <li>
                        <span><x-ui.icon name="shield" :size="18" /></span>
                        <div><strong>Bezpieczne konto</strong><small>Twoje dane i płatności są chronione.</small></div>
                    </li>
                </ul>

                <span class="auth-aside-blob one"></span>
                <span class="auth-aside-blob two"></span>
            </aside>

            <section class="auth-card">
                <div class="auth-head">
                    <span class="auth-logo"><x-ui.icon name="logo" :size="24" /></span>
                    <h1>@yield('auth-title')</h1>
                    @hasSection('auth-text')
                        <p>@yield('auth-text')</p>
                    @endif
                </div>

                @yield('auth-body')
            </section>
        </div>
    </main>
@endsection
