{{-- T66 – karty ról (wzór: zakładka „Role i uprawnienia” w design/makieta/src/views/Team.tsx). Zmienne: $roles, $members, $permissionGroups, $canManageRoles --}}
@if ($roles->isEmpty())
    <x-ui.empty icon="shield" title="Brak ról" text="Utwórz pierwszą rolę, czyli zapisany zestaw uprawnień dla pracowników.">
        @if ($canManageRoles)
            <x-ui.button size="small" icon="plus" :href="route('manage.roles.create')">Nowa rola</x-ui.button>
        @endif
    </x-ui.empty>
@else
    <div class="role-grid">
        @foreach ($roles as $role)
            @php
                $rolePermissions = $role->permissionValues();
                $holders = $members->filter(fn ($member) => (int) ($member['role_id'] ?? 0) === $role->id);
                $holderUsers = $holders->pluck('user')->unique('id')->values();
            @endphp
            <article class="role-card tone-{{ $role->colorClass() }}">
                <div class="role-card-head">
                    <span class="role-icon">
                        <x-ui.icon name="shield" :size="18" />
                    </span>
                    <div>
                        <h3>{{ $role->name }}</h3>
                        <small>{{ $holderUsers->count() }} {{ $holderUsers->count() === 1 ? 'osoba' : 'osób' }} · {{ count($rolePermissions) }} uprawnień</small>
                    </div>
                </div>
                <p>{{ $role->description ?: 'Brak opisu' }}</p>
                <div class="perm-chips">
                    @foreach ($permissionGroups as $group)
                        @php
                            $groupKeys = array_column($group['items'], 'key');
                            $groupCount = count(array_intersect($groupKeys, $rolePermissions));
                        @endphp
                        @if ($groupCount)
                            <span class="perm-chip">
                                <x-ui.icon :name="$group['icon']" :size="12" />
                                {{ $group['label'] }} {{ $groupCount }}/{{ count($groupKeys) }}
                            </span>
                        @endif
                    @endforeach
                </div>
                <div class="team-permissions">
                    @foreach (\App\Enums\HotelWorkerAccess::cases() as $access)
                        @if (in_array($access->value, $rolePermissions, true))
                            <x-ui.pill color="gray">{{ $access->label() }}</x-ui.pill>
                        @endif
                    @endforeach
                </div>
                <div class="avatar-stack">
                    @foreach ($holderUsers->take(5) as $holder)
                        <span class="avatar sm tone-{{ $role->colorClass() }}" title="{{ $holder->name }} {{ $holder->last_name }}">{{ mb_strtoupper(mb_substr($holder->name ?? '', 0, 1).mb_substr($holder->last_name ?? '', 0, 1)) ?: '?' }}</span>
                    @endforeach
                </div>
                @if ($canManageRoles)
                    <div class="role-card-actions">
                        <x-ui.button variant="ghost" size="small" icon="edit" :href="route('manage.roles.edit', $role)">Edytuj uprawnienia</x-ui.button>
                        <form method="POST" action="{{ route('manage.roles.destroy', $role) }}" onsubmit="return confirm('Usunąć rolę „{{ $role->name }}”? Pracownicy zachowają dotychczasowe uprawnienia.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="icon-only bordered danger" aria-label="Usuń rolę {{ $role->name }}">
                                <x-ui.icon name="trash" :size="14" />
                            </button>
                        </form>
                    </div>
                @endif
            </article>
        @endforeach
    </div>
@endif
