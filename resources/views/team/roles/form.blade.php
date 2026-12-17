@extends('layouts.host')

@php
    $isNew = ! $role->exists;
    $selectedPermissions = collect(old('permissions', $role->permissionValues()))->map(fn ($value) => (string) $value)->all();
    $selectedColor = old('color', $role->color ?: 'blue');
@endphp

@section('title', $isNew ? 'Nowa rola' : 'Edytuj rolę: '.$role->name)
@section('route', 'team')

@section('panel')
    <a class="back-link" href="{{ route('manage.team.index', ['tab' => 'roles']) }}">
        <x-ui.icon name="left" :size="16" />
        Role i uprawnienia
    </a>

    <x-ui.page-title
        eyebrow="Organizacja"
        :title="$isNew ? 'Nowa rola' : 'Edytuj rolę: '.$role->name"
        text="Zaznacz uprawnienia roli. Po nadaniu roli pracownikowi jej uprawnienia są kopiowane do jego dostępu w obiekcie."
    />

    <form method="POST" action="{{ $isNew ? route('manage.roles.store') : route('manage.roles.update', $role) }}" class="panel role-form">
        @csrf
        @unless ($isNew)
            @method('PUT')
        @endunless

        <div class="form-grid">
            <x-ui.field label="Nazwa roli" name="name" :value="$role->name" placeholder="np. Kierownik zmiany" required />

            <div class="field">
                <span>Kolor</span>
                <div class="color-picker" role="radiogroup" aria-label="Kolor roli">
                    @foreach ($colors as $color)
                        <label class="swatch tone-{{ $color }} {{ $selectedColor === $color ? 'selected' : '' }}" title="{{ $color }}">
                            <input type="radio" name="color" value="{{ $color }}" class="role-color-input" @checked($selectedColor === $color) aria-label="{{ $color }}">
                        </label>
                    @endforeach
                </div>
                @error('color')<small class="role-form-error">{{ $message }}</small>@enderror
            </div>

            <x-ui.field label="Opis" name="description" :value="$role->description" placeholder="Za co odpowiada ta rola?" span2 />
        </div>

        <div class="perm-matrix">
            @foreach ($groups as $group)
                @php
                    $groupKeys = array_column($group['items'], 'key');
                    $groupOn = count(array_intersect($groupKeys, $selectedPermissions));
                @endphp
                <div class="perm-group">
                    <div class="perm-group-head">
                        <span>
                            <x-ui.icon :name="$group['icon']" :size="15" />
                            <strong>{{ $group['label'] }}</strong>
                            <small>{{ $groupOn }}/{{ count($groupKeys) }}</small>
                        </span>
                    </div>
                    @foreach ($group['items'] as $item)
                        <label class="perm-row">
                            <input type="checkbox" name="permissions[]" value="{{ $item['key'] }}" @checked(in_array($item['key'], $selectedPermissions, true))>
                            <span class="perm-box"></span>
                            <span>
                                <strong>{{ $item['label'] }}</strong>
                                <small>{{ $item['text'] }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endforeach
        </div>
        @error('permissions')<div class="form-errors"><p>{{ $message }}</p></div>@enderror
        @error('permissions.*')<div class="form-errors"><p>{{ $message }}</p></div>@enderror

        <div class="modal-actions">
            <span class="muted small grow">{{ count($selectedPermissions) }} uprawnień wybranych</span>
            <x-ui.button variant="ghost" :href="route('manage.team.index', ['tab' => 'roles'])">Anuluj</x-ui.button>
            <x-ui.button type="submit">{{ $isNew ? 'Utwórz rolę' : 'Zapisz zmiany' }}</x-ui.button>
        </div>
    </form>
@endsection
