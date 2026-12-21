@extends('layouts.host')

@section('title', 'Edytuj udogodnienie')
@section('route', 'host')

@section('panel')
    <x-ui.page-title eyebrow="Katalog udogodnień" :title="'Edytuj: '.$amenity->name"
                     text="Zmiana nazwy lub ikony od razu widać we wszystkich obiektach, które mają to udogodnienie." />

    <x-ui.panel>
        @include('amenities._form', [
            'amenity' => $amenity,
            'action' => route('manage.amenities.update', $amenity),
            'method' => 'PUT',
            'submitLabel' => 'Zapisz zmiany',
        ])
    </x-ui.panel>
@endsection
