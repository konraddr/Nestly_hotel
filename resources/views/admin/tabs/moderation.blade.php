@php
    use App\Enums\HotelStatus;

    $status = $data['status'];
    $counts = $data['counts'];
    $money = fn ($amount) => number_format((float) $amount, 0, ',', ' ').' zł';
@endphp

<section class="panel">
    <div class="panel-head">
        <div class="segmented small">
            @foreach ([
                HotelStatus::Pending->value => 'Do weryfikacji',
                HotelStatus::Published->value => 'Opublikowane',
                HotelStatus::Blocked->value => 'Zablokowane',
            ] as $value => $label)
                <a href="{{ route('manage.admin.index', ['tab' => 'moderation', 'status' => $value]) }}"
                   class="{{ $status === $value ? 'current' : '' }}">
                    {{ $label }} ({{ $counts[$value] ?? 0 }})
                </a>
            @endforeach
        </div>
        <span class="muted small">
            {{ $data['reviewNewListings'] ? 'Nowe oferty trafiają do weryfikacji' : 'Nowe oferty czekają na zatwierdzenie administratora' }}
        </span>
    </div>

    @if ($data['hotels']->isEmpty())
        <x-ui.empty
            icon="check"
            :title="$status === HotelStatus::Pending->value ? 'Kolejka moderacji jest pusta' : 'Brak ofert w tym statusie'"
            :text="$status === HotelStatus::Pending->value ? 'Nowe oferty pojawią się tutaj przed publikacją.' : null"
        />
    @else
        <div class="mod-list">
            @foreach ($data['hotels'] as $hotel)
                @php
                    $photo = $hotel->photos->first();
                    $photosCount = (int) $hotel->photos_count;
                    $descriptionOk = mb_strlen((string) $hotel->description) >= 40;
                    $price = $hotel->min_price !== null ? (float) $hotel->min_price : null;
                    $priceOk = $price !== null && $price >= $data['minPrice'];
                    $kind = $hotel->property_type?->label() ?? 'Obiekt';
                @endphp
                <article class="mod-card">
                    @if ($photo)
                        <img src="{{ $photo->url() }}" alt="">
                    @else
                        <span class="mod-photo-placeholder" aria-hidden="true">
                            <x-ui.icon name="building" :size="22" />
                        </span>
                    @endif
                    <div class="mod-info">
                        <strong>{{ $hotel->name }}</strong>
                        <small>
                            <x-ui.icon name="pin" :size="12" />
                            {{ $hotel->city }} · {{ $kind }}
                            @if ($price !== null)
                                · {{ $money($price) }}/noc
                            @endif
                        </small>
                        <small>
                            <x-ui.icon name="user" :size="12" />
                            {{ $hotel->owner?->name ?? 'Brak gospodarza' }}
                            · {{ $photosCount }} {{ $photosCount === 1 ? 'zdjęcie' : 'zdjęć' }}
                            · {{ $hotel->amenities_count }} udogodnień
                        </small>
                        <div class="mod-checks">
                            <span class="{{ $photosCount >= 3 ? 'ok' : 'bad' }}">
                                <x-ui.icon :name="$photosCount >= 3 ? 'check' : 'alert'" :size="12" />
                                Zdjęcia
                            </span>
                            <span class="{{ $descriptionOk ? 'ok' : 'bad' }}">
                                <x-ui.icon :name="$descriptionOk ? 'check' : 'alert'" :size="12" />
                                Opis
                            </span>
                            <span class="{{ $priceOk ? 'ok' : 'bad' }}">
                                <x-ui.icon :name="$priceOk ? 'check' : 'alert'" :size="12" />
                                Cena
                            </span>
                        </div>
                    </div>
                    <div class="mod-actions">
                        <x-ui.button variant="ghost" size="small" icon="eye" href="{{ route('hotels.show', $hotel) }}">
                            Podgląd
                        </x-ui.button>
                        @if ($hotel->status !== HotelStatus::Published)
                            <form method="POST" action="{{ route('manage.admin.moderation.approve', $hotel) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <x-ui.button type="submit" size="small" icon="check">Zatwierdź</x-ui.button>
                            </form>
                        @endif
                        @if ($hotel->status !== HotelStatus::Blocked)
                            <form method="POST" action="{{ route('manage.admin.moderation.block', $hotel) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <x-ui.button type="submit" variant="danger" size="small" icon="lock">Zablokuj</x-ui.button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
