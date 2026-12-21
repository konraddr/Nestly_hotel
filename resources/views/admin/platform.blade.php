{{-- T71 – Konrad: ustawienia platformy (administrator) --}}
@extends('layouts.host')

@section('title', 'Ustawienia platformy')
@section('route', 'admin')

@section('panel')
    <x-ui.page-title eyebrow="Super Admin" title="Ustawienia platformy"
        text="Opłaty, dane serwisu i komunikaty widoczne dla wszystkich użytkowników." />

    <form method="POST" action="{{ route('manage.platform.update') }}">
        @csrf
        @method('PUT')

        <section class="panel">
            <div class="panel-head"><h2>Dane serwisu</h2></div>
            <div class="form-grid">
                <x-ui.field label="Nazwa serwisu" name="site_name" :value="$settings['site_name']" required />
                <x-ui.field label="E-mail kontaktowy" name="contact_email" type="email" :value="$settings['contact_email']" required />
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Opłaty i ceny</h2></div>
            <div class="form-grid three">
                <x-ui.field label="Prowizja gospodarza (%)" name="commission" type="number" :value="$settings['commission']" required />
                <x-ui.field label="Opłata serwisowa gościa (%)" name="guest_fee" type="number" :value="$settings['guest_fee']" required />
                <x-ui.field label="Minimalna cena za noc (zł)" name="min_price" type="number" :value="$settings['min_price']" required />
            </div>
            @php
                $example = 400;
                $guestPays = $example * (1 + (float) $settings['guest_fee'] / 100);
                $hostGets = $example * (1 - (float) $settings['commission'] / 100);
            @endphp
            <p class="muted small">
                Przykład: nocleg za {{ number_format($example, 0, ',', ' ') }} zł → gość płaci
                {{ number_format($guestPays, 2, ',', ' ') }} zł, gospodarz otrzymuje
                {{ number_format($hostGets, 2, ',', ' ') }} zł.
            </p>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Funkcje platformy</h2></div>

            @foreach ([
                'review_new_listings' => ['Moderacja nowych ofert', 'Nowe oferty trafiają do kolejki weryfikacji przed publikacją'],
                'maintenance' => ['Baner prac serwisowych', 'Komunikat wyświetlany wszystkim użytkownikom nad nagłówkiem'],
            ] as $key => [$label, $text])
                <div class="setting-row">
                    <div>
                        <strong>{{ $label }}</strong>
                        <small>{{ $text }}</small>
                    </div>
                    <label @class(['switch', 'on' => old($key, $settings[$key]) == '1']) data-switch>
                        <input type="checkbox" name="{{ $key }}" value="1" hidden @checked(old($key, $settings[$key]) == '1')>
                        <span></span>
                    </label>
                </div>
            @endforeach

            <x-ui.field label="Treść banera" name="maintenance_text" type="textarea" :max="255" :value="$settings['maintenance_text']" />
        </section>

        <div class="sticky-save">
            <span class="muted small">Zmiany zaczną działać od razu po zapisaniu.</span>
            <a href="{{ route('manage.platform.edit') }}" class="ghost-button">Odrzuć</a>
            <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-switch] input[type=checkbox]').forEach((input) => {
            input.addEventListener('change', () => input.closest('[data-switch]').classList.toggle('on', input.checked));
        });
    </script>
@endpush
