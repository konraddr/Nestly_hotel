{{--
    Starsze ekrany administratora (hotele, użytkownicy, opinie) w panelu Nestly (T86).
    Klasy formularzy i tabel dostają wygląd Nestly z resources/css/nestly/legacy.css.
--}}
@extends('layouts.host')

@section('route', 'admin')

@section('panel')
    <nav class="segmented small legacy-admin-nav" aria-label="Administracja">
        <a href="{{ route('manage.admin.index') }}">← Panel Super Admina</a>
        <a href="{{ route('manage.admin.reports.index') }}" @class(['current' => request()->routeIs('manage.admin.reports.*')])>Zgłoszenia</a>
        <a href="{{ route('manage.admin.reviews.index') }}" @class(['current' => request()->routeIs('manage.admin.reviews.*')])>Opinie</a>
        <a href="{{ route('manage.admin.index', ['tab' => 'hosts']) }}" @class(['current' => request()->routeIs('manage.admin.hotels.*')])>Gospodarze i obiekty</a>
        <a href="{{ route('manage.admin.index', ['tab' => 'users']) }}" @class(['current' => request()->routeIs('manage.admin.users.*')])>Użytkownicy</a>
    </nav>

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

        @yield('admin-content')
    </div>
@endsection
