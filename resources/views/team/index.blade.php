@extends('layouts.host')

@section('title', 'Zespół i role')
@section('route', 'team')

@section('panel')
    @php
        $hasStaffProfile = Route::has('manage.staff.show');
        $inviteHotels = $invitableHotels->mapWithKeys(fn ($item) => [$item['hotel']->id => $item['hotel']->name])->all();
        $firstInviteHotel = $invitableHotels->first()['hotel'] ?? null;
        $inviteAction = $firstInviteHotel ? route('manage.hotels.workers.store', $firstInviteHotel) : null;
        $inviteTemplate = route('manage.hotels.workers.store', ['hotel' => '__HOTEL__']);
        $oldPermissions = collect(old('permissions', ['rooms', 'bookings', 'chat']))->map(fn ($value) => (string) $value)->all();
        $reopenInvite = $errors->any() && old('email') !== null;
        $initials = fn ($user) => mb_strtoupper(mb_substr($user->name ?? '', 0, 1).mb_substr($user->last_name ?? '', 0, 1)) ?: '?';
    @endphp

    <x-ui.page-title
        eyebrow="Organizacja"
        title="Zespół i role"
        text="Pracownicy ze wszystkich Twoich obiektów. Zapraszaj osoby i nadawaj im uprawnienia."
    >
        @if ($tab === 'roles' && $canManageRoles)
            <x-slot:actions>
                <x-ui.button icon="plus" :href="route('manage.roles.create')">Nowa rola</x-ui.button>
            </x-slot:actions>
        @elseif ($tab !== 'roles' && $firstInviteHotel)
            <x-slot:actions>
                <x-ui.button icon="plus" data-modal-open="team-invite">Zaproś osobę</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-title>

    <div class="stats-grid">
        <x-ui.stat icon="users" label="Członkowie zespołu" :value="$stats['members']" :hint="$stats['assignments'].' przypisań do obiektów'" />
        <x-ui.stat icon="home" label="Obiekty" :value="$stats['hotels']" hint="których zespół widzisz" />
        <x-ui.stat icon="shield" label="Role" :value="$roles->count()" hint="zapisane zestawy uprawnień" />
    </div>

    <div class="tabs team-tabs">
        <a href="{{ route('manage.team.index') }}" @class(['current' => $tab === 'members'])>
            Pracownicy
            <b>{{ $stats['assignments'] }}</b>
        </a>
        <a href="{{ route('manage.team.index', ['tab' => 'roles']) }}" @class(['current' => $tab === 'roles'])>
            Role i uprawnienia
            <b>{{ $roles->count() }}</b>
        </a>
    </div>

    @if ($tab === 'roles')
        @include('team.roles._cards')
    @else

    <section class="panel">
        <div class="panel-head team-toolbar">
            <div>
                <h2>Pracownicy</h2>
                <p class="muted">Każdy wiersz to przypisanie osoby do jednego obiektu.</p>
            </div>
        </div>

        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Brak pracowników" text="Zaproś pierwszą osobę do swojego obiektu." />
        @else
            <div class="table staff-table team-members-table">
                <div class="table-row head">
                    <span>Pracownik</span>
                    <span>Obiekt</span>
                    <span>Rola i tytuł</span>
                    <span>Uprawnienia</span>
                    <span></span>
                </div>

                @foreach ($members as $member)
                    @php
                        $person = $member['user'];
                        $hotel = $member['hotel'];
                    @endphp
                    <div class="table-row">
                        <span class="person">
                            <span class="avatar sm tone-{{ $member['is_owner'] ? 'coral' : 'blue' }}">{{ $initials($person) }}</span>
                            <span>
                                <strong>
                                    {{ $person->name }} {{ $person->last_name }}
                                    @if ($person->id === auth()->id())
                                        <x-ui.pill color="gray">Ty</x-ui.pill>
                                    @endif
                                </strong>
                                <small>{{ $person->email }}</small>
                            </span>
                        </span>
                        <span class="truncate">
                            {{ $hotel->name }}
                            @if ($hotel->city)
                                <small>{{ $hotel->city }}</small>
                            @endif
                        </span>
                        <span class="team-role-cell">
                            @if ($member['is_owner'])
                                <span class="role-badge coral">Właściciel</span>
                            @elseif ($member['role'])
                                <span class="role-badge {{ $member['role']->colorClass() }}">{{ $member['role']->name }}</span>
                            @else
                                <span class="role-badge gray">Bez roli</span>
                            @endif
                            @if (! empty($member['title']))
                                <small>{{ $member['title'] }}</small>
                            @endif

                            @if ($member['can_manage'])
                                <details class="team-assign">
                                    <summary class="text-link">Rola i tytuł</summary>
                                    <form method="POST" action="{{ route('manage.team.members.update', [$hotel, $person]) }}" class="team-assign-form">
                                        @csrf
                                        @method('PUT')
                                        <label class="field">
                                            <span>Rola</span>
                                            <select name="role_id">
                                                <option value="">Bez zmiany roli</option>
                                                @foreach ($member['roles'] as $option)
                                                    <option value="{{ $option->id }}" @selected((int) $member['role_id'] === $option->id)>{{ $option->name }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        @if ($member['role_id'])
                                            <label class="team-assign-clear">
                                                <input type="checkbox" name="clear_role" value="1">
                                                Odepnij rolę (uprawnienia zostają)
                                            </label>
                                        @endif
                                        <label class="field">
                                            <span>Tytuł</span>
                                            <input type="text" name="title" maxlength="64" value="{{ $member['title'] }}" placeholder="np. Recepcja">
                                        </label>
                                        <x-ui.button type="submit" size="small">Zapisz</x-ui.button>
                                    </form>
                                </details>
                            @endif
                        </span>
                        <span class="team-permissions">
                            @if ($member['is_owner'])
                                <x-ui.pill color="coral">Właściciel</x-ui.pill>
                            @endif
                            @foreach ($accessCases as $access)
                                @if (in_array($access->value, $member['permissions'], true))
                                    <x-ui.pill color="gray">{{ $access->label() }}</x-ui.pill>
                                @endif
                            @endforeach
                        </span>
                        <span class="row-actions">
                            @if ($hasStaffProfile)
                                <a href="{{ route('manage.staff.show', [$hotel, $person]) }}" class="icon-only bordered" aria-label="Profil: {{ $person->name }}">
                                    <x-ui.icon name="right" :size="16" />
                                </a>
                            @else
                                <a href="{{ route('manage.hotels.workers.index', $hotel) }}" class="icon-only bordered" aria-label="Pracownicy obiektu {{ $hotel->name }}">
                                    <x-ui.icon name="right" :size="16" />
                                </a>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
    @endif

    @if ($firstInviteHotel)
        <x-ui.modal id="team-invite" title="Zaproś osobę">
            <form method="POST"
                  action="{{ $inviteAction }}"
                  data-team-invite-form
                  data-action-template="{{ $inviteTemplate }}">
                @csrf
                <div class="form-grid">
                    <x-ui.field
                        label="Obiekt"
                        name="hotel_id"
                        type="select"
                        :options="$inviteHotels"
                        :value="$firstInviteHotel->id"
                        required
                        span2
                    />
                    <x-ui.field
                        label="E-mail"
                        name="email"
                        type="email"
                        placeholder="np. jan.kowalski@example.com"
                        hint="Osoba musi mieć już konto w Nestly."
                        required
                        span2
                    />
                </div>

                <fieldset class="choice-group team-permissions-picker" data-team-permissions>
                    <legend>Uprawnienia</legend>
                    @foreach ($accessCases as $access)
                        <label>
                            <input type="checkbox"
                                   name="permissions[]"
                                   value="{{ $access->value }}"
                                   data-hotels="{{ $invitableHotels->filter(fn ($item) => collect($item['access'])->contains(fn ($option) => $option === $access))->map(fn ($item) => $item['hotel']->id)->implode(',') }}"
                                   @checked(in_array($access->value, $oldPermissions, true))>
                            <span>
                                <strong>{{ $access->label() }}</strong>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
                @error('permissions')<div class="form-errors"><p>{{ $message }}</p></div>@enderror
                @error('permissions.*')<div class="form-errors"><p>{{ $message }}</p></div>@enderror

                <div class="modal-actions">
                    <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
                    <x-ui.button type="submit" icon="send">Dodaj do zespołu</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        @push('scripts')
            <script>
                (function () {
                    const form = document.querySelector('[data-team-invite-form]');
                    if (!form) return;

                    const select = form.querySelector('[name="hotel_id"]');
                    const template = form.dataset.actionTemplate;

                    function syncHotel() {
                        if (!select) return;
                        form.action = template.replace('__HOTEL__', encodeURIComponent(select.value));

                        form.querySelectorAll('[data-hotels]').forEach((input) => {
                            const allowed = input.dataset.hotels.split(',').filter(Boolean);
                            const visible = allowed.includes(select.value);
                            input.disabled = !visible;
                            const label = input.closest('label');
                            if (label) label.hidden = !visible;
                            if (!visible) input.checked = false;
                        });
                    }

                    if (select) {
                        select.addEventListener('change', syncHotel);
                        syncHotel();
                    }

                    @if ($reopenInvite)
                        const modal = document.getElementById('team-invite');
                        if (modal) modal.hidden = false;
                    @endif
                })();
            <\/script>
        @endpush
    @endif
@endsection
