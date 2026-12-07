{{-- ZAŚLEPKA – prawdziwy dzwonek z listą robi Szymon (T61) --}}
@auth
    <a href="{{ route('notifications.index') }}" class="icon-button" aria-label="Powiadomienia">
        <x-ui.icon name="bell" :size="20" />
        @php($unread = auth()->user()->unreadNotifications()->count())
        <span id="notifications-badge" class="@if ($unread === 0) d-none @endif">{{ $unread }}</span>
    </a>
@endauth
