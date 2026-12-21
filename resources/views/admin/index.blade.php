@extends('layouts.host')

@section('title', 'Panel Super Admina')
@section('route', 'admin')

@section('panel')
    @php
        $tabs = [
            'overview' => ['label' => 'Przegląd', 'count' => null],
            'moderation' => ['label' => 'Moderacja ofert', 'count' => $counts['moderation'] ?? 0],
            'verifications' => ['label' => 'Weryfikacja gospodarzy', 'count' => $counts['verifications'] ?? 0],
            'hosts' => ['label' => 'Gospodarze', 'count' => null],
            'users' => ['label' => 'Użytkownicy', 'count' => $counts['users'] ?? 0],
            'staff' => ['label' => 'Zespół i role', 'count' => $counts['staff'] ?? 0],
            'audit' => ['label' => 'Dziennik zdarzeń', 'count' => null],
            'platform' => ['label' => 'Ustawienia platformy', 'count' => null],
        ];
    @endphp

    <x-ui.page-title
        eyebrow="Super Admin"
        title="Panel Super Admina"
        text="Pełna kontrola nad platformą: użytkownicy, moderacja, zespół, uprawnienia i konfiguracja."
    >
        <x-slot:actions>
            <span class="admin-badge">
                <x-ui.icon name="shield" :size="15" />
                Pełny dostęp
            </span>
        </x-slot:actions>
    </x-ui.page-title>

    <div class="tabs">
        @foreach ($tabs as $key => $item)
            <a href="{{ $key === 'platform' && Route::has('manage.platform.edit') ? route('manage.platform.edit') : route('manage.admin.index', ['tab' => $key]) }}"
               class="{{ $tab === $key ? 'current' : '' }}">
                {{ $item['label'] }}
                @if ($item['count'] !== null)
                    <b>{{ $item['count'] }}</b>
                @endif
            </a>
        @endforeach
    </div>

    @include('admin.tabs.'.$tab, ['data' => $data])
@endsection
