@extends('layouts.account')

@section('title', 'Ustawienia konta')
@section('route', 'settings')

@section('panel')
    <x-ui.page-title eyebrow="Konto" title="Ustawienia konta"
        text="Zarządzaj profilem, bezpieczeństwem, powiadomieniami i płatnościami." />

    <div class="settings">
        <nav class="settings-nav" aria-label="Sekcje ustawień">
            @foreach ($tabs as $key => $item)
                <button type="button" onclick="window.location='{{ route('profile.edit', ['tab' => $key]) }}'"
                        @class(['current' => $tab === $key])>
                    <x-ui.icon :name="$item['icon']" :size="16" />
                    {{ $item['label'] }}
                </button>
            @endforeach
        </nav>

        <div class="settings-body">
            @include('profile.tabs.'.$tab)
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Przełączniki (switch) oparte na ukrytym checkboksie
        document.querySelectorAll('[data-switch] input[type=checkbox]').forEach((input) => {
            input.addEventListener('change', () => input.closest('[data-switch]').classList.toggle('on', input.checked));
        });
    </script>
@endpush
