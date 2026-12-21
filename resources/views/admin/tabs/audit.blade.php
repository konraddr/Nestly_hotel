{{-- Dziennik zdarzeń (#36) – dane: App\Admin\Tabs\AuditTab, zapis: App\Providers\AuditServiceProvider --}}
@php
    use App\Models\AuditLog;

    $logs = $data['logs'];
    $category = $data['category'];
    $counts = $data['counts'];
    $total = array_sum($counts);
    $toneFor = fn (string $cat) => match ($cat) {
        'konto' => 'blue',
        'rezerwacja' => 'green',
        'oferta' => 'amber',
        'moderacja' => 'red',
        default => 'gray',
    };
@endphp

<section class="panel">
    <div class="panel-head audit-toolbar">
        <div class="segmented small">
            <a href="{{ route('manage.admin.index', ['tab' => 'audit']) }}" class="{{ $category === 'all' ? 'current' : '' }}">
                Wszystkie ({{ $total }})
            </a>
            @foreach (AuditLog::CATEGORIES as $value => $label)
                <a href="{{ route('manage.admin.index', ['tab' => 'audit', 'category' => $value]) }}"
                   class="{{ $category === $value ? 'current' : '' }}">
                    {{ $label }} ({{ $counts[$value] ?? 0 }})
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('manage.admin.index') }}" class="inbox-search">
            <input type="hidden" name="tab" value="audit">
            @if ($category !== 'all')
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            <x-ui.icon name="search" :size="16" />
            <input type="search" name="q" value="{{ $data['q'] }}" placeholder="Szukaj w dzienniku" autocomplete="off">
        </form>
    </div>

    @if ($data['missingTable'])
        <x-ui.empty icon="info" title="Brak tabeli dziennika" text="Uruchom: php artisan migrate" />
    @elseif ($logs->isEmpty())
        <x-ui.empty icon="clock" title="Dziennik jest pusty"
                    text="Zdarzenia (logowania, rezerwacje, zmiany ofert, moderacja, ustawienia) pojawią się tutaj, gdy ktoś zacznie korzystać z aplikacji." />
    @else
        <div class="table audit-table">
            <div class="table-row head">
                <span>Kiedy</span>
                <span>Kategoria</span>
                <span>Zdarzenie</span>
                <span>Kto</span>
                <span>IP</span>
            </div>
            @foreach ($logs as $log)
                <div class="table-row">
                    <span>
                        <strong>{{ $log->created_at?->format('d.m.Y H:i') }}</strong>
                        <small>{{ $log->created_at?->diffForHumans() }}</small>
                    </span>
                    <span><x-ui.pill :color="$toneFor($log->category)"><i></i>{{ $log->categoryLabel() }}</x-ui.pill></span>
                    <span>{{ $log->description }}</span>
                    <span>
                        @if ($log->user)
                            {{ trim($log->user->name.' '.($log->user->last_name ?? '')) }}
                            <small>{{ $log->user->email }}</small>
                        @else
                            <small>system / gość</small>
                        @endif
                    </span>
                    <span><small>{{ $log->ip_address ?? '—' }}</small></span>
                </div>
            @endforeach
        </div>

        @if ($logs->hasPages())
            <div class="audit-pagination">{{ $logs->links() }}</div>
        @endif
    @endif
</section>
