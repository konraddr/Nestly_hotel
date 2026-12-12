@extends('layouts.account')

@section('title', 'Czat — '.$hotel->name)
@section('route', 'inbox')

@section('panel')
@php
    $peer = $receivers->firstWhere('id', $defaultReceiverId);
    $title = $peer
        ? trim($peer->name.' '.($peer->last_name ?? ''))
        : $hotel->name;
    $initialSource = $peer
        ? trim($peer->name.' '.($peer->last_name ?? ''))
        : $hotel->name;
    $parts = preg_split('/\s+/', $initialSource) ?: [];
    $initials = mb_strtoupper(
        mb_substr($parts[0] ?? '?', 0, 1).
        mb_substr($parts[1] ?? ($parts[0] ?? '?'), 0, 1)
    );
    $hotelPhoto = $hotel->relationLoaded('photos')
        ? $hotel->photos->first()
        : $hotel->photos()->orderBy('order')->first();
@endphp

<div class="inbox has-thread">
    <section class="conversation-list">
        <div class="inbox-head">
            <h1>Wiadomości</h1>
            <p class="muted" style="margin:0;font-size:13px">
                Otworzono czat hotelu. Pełna lista rozmów jest w skrzynce.
            </p>
            <a href="{{ route('inbox.index') }}" class="primary-button small" style="align-self:flex-start">
                <x-ui.icon name="inbox" :size="14" />
                Przejdź do skrzynki
            </a>
        </div>
        <div class="conversations">
            <a href="{{ route('inbox.show', $hotel) }}" class="conversation current">
                <span class="avatar">{{ $initials }}</span>
                <span class="conversation-text">
                    <span>
                        <strong>{{ $title }}</strong>
                        <small>teraz</small>
                    </span>
                    <span class="role">{{ $hotel->name }}</span>
                    <span class="preview">Aktywna rozmowa</span>
                </span>
            </a>
        </div>
    </section>

    <section class="thread">
        <div class="thread-head">
            <a href="{{ route('inbox.index') }}" class="icon-only mobile-back" aria-label="Wróć do listy">
                <x-ui.icon name="left" :size="18" />
            </a>
            <span class="avatar">{{ $initials }}</span>
            <div>
                <strong>{{ $title }}</strong>
                <small>
                    <i class="online"></i>
                    {{ $hotel->name }} · {{ $hotel->city }}
                </small>
            </div>
            <a href="{{ route('hotels.show', $hotel) }}" class="ghost-button small">
                <x-ui.icon name="eye" :size="15" />
                Oferta
            </a>
        </div>

        <div class="thread-context">
            @if ($hotelPhoto)
                <img src="{{ route('photos.show', $hotelPhoto) }}" alt="">
            @else
                <span class="avatar">{{ mb_strtoupper(mb_substr($hotel->name, 0, 2)) }}</span>
            @endif
            <div>
                <strong>{{ $hotel->name }}</strong>
                <small>{{ $hotel->city }}</small>
            </div>
        </div>

        <div id="hotel-chat"
             data-poll-url="{{ route('manage.hotels.messages.index', $hotel) }}"
             data-store-url="{{ route('manage.hotels.messages.store', $hotel) }}"
             data-poll-interval="60000">
            <div id="chat-messages" class="messages">
                <p class="panel-empty" id="chat-loading">Ładowanie wiadomości…</p>
            </div>

            <form id="chat-form" class="composer">
                @if ($receivers->count() > 1)
                    <label class="field" style="flex:0 0 160px;margin:0">
                        <span class="visually-hidden">Odbiorca</span>
                        <select name="receiver_id" id="receiver_id" required>
                            @foreach ($receivers as $receiver)
                                <option value="{{ $receiver->id }}" @selected($receiver->id === $defaultReceiverId)>
                                    {{ $receiver->name }}
                                    @if ($receiver->id === auth()->id())
                                        (ja)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                @else
                    <input type="hidden" name="receiver_id" id="receiver_id" value="{{ $defaultReceiverId }}">
                @endif

                <textarea
                    name="content"
                    id="content"
                    rows="1"
                    maxlength="2000"
                    placeholder="Napisz wiadomość…"
                    required
                ></textarea>
                <button type="submit" class="primary-button" id="chat-submit" aria-label="Wyślij">
                    <x-ui.icon name="send" :size="16" />
                </button>
            </form>
            <div id="chat-error" class="alert alert-danger d-none" role="alert" style="margin:0 18px 14px"></div>
        </div>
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
    #chat-messages .mb-3 {
        display: flex;
        margin-bottom: 0 !important;
    }
    #chat-messages .text-end { justify-content: flex-end; }
    #chat-messages .text-start { justify-content: flex-start; }
    #chat-messages .d-inline-block {
        max-width: min(520px, 76%);
        padding: 11px 14px;
        border-radius: 18px 18px 18px 6px;
        background: #f3f4f6;
        border: 0 !important;
        text-align: left;
    }
    #chat-messages .bg-primary {
        border-radius: 18px 18px 6px 18px !important;
        background: var(--ink) !important;
        color: #fff !important;
    }
    #chat-messages .bg-primary .small,
    #chat-messages .bg-primary .text-white-50 { color: rgba(255,255,255,.6) !important; }
    #chat-messages .bg-light { background: #f3f4f6 !important; }
    #chat-messages .panel-empty,
    #chat-messages .text-muted { margin: auto; }
</style>
@endpush

@push('scripts')
    <script src="{{ asset('js/hotel-chat-polling.js') }}" defer></script>
@endpush
