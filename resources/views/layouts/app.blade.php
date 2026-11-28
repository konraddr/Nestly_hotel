<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @auth
        @if (filled(config('webpush.vapid.public_key')))
            <meta name="webpush-config"
                  data-vapid-public-key="{{ config('webpush.vapid.public_key') }}"
                  data-subscribe-url="{{ route('push-subscriptions.store') }}"
                  data-unsubscribe-url="{{ route('push-subscriptions.destroy') }}">
        @endif
        <meta name="notification-badge-config"
              data-poll-url="{{ url('/api/notifications/unread-count') }}"
              data-poll-interval="10000">
    @endauth

    <title>@yield('title', config('app.name', 'Nestly'))</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div id="app">
        <nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-bold text-white" href="{{ route('hotels.index') }}">
                    Nestly
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="{{ route('hotels.index') }}">Katalog hoteli</a>
                        </li>
                        @auth
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('bookings.index') }}">Moje rezerwacje</a>
                            </li>
                            @if (Auth::user()->canAccessHotelPanel())
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('manage.hotels.index') }}">Panel hoteli</a>
                                </li>
                            @endif
                            @if (Auth::user()->hasPermission(\App\Enums\UserPermission::Administrator))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('manage.admin.index') }}">Panel administratora</a>
                                </li>
                            @endif
                        @endauth
                    </ul>

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item">
                                <a class="nav-link position-relative" href="{{ route('notifications.index') }}">
                                    Powiadomienia
                                    @php($unreadNotifications = Auth::user()->unreadNotifications()->count())
                                    <span id="notifications-badge"
                                          class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger @if ($unreadNotifications === 0) d-none @endif">
                                        {{ $unreadNotifications }}
                                    </span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('profile.edit') }}">
                                    {{ Auth::user()->name }}
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('logout') }}"
                                   onclick="event.preventDefault();
                                                 document.getElementById('logout-form').submit();">
                                    {{ __('Logout') }}
                                </a>
                            </li>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="py-4">
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
