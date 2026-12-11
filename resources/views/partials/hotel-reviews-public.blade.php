{{-- Opinie gości w stylu makiety: średnia, paski ocen i lista opinii (T48, Piotr) --}}
@php
    $reviewCount = $hotelReviews->count();
    $reviewAverage = $reviewCount > 0 ? (float) $hotelReviews->avg('rating') : null;
    $ratingBars = collect([5, 4, 3, 2, 1])->map(function (int $stars) use ($hotelReviews, $reviewCount) {
        $count = $hotelReviews->where('rating', $stars)->count();

        return [
            'label' => $stars.' '.($stars === 1 ? 'gwiazdka' : ($stars < 5 ? 'gwiazdki' : 'gwiazdek')),
            'count' => $count,
            'percent' => $reviewCount > 0 ? round($count / $reviewCount * 100) : 0,
        ];
    });
    $reviewWord = match (true) {
        $reviewCount === 1 => 'opinia',
        $reviewCount % 10 >= 2 && $reviewCount % 10 <= 4 && ($reviewCount % 100 < 10 || $reviewCount % 100 >= 20) => 'opinie',
        default => 'opinii',
    };
    $initialsOf = fn (?string $name) => collect(preg_split('/\s+/', trim((string) $name)))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('') ?: '?';
@endphp

<section class="detail-section" id="opinie">
    <div class="detail-section-head">
        <h3>
            <x-ui.icon name="star" :size="18" />
            @if ($reviewAverage !== null)
                {{ number_format($reviewAverage, 2, ',', ' ') }} · {{ $reviewCount }} {{ $reviewWord }}
            @else
                Opinie gości
            @endif
        </h3>
        <div class="review-actions">
            @auth
                @if ($userReview)
                    <x-ui.button variant="ghost" size="small" icon="edit"
                                 href="{{ route('manage.hotels.reviews.edit', [$hotel, $userReview]) }}">
                        Edytuj swoją opinię
                    </x-ui.button>
                @else
                    <x-ui.button variant="primary" size="small" icon="star"
                                 href="{{ route('manage.hotels.reviews.create', $hotel) }}">
                        Dodaj opinię
                    </x-ui.button>
                @endif
            @else
                <x-ui.button variant="ghost" size="small" href="{{ route('login') }}">
                    Zaloguj się, aby dodać opinię
                </x-ui.button>
            @endauth
        </div>
    </div>

    @if ($reviewCount > 0)
        <div class="score-bars">
            @foreach ($ratingBars as $bar)
                <div>
                    <span>{{ $bar['label'] }}</span>
                    <i><b style="width: {{ $bar['percent'] }}%"></b></i>
                    <strong>{{ $bar['count'] }}</strong>
                </div>
            @endforeach
        </div>

        <div class="review-list">
            @foreach ($hotelReviews as $review)
                <article>
                    <div>
                        <span class="avatar">{{ $initialsOf($review->user?->name) }}</span>
                        <span>
                            <strong>{{ $review->user?->name ?? 'Gość' }}</strong>
                            <small>{{ $review->created_at?->format('d.m.Y') }} · ocena {{ $review->rating }}/5</small>
                        </span>
                    </div>
                    <p>{{ $review->comment }}</p>
                    @if (! auth()->check() || auth()->id() !== $review->user_id)
                        <form class="review-report" action="{{ route('hotels.reviews.report', [$hotel, $review]) }}" method="POST"
                              onsubmit="return confirm('Zgłosić tę opinię administratorowi?');">
                            @csrf
                            <button type="submit">
                                <x-ui.icon name="flag" :size="13" />
                                Zgłoś opinię
                            </button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
    @else
        <x-ui.empty icon="star" title="Brak opinii" text="Bądź pierwszą osobą, która oceni ten obiekt." />
    @endif
</section>
