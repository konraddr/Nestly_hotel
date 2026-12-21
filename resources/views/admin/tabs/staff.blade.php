@php
    $admins = $data['admins'];
    $hasAuditLog = $data['hasAuditLog'];
    $lastLogins = $data['lastLogins'];
    $initials = fn ($user) => mb_strtoupper(mb_substr($user->name ?? '', 0, 1).mb_substr($user->last_name ?? '', 0, 1)) ?: '?';
@endphp

<section class="panel">
    <div class="panel-head">
        <h2>Zespół platformy</h2>
        @php
            $adminsCount = $admins->count();
            $adminsLabel = $adminsCount === 1 ? 'administrator' : 'administratorów';
        @endphp
        <span class="muted small">{{ $adminsCount }} {{ $adminsLabel }}</span>
    </div>

    @if ($admins->isEmpty())
        <x-ui.empty icon="shield" title="Brak administratorów" text="Konta z rolą administratora pojawią się tutaj." />
    @else
        <div class="staff-cards">
            @foreach ($admins as $admin)
                @php
                    $fullName = trim($admin->name.' '.($admin->last_name ?? ''));
                    $lastLogin = $lastLogins[$admin->id] ?? null;
                @endphp
                <article class="staff-card">
                    <span class="avatar tone-blue">{{ $initials($admin) }}</span>
                    <strong>
                        {{ $fullName !== '' ? $fullName : $admin->email }}
                        @if ($admin->id === auth()->id())
                            <x-ui.pill color="gray">Ty</x-ui.pill>
                        @endif
                    </strong>
                    <small>{{ $admin->email }}</small>
                    <x-ui.pill color="blue"><i></i> Administrator</x-ui.pill>
                    <span class="staff-card-foot">
                        <span class="muted small">od {{ $admin->created_at?->format('d.m.Y') }}</span>
                        @if ($hasAuditLog)
                            <span class="muted small">
                                {{ $lastLogin ? 'logowanie '.$lastLogin->format('d.m.Y H:i') : 'brak logowania' }}
                            </span>
                        @endif
                    </span>
                </article>
            @endforeach
        </div>
    @endif
</section>
