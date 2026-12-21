@extends('layouts.nestly')

@section('title', 'Zostań gospodarzem')
@section('route', 'become-host')

@php
    $photo = fn (string $id) => 'https://images.unsplash.com/'.$id.'?crop=entropy&cs=tinysrgb&fit=crop&fm=jpg&q=80&w=900&h=680';
    $commission = (float) \App\Models\Setting::get('commission', 10);
    $minPrice = 50;
    $reviewNewListings = true;
    $exampleEarnings = (int) round(400 * 20 * (1 - $commission / 100));

    $kinds = [
        [
            'slug' => 'hotel',
            'label' => 'Hotel lub pensjonat',
            'text' => 'Wiele pokoi, recepcja i zespół',
            'icon' => 'door',
            'photo' => $photo('photo-1536376072261-38c75010e6c9'),
        ],
        [
            'slug' => 'dom',
            'label' => 'Dom lub willa',
            'text' => 'Cały dom tylko dla gości',
            'icon' => 'home',
            'photo' => $photo('photo-1772475385317-09f9ef320474'),
        ],
        [
            'slug' => 'apartament',
            'label' => 'Apartament',
            'text' => 'Mieszkanie, loft lub studio',
            'icon' => 'building',
            'photo' => $photo('photo-1781249144235-7dff19f6e7db'),
        ],
        [
            'slug' => 'pokoj',
            'label' => 'Pokój',
            'text' => 'Pokój w Twoim lokalu',
            'icon' => 'bed',
            'photo' => $photo('photo-1781249144275-c04daed37031'),
        ],
    ];

    $steps = [
        ['edit', 'Opisz obiekt', 'Kreator przeprowadzi Cię przez lokalizację, udogodnienia i zdjęcia.'],
        ['wallet', 'Ustal cenę', 'Minimalna cena za noc to '.number_format($minPrice, 0, ',', ' ').' zł. Podpowiemy stawkę rynkową.'],
        [
            'shield',
            $reviewNewListings ? 'Weryfikacja' : 'Publikacja',
            $reviewNewListings
                ? 'Nasz zespół sprawdzi ofertę przed publikacją.'
                : 'Oferta od razu trafia do wyszukiwarki.',
        ],
        ['home', 'Zarządzaj', 'Przełączaj się między Podróżuj a Zarządzaj jednym kliknięciem.'],
    ];

    $hasHosting = auth()->user()?->canAccessHotelPanel() ?? false;

    // T85 – weryfikacja gospodarza
    $authUser = auth()->user();
    $isHost = $authUser?->hasPermission(\App\Enums\UserPermission::Administrator, \App\Enums\UserPermission::Owner) ?? false;
    $needsVerification = $authUser && ! $isHost;
    $isPrivateHost = $authUser?->isPrivateHost() ?? false;
@endphp

@section('content')
    <main class="become-host">
        <section class="become-hero">
            <div>
                <span class="eyebrow">Zostań gospodarzem</span>
                <h1>Zacznij zarabiać na swoim miejscu</h1>
                <p>
                    Dodaj hotel, dom, apartament albo pojedynczy pokój. Najpierw zweryfikuj konto –
                    jako osoba prywatna albo firma z NIP. Po akceptacji odblokujesz tryb
                    <strong>Zarządzaj</strong> z rezerwacjami, czatem z gośćmi, raportami i zespołem.
                </p>
                <div class="become-stats">
                    <span>
                        <strong>{{ $commission }}%</strong>
                        <small>prowizji od rezerwacji</small>
                    </span>
                    <span>
                        <strong>{{ number_format($exampleEarnings, 0, ',', ' ') }} zł</strong>
                        <small>miesięcznie przy 20 nocach po {{ number_format(400, 0, ',', ' ') }} zł</small>
                    </span>
                    <span>
                        <strong>0 zł</strong>
                        <small>za dodanie oferty</small>
                    </span>
                </div>
            </div>
            <img src="{{ $photo('photo-1781249144049-dc1f8a2f5292') }}"
                 alt="Jasne wnętrze apartamentu przygotowane dla gości">
        </section>

        @if ($needsVerification)
            @include('host.partials.verification', ['verification' => $verification, 'privateLimit' => $privateLimit])
        @endif

        @if ($isPrivateHost)
            <p class="become-note verify-limit-note">
                <x-ui.icon name="info" :size="15" />
                Jesteś zweryfikowany jako <strong>osoba prywatna</strong>: możesz dodać do {{ $privateLimit }} obiektów
                (dom, apartament, pokój). Hotel może dodać tylko zweryfikowana firma.
            </p>
        @endif

        <h2 class="become-title">Co chcesz wynająć?</h2>
        {{-- Formularze jako elementy siatki (display:contents psuje submit w części przeglądarek) --}}
        <style>
            .become-kinds form {
                margin: 0;
                min-width: 0;
            }
            .become-kinds form > button {
                width: 100%;
            }
            .become-kinds form.kind-locked > button {
                opacity: 0.5;
                cursor: not-allowed;
                filter: grayscale(0.6);
            }
        </style>
        <div class="become-kinds">
            @foreach ($kinds as $kind)
                @php($kindLocked = $isHost && ! in_array($kind['slug'], $allowedTypes ?? [], true))
                <form method="POST" action="{{ route('become-host.store') }}" @class(['kind-locked' => $kindLocked])
                      @if ($kindLocked) title="Tylko dla gospodarzy zweryfikowanych jako firma" @endif>
                    @csrf
                    <input type="hidden" name="type" value="{{ $kind['slug'] }}">
                    <button type="submit" @disabled($kindLocked)>
                        <img src="{{ $kind['photo'] }}" alt="">
                        <span class="become-kind-body">
                            <span class="menu-icon"><x-ui.icon :name="$kind['icon']" :size="18" /></span>
                            <span>
                                <strong>{{ $kind['label'] }}</strong>
                                <small>{{ $kindLocked ? 'Wymaga weryfikacji firmy (NIP)' : $kind['text'] }}</small>
                            </span>
                            <x-ui.icon name="right" :size="18" />
                        </span>
                    </button>
                </form>
            @endforeach
        </div>

        <div class="become-steps">
            @foreach ($steps as $index => [$icon, $title, $text])
                <div>
                    <span class="step-no">{{ $index + 1 }}</span>
                    <x-ui.icon :name="$icon" :size="18" />
                    <strong>{{ $title }}</strong>
                    <small>{{ $text }}</small>
                </div>
            @endforeach
        </div>

        @if ($hasHosting)
            <p class="become-note">
                Masz już konto gospodarza.
                <a href="{{ route('manage.hotels.index') }}" class="text-link">Przejdź do zarządzania</a>
            </p>
        @endif
    </main>
@endsection
