{{-- T86 – gospodarze: blokada konta i włączanie / wyłączanie obiektów; dane: App\Admin\Tabs\HostsTab --}}
@php
    use App\Enums\HotelStatus;

    $hosts = $data['hosts'];
    $verifications = $data['verifications'];
    $q = $data['q'];
    $statusColor = fn (?HotelStatus $status) => match ($status) {
        HotelStatus::Published => 'green',
        HotelStatus::Pending => 'amber',
        HotelStatus::Blocked => 'red',
        default => 'gray',
    };
@endphp

<section class="panel">
    <div class="panel-head team-toolbar">
        <form method="GET" action="{{ route('manage.admin.index') }}" class="inbox-search">
            <input type="hidden" name="tab" value="hosts">
            <x-ui.icon name="search" :size="16" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Szukaj gospodarza lub obiektu" autocomplete="off">
        </form>
        <span class="muted small">
            {{ $hosts->count() }} gospodarzy · zablokowanych: {{ $data['bannedHosts'] }} · wyłączonych obiektów: {{ $data['blockedHotels'] }}
        </span>
    </div>

    @if ($hosts->isEmpty())
        <x-ui.empty icon="users" title="Brak gospodarzy"
                    :text="$q !== '' ? 'Nikt nie pasuje do wyszukiwania.' : 'Gospodarze pojawią się tu po weryfikacji.'" />
    @else
        <div class="host-list">
            @foreach ($hosts as $host)
                @php
                    $banned = $host->isBanned();
                    $verification = $verifications->get($host->id);
                    $fullName = trim($host->name.' '.($host->last_name ?? '')) ?: $host->email;
                @endphp
                <article @class(['host-item', 'is-banned' => $banned])>
                    <header class="host-head">
                        <div>
                            <h3>{{ $verification?->company_name ?: $fullName }}</h3>
                            <span class="muted small">
                                {{ $host->email }}
                                · {{ $verification ? $verification->typeLabel().($verification->nip ? ', NIP '.$verification->formattedNip() : '') : 'bez wniosku (konto sprzed weryfikacji)' }}
                                · obiektów: {{ $host->ownedHotels->count() }}
                            </span>
                        </div>
                        <div class="host-head-actions">
                            @if ($banned)
                                <x-ui.pill color="red"><i></i>Zablokowany – oferty ukryte</x-ui.pill>
                                <form method="POST" action="{{ route('manage.admin.hosts.toggle', $host) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="q" value="{{ $q }}">
                                    <x-ui.button type="submit" variant="ghost" size="small" icon="check">Odblokuj gospodarza</x-ui.button>
                                </form>
                            @else
                                <x-ui.pill color="green"><i></i>Aktywny</x-ui.pill>
                                <details class="host-action">
                                    <summary class="danger-button small">Zablokuj gospodarza</summary>
                                    <form method="POST" action="{{ route('manage.admin.hosts.toggle', $host) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="q" value="{{ $q }}">
                                        <p class="muted small">Konto zostanie zablokowane, a <strong>wszystkie</strong> jego oferty znikną z katalogu. Istniejące rezerwacje zostają.</p>
                                        <textarea name="reason" maxlength="500" required minlength="5" placeholder="Powód blokady (zobaczy go gospodarz)"></textarea>
                                        <x-ui.button type="submit" variant="danger" size="small">Potwierdź blokadę</x-ui.button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </header>

                    @if ($host->ownedHotels->isEmpty())
                        <p class="muted small host-empty">Brak obiektów.</p>
                    @else
                        <ul class="host-hotels">
                            @foreach ($host->ownedHotels as $hotel)
                                <li>
                                    <span class="host-hotel-name">
                                        <strong>{{ $hotel->name }}</strong>
                                        <small>{{ $hotel->property_type?->label() }} · {{ $hotel->city }}</small>
                                    </span>
                                    <x-ui.pill :color="$statusColor($hotel->status)"><i></i>{{ $hotel->status?->label() }}</x-ui.pill>
                                    <span class="host-hotel-actions">
                                        @if ($hotel->status === HotelStatus::Published && ! $banned)
                                            <a href="{{ route('hotels.show', $hotel) }}" class="text-link" target="_blank">Podgląd</a>
                                        @endif
                                        @if ($hotel->status === HotelStatus::Published)
                                            <details class="host-action">
                                                <summary class="ghost-button small">Wyłącz obiekt</summary>
                                                <form method="POST" action="{{ route('manage.admin.hosts.hotel', $hotel) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="q" value="{{ $q }}">
                                                    <textarea name="reason" maxlength="500" required minlength="5" placeholder="Powód wyłączenia (zobaczy go gospodarz)"></textarea>
                                                    <x-ui.button type="submit" variant="danger" size="small">Wyłącz</x-ui.button>
                                                </form>
                                            </details>
                                        @elseif ($hotel->status === HotelStatus::Blocked)
                                            <form method="POST" action="{{ route('manage.admin.hosts.hotel', $hotel) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="q" value="{{ $q }}">
                                                <x-ui.button type="submit" variant="ghost" size="small" icon="check">Włącz obiekt</x-ui.button>
                                            </form>
                                        @else
                                            <span class="muted small">w trakcie dodawania / weryfikacji</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>
