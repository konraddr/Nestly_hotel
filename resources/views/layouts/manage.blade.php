{{--
    Starsze ekrany panelu (edycja hotelu, pokoje, zdjęcia, udogodnienia).
    Wyświetlane w panelu Nestly z menu bocznym; klasy formularzy i tabel
    dostają wygląd Nestly z resources/css/nestly/legacy.css.
--}}
@extends('layouts.host')

@section('route', 'host')

@section('panel')
    <div class="legacy-panel">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <div>
                    <strong>Popraw błędy w formularzu:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('manage-content')
    </div>
@endsection
