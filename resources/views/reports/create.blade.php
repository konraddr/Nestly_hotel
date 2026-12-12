@extends('layouts.account')

@section('title', 'Nowe zgłoszenie')
@section('route', 'reports')

@section('panel')
@php
    $titleLabels = [
        'hotel_nie_odpowiada' => 'Hotel nie odpowiada',
        'toksyczny_komentarz' => 'Toksyczny komentarz',
        'inne' => 'Inne',
    ];
    $cancelUrl = ($hotel ?? null)
        ? route('hotels.show', $hotel)
        : route('notifications.index');
@endphp

<x-ui.page-title
    eyebrow="Konto"
    title="Nowe zgłoszenie"
    text="Opisz problem — wsparcie Nestly zajmie się sprawą."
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
            hint="Minimum 10 znaków"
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
