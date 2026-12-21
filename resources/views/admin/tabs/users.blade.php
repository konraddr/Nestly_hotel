@php
    use App\Enums\UserPermission;

    $users = $data['users'];
    $q = $data['q'];
    $initials = fn ($user) => mb_strtoupper(mb_substr($user->name ?? '', 0, 1).mb_substr($user->last_name ?? '', 0, 1)) ?: '?';
    $roleColor = fn (?UserPermission $permission) => match ($permission) {
        UserPermission::Administrator => 'blue',
        UserPermission::Owner => 'amber',
        UserPermission::Worker => 'blue',
        UserPermission::Banned => 'red',
        default => 'gray',
    };
@endphp

<section class="panel">
    <div class="panel-head team-toolbar">
        <form method="GET" action="{{ route('manage.admin.index') }}" class="inbox-search">
            <input type="hidden" name="tab" value="users">
            <x-ui.icon name="search" :size="16" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Szukaj użytkownika" autocomplete="off">
        </form>
        @php
            $usersCount = $users->count();
            $usersLabel = $usersCount === 1 ? 'konto' : (($usersCount >= 2 && $usersCount <= 4) ? 'konta' : 'kont');
        @endphp
        <span class="muted small">{{ $usersCount }} {{ $usersLabel }}</span>
    </div>

    @if ($users->isEmpty())
        <x-ui.empty icon="users" title="Brak użytkowników" text="{{ $q !== '' ? 'Żadne konto nie pasuje do wyszukiwania.' : 'Na platformie nie ma jeszcze kont.' }}" />
    @else
        <div class="table users-table">
            <div class="table-row head">
                <span>Użytkownik</span>
                <span>Rola</span>
                <span>Data rejestracji</span>
                <span>Zgłoszenia</span>
                <span>Status</span>
                <span></span>
            </div>

            @foreach ($users as $user)
                @php
                    $banned = $user->isBanned();
                    $fullName = trim($user->name.' '.($user->last_name ?? ''));
                @endphp
                <div class="table-row">
                    <span class="person">
                        <span class="avatar sm tone-{{ $banned ? 'coral' : 'blue' }}">{{ $initials($user) }}</span>
                        <span>
                            <strong>{{ $fullName !== '' ? $fullName : $user->email }}</strong>
                            <small>{{ $user->email }} · od {{ $user->created_at?->format('d.m.Y') }}</small>
                        </span>
                    </span>
                    <span>
                        <x-ui.pill :color="$roleColor($user->permission)">
                            <i></i>
                            {{ $user->permission?->label() ?? 'Brak roli' }}
                        </x-ui.pill>
                    </span>
                    <span class="muted">{{ $user->created_at?->format('d.m.Y') ?? '—' }}</span>
                    <span>
                        @if ($user->reports_count)
                            <x-ui.pill color="red">{{ $user->reports_count }}</x-ui.pill>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </span>
                    <span>
                        <x-ui.pill :color="$banned ? 'red' : 'green'">
                            <i></i>
                            {{ $banned ? 'Zablokowany' : 'Aktywny' }}
                        </x-ui.pill>
                    </span>
                    <span class="row-actions">
                        <a href="{{ route('manage.admin.users.edit', $user) }}"
                           class="icon-only bordered"
                           title="Edytuj"
                           aria-label="Edytuj {{ $fullName !== '' ? $fullName : $user->email }}">
                            <x-ui.icon name="edit" :size="14" />
                        </a>
                        @if ($user->id !== auth()->id())
                            <form method="POST" action="{{ route('manage.admin.users.ban', $user) }}">
                                @csrf
                                @method('PATCH')
                                @if ($q !== '')
                                    <input type="hidden" name="q" value="{{ $q }}">
                                @endif
                                @if ($banned)
                                    <button type="submit" class="icon-only bordered" title="Odblokuj" aria-label="Odblokuj {{ $user->email }}">
                                        <x-ui.icon name="play" :size="14" />
                                    </button>
                                @else
                                    <button type="submit" class="icon-only bordered danger" title="Zablokuj" aria-label="Zablokuj {{ $user->email }}">
                                        <x-ui.icon name="lock" :size="14" />
                                    </button>
                                @endif
                            </form>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</section>
