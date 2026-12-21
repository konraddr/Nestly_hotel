{{-- Nagłówek Nestly – przepisany z design/makieta/src/components/Header.tsx (T40) --}}
@props(['mode' => 'guest'])
@php
    $user = auth()->user();
    $hasHosting = $user?->canAccessHotelPanel() ?? false;
    $isAdmin = $user?->hasPermission(\App\Enums\UserPermission::Administrator) ?? false;
    $inboxUrl = Route::has('inbox.index') ? route('inbox.index') : route('notifications.index');
    $becomeHostUrl = Route::has('become-host') ? route('become-host') : route('register');
    $addPropertyUrl = Route::has('manage.wizard.step') ? route('manage.wizard.step', ['step' => 1]) : route('manage.hotels.create');
    $initials = $user
        ? mb_strtoupper(mb_substr($user->name, 0, 1).mb_substr($user->last_name ?: mb_substr($user->name, 1), 0, 1))
        : '';
    $displayName = $user ? trim($user->name.' '.$user->last_name) : '';

    $guestMenu = array_values(array_filter([
        ['label' => 'Odkrywaj noclegi', 'icon' => 'compass', 'url' => route('hotels.index'), 'active' => request()->routeIs('hotels.*')],
        ['label' => 'Moje rezerwacje', 'icon' => 'suitcase', 'url' => route('bookings.index'), 'active' => request()->routeIs('bookings.*')],
        ['label' => 'Wiadomości', 'icon' => 'inbox', 'url' => $inboxUrl, 'active' => request()->routeIs('inbox.*')],
        ['label' => 'Ustawienia konta', 'icon' => 'settings', 'url' => route('profile.edit'), 'active' => request()->routeIs('profile.*')],
        Route::has('manage.reports.index') ? ['label' => 'Pomoc i zgłoszenia', 'icon' => 'flag', 'url' => route('manage.reports.index'), 'active' => request()->routeIs('manage.reports.index', 'manage.reports.create')] : null,
    ]));
    $hostMenu = array_values(array_filter([
        ['label' => 'Moje obiekty', 'icon' => 'home', 'url' => route('manage.hotels.index'), 'active' => request()->routeIs('manage.hotels.index')],
        $user?->canCreateHotel() ? ['label' => 'Dodaj obiekt', 'icon' => 'plus', 'url' => $addPropertyUrl, 'active' => request()->routeIs('manage.wizard.*', 'manage.hotels.create')] : null,
        ['label' => 'Wiadomości od gości', 'icon' => 'inbox', 'url' => $inboxUrl, 'active' => request()->routeIs('inbox.*')],
        Route::has('manage.analytics.index') ? ['label' => 'Raporty i statystyki', 'icon' => 'chart', 'url' => route('manage.analytics.index'), 'active' => request()->routeIs('manage.analytics.*')] : null,
        Route::has('manage.unpaid.index') ? ['label' => 'Niezapłacone rezerwacje', 'icon' => 'card', 'url' => route('manage.unpaid.index'), 'active' => request()->routeIs('manage.unpaid.*')] : null,
        Route::has('manage.team.index') ? ['label' => 'Zespół i role', 'icon' => 'users', 'url' => route('manage.team.index'), 'active' => request()->routeIs('manage.team.*')] : null,
        $isAdmin ? ['label' => 'Panel Super Admina', 'icon' => 'shield', 'url' => route('manage.admin.index'), 'active' => request()->routeIs('manage.admin.*')] : null,
        ['label' => 'Ustawienia konta', 'icon' => 'settings', 'url' => route('profile.edit'), 'active' => request()->routeIs('profile.*')],
        Route::has('manage.reports.index') ? ['label' => 'Pomoc i zgłoszenia', 'icon' => 'flag', 'url' => route('manage.reports.index'), 'active' => request()->routeIs('manage.reports.index', 'manage.reports.create')] : null,
    ]));
    $menu = $mode === 'host' ? $hostMenu : $guestMenu;
@endphp

<header class="header">
    <a href="{{ route('hotels.index') }}" class="logo" aria-label="Nestly – strona główna">
        <span><x-ui.icon name="logo" :size="19" /></span>
        nestly
    </a>

    @if ($hasHosting)
        <div class="mode-toggle" role="tablist" aria-label="Tryb konta">
            <span class="toggle-thumb {{ $mode }}"></span>
            <button type="button" onclick="window.location='{{ route('hotels.index') }}'" role="tab" aria-selected="{{ $mode === 'guest' ? 'true' : 'false' }}" class="{{ $mode === 'guest' ? 'active' : '' }}">
                <x-ui.icon name="suitcase" :size="15" />
                Podróżuj <small>(Gość)</small>
            </button>
            <button type="button" onclick="window.location='{{ route('manage.hotels.index') }}'" role="tab" aria-selected="{{ $mode === 'host' ? 'true' : 'false' }}" class="{{ $mode === 'host' ? 'active' : '' }}">
                <x-ui.icon name="home" :size="15" />
                Zarządzaj <small>(Gospodarz)</small>
            </button>
        </div>
    @else
        <span></span>
    @endif

    <div class="header-actions">
        @guest
            <a href="{{ route('login') }}" class="ghost-button">Zaloguj się</a>
            @if (Route::has('register'))
                <a href="{{ route('register') }}" class="primary-button">Zarejestruj się</a>
            @endif
        @else
            @if (! $hasHosting)
                <a href="{{ $becomeHostUrl }}" class="host-cta">
                    <x-ui.icon name="home" :size="16" />
                    <span>Zostań gospodarzem</span>
                </a>
            @endif

            @if ($mode === 'host' && $user->canCreateHotel())
                <a href="{{ $addPropertyUrl }}" class="host-cta">
                    <x-ui.icon name="plus" :size="16" />
                    <span>Dodaj obiekt</span>
                </a>
            @endif

            <a href="{{ $inboxUrl }}" class="icon-button {{ request()->routeIs('inbox.*') ? 'current' : '' }}" aria-label="Wiadomości">
                <x-ui.icon name="chat" :size="20" />
            </a>

            <x-nestly.notifications-bell />

            <div class="dropdown-anchor" data-dropdown>
                <button type="button" class="avatar-button" data-dropdown-toggle aria-haspopup="menu">
                    <span class="avatar">{{ $initials }}</span>
                    <x-ui.icon name="chevron" :size="14" />
                </button>

                <div class="dropdown profile-menu" role="menu" data-dropdown-menu hidden>
                    <div class="profile-head">
                        <span class="avatar large">{{ $initials }}</span>
                        <div>
                            <strong>{{ $displayName }}</strong>
                            <small>
                                @if ($mode === 'guest')
                                    {{ $hasHosting ? 'Podróżny · gospodarz Nestly' : 'Podróżny · konto gościa' }}
                                @else
                                    {{ $user->permission->label() }}
                                @endif
                            </small>
                        </div>
                        <span class="verified-dot" title="Konto zweryfikowane">
                            <x-ui.icon name="shield" :size="13" />
                        </span>
                    </div>

                    <div class="menu-items">
                        @foreach ($menu as $item)
                            <button type="button" onclick="window.location='{{ $item['url'] }}'" role="menuitem" class="{{ $item['active'] ? 'current' : '' }}">
                                <span class="menu-icon"><x-ui.icon :name="$item['icon']" :size="17" /></span>
                                <span>{{ $item['label'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($hasHosting)
                        <a href="{{ $mode === 'host' ? route('hotels.index') : route('manage.hotels.index') }}" class="mode-switch-item">
                            <x-ui.icon :name="$mode === 'host' ? 'suitcase' : 'home'" :size="16" />
                            <span>
                                <strong>{{ $mode === 'host' ? 'Przełącz na podróżowanie' : 'Przełącz na zarządzanie' }}</strong>
                                <small>{{ $mode === 'host' ? 'Szukaj noclegów i rezerwuj' : 'Obiekty, rezerwacje, zespół' }}</small>
                            </span>
                        </a>
                    @else
                        <a href="{{ $becomeHostUrl }}" class="mode-switch-item become">
                            <x-ui.icon name="home" :size="16" />
                            <span>
                                <strong>Zostań gospodarzem</strong>
                                <small>Dodaj hotel, dom, apartament lub pokój</small>
                            </span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout">
                            <x-ui.icon name="logout" :size="16" />
                            Wyloguj się
                        </button>
                    </form>
                </div>
            </div>
        @endguest
    </div>
</header>
