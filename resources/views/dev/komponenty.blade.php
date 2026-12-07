@extends('layouts.nestly')

@section('route', 'settings')
@section('title', 'Galeria komponentów')

@section('content')
<div class="account" style="padding:32px;max-width:1100px;margin:0 auto">
    <div class="account-content">
        <x-ui.page-title
            eyebrow="Dev"
            title="Galeria komponentów"
            text="Wspólne klocki x-ui.* do podglądu i testów (T41)."
        >
            <x-slot:actions>
                <x-ui.button variant="ghost" icon="settings">Ghost</x-ui.button>
                <x-ui.button icon="plus">Primary</x-ui.button>
            </x-slot:actions>
        </x-ui.page-title>

        <x-ui.panel title="Przyciski" text="Warianty primary, ghost, danger, text oraz rozmiar small.">
            <x-slot:actions>
                <x-ui.pill color="blue">ui.button</x-ui.pill>
            </x-slot:actions>

            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center">
                <x-ui.button>Primary</x-ui.button>
                <x-ui.button variant="ghost">Ghost</x-ui.button>
                <x-ui.button variant="danger">Danger</x-ui.button>
                <x-ui.button variant="text">Text link</x-ui.button>
                <x-ui.button size="small">Primary small</x-ui.button>
                <x-ui.button variant="ghost" size="small">Ghost small</x-ui.button>
                <x-ui.button icon="plus">Z ikoną</x-ui.button>
                <x-ui.button variant="ghost" icon="chart">Raporty</x-ui.button>
                <x-ui.button icon-only icon="close" aria-label="Zamknij" />
                <x-ui.button href="#przyciski-link">Jako link</x-ui.button>
                <x-ui.button data-modal-open="demo-modal">Otwórz modal</x-ui.button>
            </div>
        </x-ui.panel>

        <div class="stats-grid">
            <x-ui.stat label="Przychód netto" value="24 800 zł" hint="+12% m/m" icon="wallet" />
            <x-ui.stat label="Średnie obłożenie" value="81%" hint="Rynek: 74%" icon="chart" />
            <x-ui.stat label="Zameldowania" value="14" hint="3 oczekujące" icon="calendar" />
            <x-ui.stat label="Średnia ocena" value="4,92" hint="128 opinii" icon="star" />
        </div>

        <x-ui.panel title="Etykiety (pill)" text="Kolory zgodne z CSS makiety.">
            <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
                <x-ui.pill color="gray">Gray</x-ui.pill>
                <x-ui.pill color="green">Green</x-ui.pill>
                <x-ui.pill color="amber">Amber</x-ui.pill>
                <x-ui.pill color="red">Red</x-ui.pill>
                <x-ui.pill color="blue">Blue</x-ui.pill>
            </div>
        </x-ui.panel>

        <x-ui.panel title="Pola formularza" text="Typy text/email/password/number/date/textarea/select. Wysyłka pustego formularza pokazuje błędy Laravel.">
            <form method="post" action="{{ route('dev.komponenty.validate') }}" class="form-grid" novalidate>
                @csrf
                <x-ui.field label="Tekst" name="demo_text" type="text" placeholder="Wpisz tekst" required />
                <x-ui.field label="E-mail" name="demo_email" type="email" placeholder="jan@nestly.pl" required />
                <x-ui.field label="Hasło" name="demo_password" type="password" required />
                <x-ui.field label="Liczba" name="demo_number" type="number" placeholder="0" required />
                <x-ui.field label="Data" name="demo_date" type="date" required />
                <x-ui.field
                    label="Select"
                    name="demo_select"
                    type="select"
                    :options="['warszawa' => 'Warszawa', 'krakow' => 'Kraków', 'gdansk' => 'Gdańsk']"
                    placeholder="Wybierz miasto"
                    required
                />
                <x-ui.field
                    label="Textarea"
                    name="demo_textarea"
                    type="textarea"
                    placeholder="Opis…"
                    hint="Maks. kilka zdań"
                    required
                    span2
                />
                <div class="span-2" style="display:flex;justify-content:flex-end;gap:10px">
                    <x-ui.button variant="ghost" type="reset">Wyczyść</x-ui.button>
                    <x-ui.button type="submit">Wyślij (test walidacji)</x-ui.button>
                </div>
            </form>
        </x-ui.panel>

        <x-ui.panel title="Pusty stan">
            <x-ui.empty
                icon="flag"
                title="Brak elementów"
                text="Gdy lista jest pusta, pokaż ten stan zamiast pustej tabeli."
            >
                <x-ui.button size="small">Dodaj pierwszy</x-ui.button>
            </x-ui.empty>
        </x-ui.panel>

        <x-ui.modal id="demo-modal" title="Przykładowe okno" size="md">
            <p class="modal-text">Modal otwierany przez <code>data-modal-open</code>, zamykany X, tłem lub Esc.</p>
            <x-slot:actions>
                <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
                <x-ui.button data-modal-close>Potwierdź</x-ui.button>
            </x-slot:actions>
        </x-ui.modal>

        <x-ui.modal id="demo-modal-sm" title="Mały modal" size="sm">
            <p class="modal-text">Wariant size=&quot;sm&quot;.</p>
            <x-slot:actions>
                <x-ui.button variant="danger" data-modal-close>Usuń</x-ui.button>
            </x-slot:actions>
        </x-ui.modal>

        @includeIf('dev.komponenty-daniel')
    </div>
</div>
@endsection
