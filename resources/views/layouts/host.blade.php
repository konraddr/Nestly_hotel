@extends('layouts.nestly')

@section('content')
    @php
        $user = auth()->user();
        $isAdmin = $user?->hasPermission(\App\Enums\UserPermission::Administrator) ?? false;
        $addPropertyUrl = Route::has('manage.wizard.step')
            ? route('manage.wizard.step', ['step' => 1])
            : (Route::has('manage.hotels.create') ? route('manage.hotels.create') : null);
    @endphp
    <div class="account">
        <nav class="account-nav mode-host" aria-label="Panel zarządzania">
            <span class="nav-mode host">
                <x-ui.icon name="home" :size="14" />
                Tryb: Zarządzaj
            </span>

            <div>
                <p>Zarządzanie</p>
                <a href="{{ route('manage.hotels.index') }}" @class(['current' => request()->routeIs('manage.hotels.index')])>
                    <x-ui.icon name="home" :size="17" />
                    <span>Moje obiekty</span>
                </a>
                @if ($user?->canCreateHotel() && $addPropertyUrl)
                    <a href="{{ $addPropertyUrl }}" @class(['current' => request()->routeIs('manage.wizard.*', 'manage.hotels.create')])>
                        <x-ui.icon name="plus" :size="17" />
                        <span>Dodaj obiekt</span>
                    </a>
                @endif
                @if (Route::has('manage.unpaid.index'))
                    <a href="{{ route('manage.unpaid.index') }}" @class(['current' => request()->routeIs('manage.unpaid.*')])>
                        <x-ui.icon name="card" :size="17" />
                        <span>Niezapłacone rezerwacje</span>
                    </a>
                @endif
                @if (Route::has('manage.analytics.index'))
                    <a href="{{ route('manage.analytics.index') }}" @class(['current' => request()->routeIs('manage.analytics.*')])>
                        <x-ui.icon name="chart" :size="17" />
                        <span>Raporty i statystyki</span>
                    </a>
                @endif
                @if (Route::has('inbox.index'))
                    <a href="{{ route('inbox.index') }}" @class(['current' => request()->routeIs('inbox.*')])>
                        <x-ui.icon name="inbox" :size="17" />
                        <span>Wiadomości od gości</span>
                    </a>
                @endif
            </div>

            @if (Route::has('manage.team.index') || ($isAdmin && (Route::has('manage.admin.index') || Route::has('manage.amenities.index'))))
            <div>
                <p>Organizacja</p>
                @if (Route::has('manage.team.index'))
                    <a href="{{ route('manage.team.index') }}" @class(['current' => request()->routeIs('manage.team.*', 'manage.staff.*')])>
                        <x-ui.icon name="users" :size="17" />
                        <span>Zespół i role</span>
                    </a>
                @endif
                @if ($isAdmin && Route::has('manage.admin.index'))
                    <a href="{{ route('manage.admin.index') }}" @class(['current' => request()->routeIs('manage.admin.*')])>
                        <x-ui.icon name="shield" :size="17" />
                        <span>Panel Super Admina</span>
                    </a>
                @endif
                @if ($isAdmin && Route::has('manage.amenities.index'))
                    <a href="{{ route('manage.amenities.index') }}" @class(['current' => request()->routeIs('manage.amenities.*')])>
                        <x-ui.icon name="sparkles" :size="17" />
                        <span>Udogodnienia</span>
                    </a>
                @endif
                @if ($isAdmin && Route::has('manage.platform.edit'))
                    <a href="{{ route('manage.platform.edit') }}" @class(['current' => request()->routeIs('manage.platform.*')])>
                        <x-ui.icon name="settings" :size="17" />
                        <span>Ustawienia platformy</span>
                    </a>
                @endif
            </div>
            @endif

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
        </nav>
        <div class="account-content">
            @yield('panel')
        </div>
    </div>
@endsection
