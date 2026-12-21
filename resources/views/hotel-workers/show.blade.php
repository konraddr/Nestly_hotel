@extends('layouts.host')

@section('title', 'Profil: '.$member->name.' '.$member->last_name)
@section('route', 'staff')

@section('panel')
    @php
        $initials = mb_strtoupper(mb_substr($member->name ?? '', 0, 1).mb_substr($member->last_name ?: mb_substr($member->name ?? '', 1), 0, 1)) ?: '?';
        $tone = $role?->colorClass() ?? ($isOwner ? 'coral' : 'blue');
        $displayName = trim($member->name.' '.$member->last_name);
    @endphp

    <a class="back-link" href="{{ Route::has('manage.team.index') ? route('manage.team.index') : route('manage.hotels.workers.index', $hotel) }}">
        <x-ui.icon name="left" :size="16" />
        Zespół i role
    </a>

    <section class="staff-hero tone-{{ $tone }}">
        <span class="avatar xl tone-{{ $tone }}">{{ $initials }}</span>
        <div class="staff-hero-info">
            <div class="staff-hero-name">
                <h1>{{ $displayName }}</h1>
                @if ($isOwner)
                    <x-ui.pill color="amber">
                        <x-ui.icon name="crown" :size="12" />
                        Właściciel konta
                    </x-ui.pill>
                @endif
                <x-ui.pill color="green"><i></i> Aktywny</x-ui.pill>
            </div>
            <p class="staff-title">{{ $title ?: 'Brak tytułu' }}</p>
            <div class="staff-meta">
                @if ($role)
                    <x-ui.pill :color="$role->colorClass()">{{ $role->name }}</x-ui.pill>
                @elseif ($isOwner)
                    <x-ui.pill color="coral">Właściciel</x-ui.pill>
                @else
                    <x-ui.pill color="gray">Pracownik</x-ui.pill>
                @endif
                <span>
                    <x-ui.icon name="mail" :size="14" />
                    {{ $member->email }}
                </span>
                @if ($member->phone)
                    <span>
                        <x-ui.icon name="phone" :size="14" />
                        {{ $member->phone }}
                    </span>
                @endif
                <span>
                    <x-ui.icon name="building" :size="14" />
                    {{ $hotel->name }} · {{ $hotel->city }}
                </span>
            </div>
        </div>
    </section>

    <div class="staff-layout">
        <div>
            <section class="panel">
                <div class="panel-head">
                    <h2>Rola i dostęp</h2>
                    @if ($isOwner)
                        <x-ui.pill color="amber">
                            <x-ui.icon name="lock" :size="12" />
                            Rola właściciela jest zablokowana
                        </x-ui.pill>
                    @endif
                </div>
                <p class="muted">
                    {{ $role?->description ?: 'Uprawnienia wynikają z przypisanej roli albo z listy dostępu do hotelu.' }}
                </p>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Dane i notatki</h2>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <span>E-mail</span>
                        <input type="text" value="{{ $member->email }}" disabled>
                    </div>
                    <div class="field">
                        <span>Telefon</span>
                        <input type="text" value="{{ $member->phone ?: '—' }}" disabled>
                    </div>
                    <form method="POST" action="{{ route('manage.staff.notes', [$hotel, $member]) }}" class="span-2">
                        @csrf
                        @method('PUT')
                        <label class="field">
                            <span>Notatka wewnętrzna</span>
                            <textarea name="notes" rows="3" maxlength="5000" @disabled(! $canManage)
                                      placeholder="Widoczna tylko dla osób zarządzających zespołem">{{ old('notes', $notes) }}</textarea>
                            @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        @if ($canManage)
                            <div class="sticky-save">
                                <span class="muted small">Notatka jest widoczna tylko w panelu zespołu.</span>
                                <button type="submit" class="primary-button">Zapisz notatkę</button>
                            </div>
                        @endif
                    </form>
                </div>
            </section>
        </div>

        <aside>
            <section class="panel">
                <div class="panel-head">
                    <h2>Uprawnienia</h2>
                </div>
                <div class="effective-perms">
                    <div>
                        <p>
                            <x-ui.icon name="shield" :size="13" />
                            Dostęp do hotelu
                        </p>
                        @foreach (\App\Enums\HotelWorkerAccess::cases() as $access)
                            @php $on = in_array($access->value, $permissions, true); @endphp
                            <span class="{{ $on ? 'on' : 'off' }}">
                                <x-ui.icon :name="$on ? 'check' : 'close'" :size="13" />
                                {{ $access->label() }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Aktywność</h2>
                </div>
                @if (! $hasAuditLog)
                    <p class="panel-empty">Dziennik zdarzeń nie jest jeszcze dostępny.</p>
                @elseif (count($activity) === 0)
                    <p class="panel-empty">Brak zarejestrowanych działań</p>
                @else
                    <ul class="audit-list compact">
                        @foreach ($activity as $entry)
                            <li>
                                <i class="tone-blue"></i>
                                <span>
                                    <strong>{{ $entry->action ?? $entry->event ?? 'Działanie' }}</strong>
                                    {{ $entry->target ?? $entry->description ?? '' }}
                                    <small>{{ $entry->created_at ?? '' }}</small>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>
@endsection
