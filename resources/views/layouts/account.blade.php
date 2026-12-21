@extends('layouts.nestly')

@section('content')
    @php
        $user = auth()->user();
        $canHost = $user?->canAccessHotelPanel() ?? false;
        $unread = $user ? $user->unreadNotifications()->count() : 0;
    @endphp
    <div class="account">
        <nav class="account-nav mode-guest" aria-label="Panel podróżnego">
            <span class="nav-mode guest">
                <x-ui.icon name="suitcase" :size="14" />
                Tryb: Podróżuj
            </span>

            <div>
                <p>Podróże</p>
                <a href="{{ route('hotels.index') }}" @class(['current' => request()->routeIs('hotels.index', 'hotels.show')])>
                    <x-ui.icon name="compass" :size="17" />
                    <span>Odkrywaj noclegi</span>
                </a>
                <a href="{{ route('bookings.index') }}" @class(['current' => request()->routeIs('bookings.*')])>
                    <x-ui.icon name="suitcase" :size="17" />
                    <span>Moje rezerwacje</span>
                </a>
                @if (Route::has('inbox.index'))
                    <a href="{{ route('inbox.index') }}" @class(['current' => request()->routeIs('inbox.*')])>
                        <x-ui.icon name="inbox" :size="17" />
                        <span>Wiadomości</span>
                    </a>
                @endif
                <a href="{{ route('notifications.index') }}" @class(['current' => request()->routeIs('notifications.*')])>
                    <x-ui.icon name="bell" :size="17" />
                    <span>Powiadomienia</span>
                    @if ($unread > 0)
                        <b>{{ $unread }}</b>
                    @endif
                </a>
            </div>

            <div>
                <p>Konto</p>
                <a href="{{ route('profile.edit') }}" @class(['current' => request()->routeIs('profile.*')])>
                    <x-ui.icon name="settings" :size="17" />
                    <span>Ustawienia konta</span>
                </a>
                @if (Route::has('manage.reports.index'))
                    <a href="{{ route('manage.reports.index') }}" @class(['current' => request()->routeIs('manage.reports.index', 'manage.reports.create', 'manage.reports.show')])>
                        <x-ui.icon name="flag" :size="17" />
                        <span>Pomoc i zgłoszenia</span>
                    </a>
                @endif
            </div>

            @if (! $canHost && Route::has('become-host'))
                <a href="{{ route('become-host') }}" class="nav-cta">
                    <x-ui.icon name="home" :size="18" />
                    <span>
                        <strong>Zostań gospodarzem</strong>
                        <small>Wynajmij dom, apartament lub hotel</small>
                    </span>
                </a>
            @endif
        </nav>
        <div class="account-content">
            @yield('panel')
        </div>
    </div>
@endsection
