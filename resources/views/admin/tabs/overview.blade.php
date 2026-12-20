@php
    $settings = $data['settings'];
    $money = fn ($amount) => number_format((float) $amount, 0, ',', ' ').' zł';
@endphp

<div class="stats-grid">
    <x-ui.stat icon="users" label="Użytkownicy" :value="$data['usersCount']" />
    <x-ui.stat icon="building" label="Obiekty" :value="$data['hotelsCount']"
               :hint="$data['publishedHotelsCount'].' opublikowanych · '.$data['pendingHotelsCount'].' w kolejce'" />
    <x-ui.stat icon="wallet" label="Rezerwacje w tym miesiącu" :value="$data['bookingsThisMonth']" />
    <x-ui.stat icon="flag" label="Otwarte zgłoszenia" :value="$data['openReportsCount']" />
</div>

@if (($settings['maintenance'] ?? '0') == '1')
    <div class="callout warning" style="margin-bottom:16px">
        <x-ui.icon name="alert" :size="18" />
        <span>Baner prac serwisowych jest włączony i widoczny dla wszystkich użytkowników.</span>
    </div>
@endif

<div class="admin-grid">
    <section class="panel">
        <div class="panel-head">
            <h2>Wymaga uwagi</h2>
        </div>
        <div class="attention-list">
            <a href="{{ route('manage.admin.index', ['tab' => 'moderation']) }}">
                <span class="stat-icon coral">
                    <x-ui.icon name="eye" :size="16" />
                </span>
                <span>
                    <strong>{{ $data['pendingHotelsCount'] }} {{ $data['pendingHotelsCount'] === 1 ? 'oferta czeka' : 'ofert czeka' }} na weryfikację</strong>
                    <small>{{ $data['pendingHotels']->first()?->name ?? 'Kolejka jest pusta' }}</small>
                </span>
                <x-ui.icon name="right" :size="16" />
            </a>
            <a href="{{ route('manage.admin.reports.index', ['status' => 'pending']) }}">
                <span class="stat-icon blue">
                    <x-ui.icon name="flag" :size="16" />
                </span>
                <span>
                    <strong>{{ $data['openReportsCount'] }} {{ $data['openReportsCount'] === 1 ? 'otwarte zgłoszenie' : ($data['openReportsCount'] >= 2 && $data['openReportsCount'] <= 4 ? 'otwarte zgłoszenia' : 'otwartych zgłoszeń') }}</strong>
                    <small>Problemy zgłoszone przez gości i gospodarzy</small>
                </span>
                <x-ui.icon name="right" :size="16" />
            </a>
            <a href="{{ route('manage.admin.index', ['tab' => 'moderation', 'status' => 'blocked']) }}">
                <span class="stat-icon amber">
                    <x-ui.icon name="lock" :size="16" />
                </span>
                <span>
                    <strong>{{ $data['blockedHotelsCount'] }} zablokowanych ofert</strong>
                    <small>Oferty zdjęte z katalogu</small>
                </span>
                <x-ui.icon name="right" :size="16" />
            </a>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Ostatnie zdarzenia</h2>
            <a class="text-link" href="{{ route('manage.admin.index', ['tab' => 'audit']) }}">Wszystkie</a>
        </div>
        @if ($data['events']->isEmpty())
            <x-ui.empty icon="flag" title="Brak zdarzeń" text="Nowe oferty, zgłoszenia i rezerwacje pojawią się tutaj." />
        @else
            <ul class="audit-list compact">
                @foreach ($data['events'] as $event)
                    <li>
                        <i style="--tone: {{ match ($event['tone']) {
                            'green' => '#16a34a',
                            'amber' => '#d97706',
                            'red' => '#dc2626',
                            'blue' => '#2563eb',
                            default => '#6b7280',
                        } }}"></i>
                        <span>
                            <b>{{ $event['title'] }}</b>
                            <small>{{ $event['meta'] }}</small>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Konfiguracja</h2>
            <a class="text-link" href="{{ route('manage.platform.edit') }}">Zmień</a>
        </div>
        <dl class="config-list">
            <div>
                <dt>Prowizja gospodarza</dt>
                <dd>{{ $settings['commission'] }}%</dd>
            </div>
            <div>
                <dt>Opłata serwisowa gościa</dt>
                <dd>{{ $settings['guest_fee'] }}%</dd>
            </div>
            <div>
                <dt>Minimalna cena za noc</dt>
                <dd>{{ $money($settings['min_price']) }}</dd>
            </div>
            <div>
                <dt>Moderacja nowych ofert</dt>
                <dd>{{ ($settings['review_new_listings'] ?? '0') == '1' ? 'Włączona' : 'Wyłączona' }}</dd>
            </div>
        </dl>
    </section>
</div>
