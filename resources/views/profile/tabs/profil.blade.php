{{-- T71 – Konrad: zakładka Profil --}}
@php
    $initials = mb_strtoupper(mb_substr($user->name, 0, 1).mb_substr($user->last_name ?: mb_substr($user->name, 1), 0, 1));
@endphp

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Dane osobowe</h2>
            <p class="muted">Te dane widzą gospodarze przy Twoich rezerwacjach.</p>
        </div>
        <x-ui.pill color="blue">{{ $user->permission->label() }}</x-ui.pill>
    </div>

    <div class="profile-photo">
        <span class="avatar xl">{{ $initials }}</span>
        <div>
            <strong>{{ trim($user->name.' '.$user->last_name) }}</strong>
            <small class="muted">Konto od {{ $user->created_at?->translatedFormat('F Y') }}</small>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <x-ui.field label="Imię" name="name" :value="$user->name" required />
            <x-ui.field label="Nazwisko" name="last_name" :value="$user->last_name" />
            <x-ui.field label="Adres e-mail" name="email" type="email" :value="$user->email" required />
            <x-ui.field label="Telefon" name="phone" :value="$user->phone" placeholder="np. 600 100 200" />
        </div>

        <div class="panel-foot">
            <a href="{{ route('profile.edit') }}" class="ghost-button">Anuluj</a>
            <x-ui.button type="submit">Zapisz zmiany</x-ui.button>
        </div>
    </form>
</section>

<section class="panel danger-zone">
    <div class="setting-row">
        <div>
            <strong>Usuń konto</strong>
            <small>Trwale usuniesz konto wraz z rezerwacjami i opiniami. Tej operacji nie można cofnąć.</small>
        </div>
        <x-ui.button variant="danger" data-modal-open="delete-account">Usuń konto</x-ui.button>
    </div>
</section>

<x-ui.modal id="delete-account" title="Usunąć konto?">
    <form id="delete-account-form" method="POST" action="{{ route('profile.destroy') }}">
        @csrf
        @method('DELETE')
        <p class="muted">Aby potwierdzić, wpisz swoje hasło.</p>
        <x-ui.field label="Hasło" name="password" type="password" required />
    </form>
    <x-slot:actions>
        <x-ui.button variant="ghost" data-modal-close>Anuluj</x-ui.button>
        <x-ui.button variant="danger" type="submit" form="delete-account-form">Usuń konto na zawsze</x-ui.button>
    </x-slot:actions>
</x-ui.modal>

@if ($errors->has('password') && old('_method') === 'DELETE')
    @push('scripts')
        <script>document.getElementById('delete-account').hidden = false;</script>
    @endpush
@endif
