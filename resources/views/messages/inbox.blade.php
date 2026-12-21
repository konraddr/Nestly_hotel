@extends('layouts.account')

@section('title', 'Wiadomości')
@section('route', 'inbox')

@section('panel')
@php
    $activeConversation = null;
    if ($activeHotel) {
        $matchPeerId = $activePeerId ?: $defaultReceiverId;
        $activeConversation = $conversations->first(function (array $c) use ($activeHotel, $matchPeerId, $isHostInbox) {
            if ((int) $c['hotel_id'] !== (int) $activeHotel->id) {
                return false;
            }
            if (! $isHostInbox) {
                return true;
            }

            return (int) ($c['peer_id'] ?? 0) === (int) $matchPeerId;
        }) ?? $conversations->first(fn (array $c) => (int) $c['hotel_id'] === (int) $activeHotel->id);
    }

    $threadTitle = $activeConversation['title']
        ?? ($activeHotel->name ?? 'Rozmowa');
    $threadSubtitle = $activeConversation['subtitle']
        ?? ($activeHotel ? (($isHostInbox ? 'Gość' : 'Gospodarz').' · '.$activeHotel->name) : '');
    $threadInitials = $activeConversation['initials']
        ?? mb_strtoupper(mb_substr($threadTitle, 0, 2));
    $hotelPhoto = $activeHotel?->photos?->first();
@endphp

<div class="inbox {{ $activeHotel ? 'has-thread' : '' }}" id="inbox-root">
    <section class="conversation-list">
        <div class="inbox-head">
            <h1>Wiadomości</h1>
            <label class="inbox-search">
                <x-ui.icon name="search" :size="16" />
                <input type="search" id="inbox-filter" placeholder="Szukaj rozmów" autocomplete="off">
            </label>
            <div class="segmented small">
                <button type="button" class="current" data-inbox-filter="all">Wszystkie</button>
                <button type="button" data-inbox-filter="unread">Nieprzeczytane</button>
                <button type="button" data-inbox-filter="role">
                    {{ $isHostInbox ? 'Goście' : 'Gospodarze' }}
                </button>
            </div>
        </div>

        <div class="conversations" id="inbox-conversations">
            @forelse ($conversations as $conversation)
                <a
                    href="{{ $conversation['url'] }}"
                    class="conversation {{ ($activeConversation['key'] ?? null) === $conversation['key'] ? 'current' : '' }} {{ $conversation['unread'] > 0 ? 'unread' : '' }}"
                    data-inbox-item
                    data-unread="{{ $conversation['unread'] > 0 ? '1' : '0' }}"
                    data-role="{{ $conversation['role_label'] }}"
                    data-search="{{ Str::lower($conversation['title'].' '.$conversation['preview'].' '.$conversation['subtitle']) }}"
                >
                    <span class="avatar">{{ $conversation['initials'] }}</span>
                    <span class="conversation-text">
                        <span>
                            <strong>{{ $conversation['title'] }}</strong>
                            <small>{{ $conversation['last_at']?->format('d.m H:i') ?? 'Nowa' }}</small>
                        </span>
                        <span class="role">{{ $conversation['subtitle'] }}</span>
                        <span class="preview">
                            @if ($conversation['last_from_me'])
                                Ty:
                            @endif
                            {{ \Illuminate\Support\Str::limit($conversation['preview'], 70) }}
                        </span>
                    </span>
                    @if ($conversation['unread'] > 0)
                        <b>{{ $conversation['unread'] }}</b>
                    @endif
                </a>
            @empty
                <p class="panel-empty">Brak rozmów</p>
            @endforelse
        </div>
    </section>

    <section class="thread">
        @unless ($activeHotel)
            <x-ui.empty
                icon="chat"
                title="Wybierz rozmowę"
                text="Wszystkie wiadomości z gośćmi i gospodarzami Nestly w jednym miejscu."
            />
        @else
            <div class="thread-head">
                <a href="{{ route('inbox.index') }}" class="icon-only mobile-back" aria-label="Wróć do listy">
                    <x-ui.icon name="left" :size="18" />
                </a>
                <span class="avatar">{{ $threadInitials }}</span>
                <div>
                    <strong>{{ $threadTitle }}</strong>
                    <small>
                        <i class="online"></i>
                        {{ $threadSubtitle }}
                    </small>
                </div>
                <a href="{{ route('hotels.show', $activeHotel) }}" class="ghost-button small">
                    <x-ui.icon name="eye" :size="15" />
                    Oferta
                </a>
            </div>

            <div class="thread-context">
                @if ($hotelPhoto)
                    <img src="{{ route('photos.show', $hotelPhoto) }}" alt="">
                @else
                    <span class="avatar">{{ mb_strtoupper(mb_substr($activeHotel->name, 0, 2)) }}</span>
                @endif
                <div>
                    <strong>{{ $activeHotel->name }}</strong>
                    <small>{{ $activeHotel->city }}{{ $activeHotel->address ? ' · '.$activeHotel->address : '' }}</small>
                </div>
            </div>

            <div id="hotel-chat"
                 data-poll-url="{{ route('manage.hotels.messages.index', $activeHotel) }}"
                 data-store-url="{{ route('manage.hotels.messages.store', $activeHotel) }}"
                 data-poll-interval="60000">
                <div id="chat-messages" class="messages">
                    <p class="panel-empty" id="chat-loading">Ładowanie wiadomości…</p>
                </div>

                @php
                    $quickReplies = ($isHostInbox ?? false)
                        ? ['Dzień dobry! Dziękujemy za wiadomość.', 'Zameldowanie od 15:00, wymeldowanie do 11:00.', 'Parking jest bezpłatny dla gości.']
                        : ['Dzień dobry!', 'Czy możliwe jest wcześniejsze zameldowanie?', 'Czy jest parking dla gości?', 'Dziękuję za informację!'];
                @endphp
                <div class="quick-replies" aria-label="Szybkie odpowiedzi">
                    @foreach ($quickReplies as $reply)
                        <button type="button" data-quick-reply="{{ $reply }}">{{ $reply }}</button>
                    @endforeach
                </div>

                <form id="chat-form" class="composer">
                    @if ($receivers->count() > 1 && ! $activePeerId)
                        <label class="field composer-receiver">
                            <span class="visually-hidden">Odbiorca</span>
                            <select name="receiver_id" id="receiver_id" required>
                                @foreach ($receivers as $receiver)
                                    <option value="{{ $receiver->id }}" @selected($receiver->id === $defaultReceiverId)>
                                        {{ $receiver->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <input type="hidden" name="receiver_id" id="receiver_id" value="{{ $defaultReceiverId }}">
                    @endif

                    <div class="composer-input">
                        <textarea
                            name="content"
                            id="content"
                            rows="1"
                            maxlength="2000"
                            placeholder="Napisz wiadomość… (Enter – wyślij, Shift+Enter – nowa linia)"
                            aria-describedby="chat-counter"
                            required
                        ></textarea>
                        <small class="char-counter" id="chat-counter" aria-live="polite">0 / 2000</small>
                    </div>
                    <button type="submit" class="primary-button" id="chat-submit" aria-label="Wyślij" disabled>
                        <x-ui.icon name="send" :size="16" />
                    </button>
                </form>
                <div id="chat-error" class="chat-error" role="alert" hidden></div>
            </div>
        @endunless
    </section>
</div>
@endsection

@push('styles')
<style>
    .account { max-width: 1440px; }
    .visually-hidden {
        position: absolute !important;
        width: 1px; height: 1px;
        padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0,0,0,0);
        white-space: nowrap; border: 0;
    }
</style>
@endpush

@push('scripts')
    <script src="{{ asset('js/hotel-chat-polling.js') }}" defer></script>
    <script>
        (function () {
            const filterInput = document.getElementById('inbox-filter');
            const items = Array.from(document.querySelectorAll('[data-inbox-item]'));
            const buttons = Array.from(document.querySelectorAll('[data-inbox-filter]'));
            let mode = 'all';

            function applyFilter() {
                const q = (filterInput?.value || '').trim().toLowerCase();
                items.forEach((item) => {
                    const unread = item.dataset.unread === '1';
                    const role = item.dataset.role || '';
                    const hay = item.dataset.search || '';
                    let visible = !q || hay.includes(q);
                    if (mode === 'unread') visible = visible && unread;
                    if (mode === 'role') {
                        visible = visible && (role === 'Gość' || role === 'Gospodarz');
                    }
                    item.hidden = !visible;
                });
            }

            filterInput?.addEventListener('input', applyFilter);
            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    mode = btn.dataset.inboxFilter;
                    buttons.forEach((b) => b.classList.toggle('current', b === btn));
                    applyFilter();
                });
            });
        })();
    </script>
@endpush
