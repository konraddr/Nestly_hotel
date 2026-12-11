@auth
    @php
        $unread = auth()->user()->unreadNotifications()->count();
        $recentNotifications = auth()->user()->notifications()->latest()->take(5)->get();

        $notificationMeta = function ($notification): array {
            $type = class_basename((string) $notification->type);

            return match (true) {
                str_contains($type, 'Booking') => ['icon' => 'calendar', 'tone' => 'green'],
                str_contains($type, 'Message') => ['icon' => 'chat', 'tone' => 'blue'],
                str_contains($type, 'Report') => ['icon' => 'flag', 'tone' => 'amber'],
                default => ['icon' => 'bell', 'tone' => 'coral'],
            };
        };
    @endphp

    <div class="dropdown-anchor" data-dropdown>
        <button
            type="button"
            class="icon-button"
            data-dropdown-toggle
            aria-label="Powiadomienia"
            aria-haspopup="menu"
        >
            <x-ui.icon name="bell" :size="20" />
            <b id="notifications-badge" @class(['d-none' => $unread === 0])>{{ $unread }}</b>
        </button>

        <div class="dropdown notifications-menu" role="menu" data-dropdown-menu hidden>
            <div class="dropdown-head">
                <strong>Powiadomienia</strong>
                @if ($unread > 0)
                    <form action="{{ route('notifications.read-all') }}" method="POST">
                        @csrf
                        <button type="submit">Oznacz wszystkie jako przeczytane</button>
                    </form>
                @endif
            </div>

            <div class="notification-list">
                @forelse ($recentNotifications as $notification)
                    @php
                        $meta = $notificationMeta($notification);
                        $title = $notification->data['title'] ?? 'Powiadomienie';
                        $text = $notification->data['message'] ?? '';
                        $isUnread = $notification->read_at === null;
                        $url = $notification->data['url'] ?? route('notifications.index');
                    @endphp

                    @if ($isUnread)
                        <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="notification unread">
                                <span class="notification-icon {{ $meta['tone'] }}">
                                    <x-ui.icon :name="$meta['icon']" :size="16" />
                                </span>
                                <span>
                                    <strong>{{ $title }}</strong>
                                    @if ($text !== '')
                                        <small>{{ $text }}</small>
                                    @endif
                                    <em>{{ $notification->created_at->diffForHumans() }}</em>
                                </span>
                            </button>
                        </form>
                    @else
                        <a href="{{ $url }}" class="notification">
                            <span class="notification-icon {{ $meta['tone'] }}">
                                <x-ui.icon :name="$meta['icon']" :size="16" />
                            </span>
                            <span>
                                <strong>{{ $title }}</strong>
                                @if ($text !== '')
                                    <small>{{ $text }}</small>
                                @endif
                                <em>{{ $notification->created_at->diffForHumans() }}</em>
                            </span>
                        </a>
                    @endif
                @empty
                    <p class="dropdown-empty">Brak powiadomień</p>
                @endforelse
            </div>

            <a href="{{ route('notifications.index') }}" class="dropdown-foot" style="display:grid;place-items:center;text-decoration:none">
                Zobacz wszystkie
            </a>
        </div>
    </div>
@endauth
