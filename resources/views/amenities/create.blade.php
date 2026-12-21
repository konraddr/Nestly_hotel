@extends('layouts.host')

@section('title', 'Dodaj udogodnienie')
@section('route', 'host')

@section('panel')
    <x-ui.page-title eyebrow="Katalog udogodnień" title="Dodaj udogodnienie"
                     text="Nazwa i ikona są wspólne dla wszystkich obiektów. Cenę gospodarz ustawia przy przypisaniu do obiektu lub pokoju." />

    <x-ui.panel>
        @include('amenities._form', [
            'amenity' => null,
            'action' => route('manage.amenities.store'),
            'method' => 'POST',
            'submitLabel' => 'Dodaj udogodnienie',
        ])
    </x-ui.panel>
@endsection
