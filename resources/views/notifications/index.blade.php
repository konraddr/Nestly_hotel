@extends('layouts.account')

@section('title', 'Powiadomienia')
@section('route', 'inbox')

@section('panel')
@php
    $notificationMeta = function ($notification): array {
        $type = class_basename((string) $notification->type);

        return match (true) {
            str_contains($type, 'Booking') => ['icon' => 'calendar', 'tone' => 'green'],
            str_contains($type, 'Message') => ['icon' => 'chat', 'tone' => 'blue'],
            str_contains($type, 'Report') => ['icon' => 'flag', 'tone' => 'amber'],
            default => ['icon' => 'bell', 'tone' => 'coral'],
        };
    };

    $hasUnread = $notifications->contains(fn ($notification) => $notification->read_at === null);
@endphp

    <x-ui.page-title
        eyebrow="Konto"
        title="Powiadomienia"
        text="Rezerwacje, wiadomości i alerty związane z Twoim kontem Nestly."
    >
        <x-slot:actions>
            @if ($hasUnread)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <x-ui.button type="submit" variant="ghost" icon="check">
                        Oznacz wszystkie jako przeczytane
                    </x-ui.button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-title>

    @if (filled(config('webpush.vapid.public_key')))
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>Powiadomienia push</h2>
                    <p class="muted" id="web-push-status">
                        Otrzymuj alerty o rezerwacjach i wiadomościach na pulpicie, nawet gdy karta jest w tle.
                    </p>
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px">
                <button type="button" class="primary-button small" id="enable-web-push">
                    <x-ui.icon name="zap" :size="14" />
                    Włącz powiadomienia push
                </button>
                <button type="button" class="ghost-button small d-none" id="disable-web-push">
                    Wyłącz powiadomienia push
                </button>
            </div>
        </section>
    @endif

    <section class="panel">
        <div class="panel-head">
            <h2>Lista powiadomień</h2>
        </div>

        @forelse ($notifications as $notification)
            @php
                $meta = $notificationMeta($notification);
                $title = $notification->data['title'] ?? 'Powiadomienie';
                $text = $notification->data['message'] ?? '';
                $isUnread = $notification->read_at === null;
                $url = $notification->data['url'] ?? null;
                $actionLabel = $notification->data['action_label'] ?? ($isUnread ? 'Przejdź do szczegółów' : 'Zobacz szczegóły');
            @endphp

            <article class="notification {{ $isUnread ? 'unread' : '' }}" style="width:auto;margin-bottom:8px">
                <span class="notification-icon {{ $meta['tone'] }}">
                    <x-ui.icon :name="$meta['icon']" :size="16" />
                </span>
                <span style="flex:1;min-width:0">
                    <strong>{{ $title }}</strong>
                    @if ($text !== '')
                        <small>{{ $text }}</small>
                    @endif
                    <em>{{ $notification->created_at->diffForHumans() }}</em>

                    @if (filled($url))
                        <span style="margin-top:10px;display:flex;flex-wrap:wrap;gap:8px">
                            @if ($isUnread)
                                <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="primary-button small">{{ $actionLabel }}</button>
                                </form>
                            @else
                                <a href="{{ $url }}" class="ghost-button small">{{ $actionLabel }}</a>
                            @endif
                        </span>
                    @endif
                </span>
            </article>
        @empty
            <x-ui.empty icon="bell" title="Brak powiadomień" text="Gdy coś się wydarzy, zobaczysz to tutaj." />
        @endforelse

        @if ($notifications->hasPages())
            <div style="margin-top:20px">
                {{ $notifications->links('vendor.pagination.nestly') }}
            </div>
        @endif
    </section>
@endsection
