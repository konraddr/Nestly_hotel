<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
    <title>@hasSection('title') @yield('title') · Nestly @else Nestly @endif</title>
    {{-- T88: ikona karty przeglądarki = logo Nestly --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('favicon.png') }}?v=2">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <meta name="theme-color" content="#ff5a5f">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/nestly.js'])
    @stack('styles')
</head>
<body>
    @php($nestlyMode = request()->routeIs('manage.*') ? 'host' : 'guest')
    <div class="app route-@yield('route', 'explore') mode-{{ $nestlyMode }}">
        @if (\App\Models\Setting::get('maintenance') == '1')
            <div class="top-banner maintenance" role="status">
                <x-ui.icon name="info" :size="16" />
                <span>{{ \App\Models\Setting::get('maintenance_text') }}</span>
            </div>
        @endif
        <x-nestly.header :mode="$nestlyMode" />
        <x-ui.flash />
        @yield('content')
    </div>
    @stack('scripts')
</body>
</html>
