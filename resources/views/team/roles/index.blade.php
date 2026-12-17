@extends('layouts.host')

@section('title', 'Role i uprawnienia')
@section('route', 'team')

@section('panel')
    {{-- T66 – lista ról. Trasa manage.roles.index przekierowuje do zakładki ?tab=roles; ten widok zostaje jako samodzielna lista. --}}
    <x-ui.page-title eyebrow="Organizacja" title="Role i uprawnienia" text="Rola to zapisany zestaw uprawnień, który można nadać wielu pracownikom.">
        <x-slot:actions>
            <x-ui.button variant="ghost" :href="route('manage.team.index')">Pracownicy</x-ui.button>
            @if ($canManageRoles)
                <x-ui.button icon="plus" :href="route('manage.roles.create')">Nowa rola</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-title>

    @include('team.roles._cards')
@endsection
