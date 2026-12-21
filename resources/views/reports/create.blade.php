@extends('layouts.account')

@section('title', 'Nowe zgłoszenie')
@section('route', 'reports')

@section('panel')
@php
    // T90: przy obiekcie – typy dotyczące oferty; bez obiektu – zgłoszenie ogólne do administratora
    $titleLabels = \App\Enums\ReportTitle::options(
        ($hotel ?? null) ? \App\Enums\ReportTitle::forHotel() : \App\Enums\ReportTitle::general()
    );
    $pageTitle = ($hotel ?? null) ? 'Zgłoś problem z obiektem' : 'Zgłoszenie do administratora';
    $pageText = ($hotel ?? null)
        ? 'Zgłoszenie trafi do gospodarza i administratora Nestly.'
        : 'Opisz problem z aplikacją, płatnością lub kontem – odpowie administrator Nestly.';
    $cancelUrl = ($hotel ?? null)
        ? route('hotels.show', $hotel)
        : (Route::has('manage.reports.index') ? route('manage.reports.index') : route('notifications.index'));
@endphp

<x-ui.page-title
    eyebrow="Konto"
    :title="$pageTitle"
    :text="$pageText"
>
    <x-slot:actions>
        <x-ui.button variant="ghost" href="{{ $cancelUrl }}">Anuluj</x-ui.button>
    </x-slot:actions>
</x-ui.page-title>

<x-ui.panel title="Szczegóły zgłoszenia" text="Wybierz typ i opisz sytuację możliwie dokładnie.">
    <form action="{{ route('manage.reports.store') }}" method="POST" class="form-grid">
        @csrf

        @if ($hotel ?? null)
            <input type="hidden" name="hotel_id" value="{{ $hotel->id }}">
            <div class="span-2 callout info" style="display:flex;gap:10px;align-items:flex-start;margin-bottom:4px">
                <x-ui.icon name="home" :size="18" />
                <span>
                    Zgłoszenie dotyczące obiektu
                    <strong>{{ $hotel->name }}</strong>
                    ({{ $hotel->city }}).
                </span>
            </div>
        @endif

        <x-ui.field
            label="Typ zgłoszenia"
            name="title"
            type="select"
            :options="$titleLabels"
            :value="array_key_exists((string) request('type'), $titleLabels) ? request('type') : null"
            placeholder="Wybierz…"
            required
            span2
        />

        <x-ui.field
            label="Opis problemu"
            name="reason"
            type="textarea"
            :value="request('prefill')"
            placeholder="Opisz sytuację — np. nazwa hotelu, data kontaktu, czego dotyczy problem…"
            hint="Od 10 do 3000 znaków"
            :max="3000"
            required
            span2
        />

        <div class="span-2 panel-foot" style="padding-top:8px;margin-top:4px;border-top:0;justify-content:flex-end;display:flex;gap:10px">
            <x-ui.button variant="ghost" href="{{ $cancelUrl }}">Anuluj</x-ui.button>
            <x-ui.button type="submit" icon="send">Wyślij zgłoszenie</x-ui.button>
        </div>
    </form>
</x-ui.panel>
@endsection
