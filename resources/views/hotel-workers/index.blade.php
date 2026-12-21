@extends('layouts.host')

@section('title', 'Pracownicy — '.$hotel->name)
@section('route', 'team')

@section('panel')
    @php
        $isPrivilegedManager = auth()->user()->hasPermission(\App\Enums\UserPermission::Administrator)
            || auth()->id() === $hotel->owner_id;
        $allAccess = array_map(fn ($access) => $access->value, \App\Enums\HotelWorkerAccess::cases());
        $newWorkerPermissions = collect(old('permissions', ['rooms', 'bookings', 'chat']))->map(fn ($value) => (string) $value)->all();
        $initials = fn ($user) => mb_strtoupper(mb_substr($user->name ?? '', 0, 1).mb_substr($user->last_name ?? '', 0, 1)) ?: '?';
        $hasTeam = Route::has('manage.team.index');
        $hasStaffProfile = Route::has('manage.staff.show');
    @endphp

    @if ($hasTeam)
        <a class="back-link" href="{{ route('manage.team.index') }}">
            <x-ui.icon name="left" :size="16" />
            Zespół i role
        </a>
    @else
        <a class="back-link" href="{{ route('manage.hotels.index') }}">
            <x-ui.icon name="left" :size="16" />
            Moje obiekty
        </a>
    @endif

    <x-ui.page-title
        eyebrow="Organizacja"
        :title="'Pracownicy: '.$hotel->name"
        text="Zarządzaj pracownikami obiektu. Dostęp mają właściciel, administrator oraz pracownicy z uprawnieniem „Pracownicy”."
    >
        <x-slot:actions>
            @if ($ownerLinks['bookings'] ?? false)
                <x-ui.button variant="ghost" size="small" icon="calendar" :href="route('manage.hotels.bookings.index', $hotel)">Rezerwacje</x-ui.button>
            @endif
            @if ($ownerLinks['rooms'] ?? false)
                <x-ui.button variant="ghost" size="small" icon="bed" :href="route('manage.rooms.index', $hotel)">Pokoje</x-ui.button>
            @endif
            @if ($ownerLinks['photos'] ?? false)
                <x-ui.button variant="ghost" size="small" icon="image" :href="route('manage.hotels.photos.index', $hotel)">Zdjęcia</x-ui.button>
            @endif
            @if ($ownerLinks['chat'] ?? false)
                <x-ui.button variant="ghost" size="small" icon="chat" :href="route('manage.hotels.chat', $hotel)">Czat</x-ui.button>
            @endif
            @if (($ownerLinks['hotel'] ?? false) && Route::has('manage.hotels.edit'))
                <x-ui.button variant="ghost" size="small" icon="edit" :href="route('manage.hotels.edit', $hotel)">Edytuj obiekt</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-title>

    <div class="team-workers-layout">
        <x-ui.panel title="Obecni pracownicy" :text="$workers->count().' '.($workers->count() === 1 ? 'osoba' : 'osób').' w tym obiekcie'">
            @if ($workers->isEmpty())
                <x-ui.empty icon="users" title="Brak pracowników" text="Dodaj pierwszą osobę formularzem obok." />
            @else
                <div class="table staff-table hotel-workers-table">
                    <div class="table-row head">
                        <span>Użytkownik</span>
                        <span>Uprawnienia</span>
                        <span>Akcje</span>
                    </div>

                    @foreach ($workers as $worker)
                        @php
                            $isOwner = $worker->id === $hotel->owner_id;
                            $canManageWorker = ! $isOwner && ($worker->id !== auth()->id() || $isPrivilegedManager);
                            $workerPermissions = $isOwner
                                ? $allAccess
                                : (is_array($worker->pivot->permissions) ? $worker->pivot->permissions : []);
                        @endphp
                        <div class="table-row">
                            <span class="person">
                                <span class="avatar sm tone-{{ $isOwner ? 'coral' : 'blue' }}">{{ $initials($worker) }}</span>
                                <span>
                                    <strong>
                                        @if ($hasStaffProfile)
                                            <a href="{{ route('manage.staff.show', [$hotel, $worker]) }}">{{ $worker->name }} {{ $worker->last_name }}</a>
                                        @else
                                            {{ $worker->name }} {{ $worker->last_name }}
                                        @endif
                                        @if ($worker->id === auth()->id())
                                            <x-ui.pill color="gray">Ty</x-ui.pill>
                                        @endif
                                        @if ($isOwner)
                                            <x-ui.pill color="coral">Właściciel</x-ui.pill>
                                        @endif
                                    </strong>
                                    <small>{{ $worker->email }}</small>
                                </span>
                            </span>
                            <span class="team-permissions">
                                @foreach (\App\Enums\HotelWorkerAccess::cases() as $access)
                                    @if (in_array($access->value, $workerPermissions, true))
                                        <x-ui.pill color="gray">{{ $access->label() }}</x-ui.pill>
                                    @endif
                                @endforeach
                            </span>
                            <span class="row-actions hotel-workers-actions">
                                @if ($canManageWorker)
                                    <x-ui.button variant="ghost" size="small" icon="edit" data-modal-open="worker-permissions-{{ $worker->id }}">
                                        Edytuj uprawnienia
                                    </x-ui.button>
                                    @if ($workers->count() > 1)
                                        <form action="{{ route('manage.hotels.workers.destroy', [$hotel, $worker]) }}"
                                              method="POST"
                                              onsubmit="return confirm('Usunąć tego pracownika z hotelu?');">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button variant="ghost" size="small" type="submit" icon="trash">Usuń</x-ui.button>
                                        </form>
                                    @endif
                                @elseif ($isOwner)
                                    <span class="muted small">Właściciel ma pełny dostęp</span>
                                @else
                                    <span class="muted small">Brak uprawnień do edycji</span>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.panel>

        <x-ui.panel title="Dodaj pracownika" text="Użytkownik musi mieć już konto w systemie.">
            <form action="{{ route('manage.hotels.workers.store', $hotel) }}" method="POST">
                @csrf
                <div class="form-grid">
                    <x-ui.field
                        label="Adres e-mail"
                        name="email"
                        type="email"
                        placeholder="np. jan.kowalski@example.com"
                        required
                        span2
                    />
                </div>

                <fieldset class="choice-group team-permissions-picker">
                    <legend>Uprawnienia</legend>
                    @foreach ($accessOptions as $access)
                        <label>
                            <input type="checkbox"
                                   name="permissions[]"
                                   value="{{ $access->value }}"
                                   @checked(in_array($access->value, $newWorkerPermissions, true))>
                            <span><strong>{{ $access->label() }}</strong></span>
                        </label>
                    @endforeach
                </fieldset>
                @error('permissions')<div class="form-errors"><p>{{ $message }}</p></div>@enderror
                @error('permissions.*')<div class="form-errors"><p>{{ $message }}</p></div>@enderror

                <div class="hotel-workers-submit">
                    <x-ui.button type="submit" icon="plus">Dodaj pracownika</x-ui.button>
                </div>
            </form>
        </x-ui.panel>
    </div>

    @foreach ($workers as $worker)
        @php
            $isOwner = $worker->id === $hotel->owner_id;
            $canManageWorker = ! $isOwner && ($worker->id !== auth()->id() || $isPrivilegedManager);
            $workerPermissions = is_array($worker->pivot->permissions) ? $worker->pivot->permissions : [];
            $selectedPermissions = collect(old('permissions', $workerPermissions))->map(fn ($value) => (string) $value)->all();
        @endphp
        @if ($canManageWorker)
            <x-ui.modal id="worker-permissions-{{ $worker->id }}" title="Uprawnienia: {{ $worker->name }} {{ $worker->last_name }}">
                <form action="{{ route('manage.hotels.workers.update', [$hotel, $worker]) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <fieldset class="choice-group team-permissions-picker">
                        <legend>Uprawnienia w obiekcie {{ $hotel->name }}</legend>
                        @foreach ($accessOptions as $access)
                            <label>
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="{{ $access->value }}"
                                       @checked(in_array($access->value, $selectedPermissions, true))>
                                <span><strong>{{ $access->label() }}</strong></span>
                            </label>
                        @endforeach
                    </fieldset>
                    <div class="modal-actions">
                        <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
                        <x-ui.button type="submit">Zapisz uprawnienia</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    @endforeach
@endsection
