@php
    $settings = $data['settings'];
    $money = fn ($amount) => number_format((float) $amount, 0, ',', ' ').' zł';
    $offersLabel = $data['pendingHotelsCount'] === 1 ? 'oferta czeka' : 'ofert czeka';
    $accountsLabel = $data['unverifiedUsersCount'] === 1 ? 'konto bez weryfikacji' : 'kont bez weryfikacji';
    $reportsLabel = match (true) {
        $data['openReportsCount'] === 1 => 'nowe zgłoszenie',
        $data['openReportsCount'] >= 2 && $data['openReportsCount'] <= 4 => 'nowe zgłoszenia',
        default => 'nowych zgłoszeń',
    };
    $invitesLabel = $data['pendingInvitesCount'] === 1 ? 'zaproszenie bez odpowiedzi' : 'zaproszeń bez odpowiedzi';
@endphp

<div class="stats-grid">
    <x-ui.stat icon="wallet" tone="green" label="Wartość rezerwacji (GMV)" :value="$money($data['gmv'])"
               :hint="'Przychód platformy ≈ '.$money($data['platformRevenue'])" />
    <x-ui.stat icon="users" tone="blue" label="Użytkownicy" :value="$data['usersCount']"
               :hint="$data['unverifiedUsersCount'].' do weryfikacji'" />
    <x-ui.stat icon="building" tone="coral" label="Aktywne oferty" :value="$data['publishedHotelsCount']"
               :hint="$data['pendingHotelsCount'].' w kolejce moderacji'" />
    <x-ui.stat icon="flag" tone="amber" label="Otwarte zgłoszenia" :value="$data['openReportsCount']" />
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
                    <strong>{{ $data['pendingHotelsCount'] }} {{ $offersLabel }} na weryfikację</strong>
                    <small>{{ $data['pendingHotels']->first()?->name ?? 'Kolejka jest pusta' }}</small>
                </span>
                <x-ui.icon name="right" :size="16" />
            </a>
            <a href="{{ route('manage.admin.index', ['tab' => 'users']) }}">
                <span class="stat-icon amber">
                    <x-ui.icon name="user" :size="16" />
                </span>
                <span>
                    <strong>{{ $data['unverifiedUsersCount'] }} {{ $accountsLabel }}</strong>
                    <small>Hotele i gospodarze bez potwierdzonych dokumentów</small>
                </span>
                <x-ui.icon name="right" :size="16" />
            </a>
            <a href="{{ route('manage.admin.reports.index', ['status' => 'pending']) }}">
                <span class="stat-icon blue">
                    <x-ui.icon name="flag" :size="16" />
                </span>
                <span>
                    <strong>{{ $data['openReportsCount'] }} {{ $reportsLabel }}</strong>
                    <small>Problemy zgłoszone przez gości i gospodarzy</small>
                </span>
                <x-ui.icon name="right" :size="16" />
            </a>
            <a href="{{ route('manage.team.index') }}">
                <span class="stat-icon green">
                    <x-ui.icon name="mail" :size="16" />
                </span>
                <span>
                    <strong>{{ $data['pendingInvitesCount'] }} {{ $invitesLabel }}</strong>
                    <small>Pracownicy, którzy nie aktywowali konta</small>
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
                            <strong>{{ $event['actor'] }}</strong> {{ $event['action'] }} <b>{{ $event['target'] }}</b>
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
            <div>
                <dt>AI Vibe Search</dt>
                <dd>{{ ($settings['ai_vibe'] ?? '1') == '1' ? 'Włączony' : 'Wyłączony' }}</dd>
            </div>
        </dl>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Role w zespole</h2>
            <a class="text-link" href="{{ route('manage.team.index', ['tab' => 'roles']) }}">Zarządzaj</a>
        </div>
        <div class="role-bars">
            @foreach ($data['roleBars'] as $role)
                <div>
                    <span class="role-badge {{ $role['color'] }}">{{ $role['name'] }}</span>
                    <span class="bar">
                        <i class="tone-{{ $role['color'] }}" style="width: {{ $role['percent'] }}%"></i>
                    </span>
                    <b>{{ $role['count'] }}</b>
                </div>
            @endforeach
        </div>
    </section>
</div>
