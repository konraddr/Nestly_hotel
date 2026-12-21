{{--
    Pasek miniatur zdjęć (T87: bez Bootstrapa – przewijany poziomo, wygląd Nestly).
    Parametry: $photos, $altPrefix (opcjonalnie), $enlargeOnClick (otwiera lightbox Nestly), $lightboxId.
--}}
@php
    $altPrefix = $altPrefix ?? 'Zdjęcie';
    $lightboxId = $lightboxId ?? ('photos-'.uniqid());
    $enlarge = $enlargeOnClick ?? false;
@endphp

@if ($photos->isNotEmpty())
    <div class="photo-strip" aria-label="Podgląd zdjęć">
        @foreach ($photos as $photo)
            @if ($enlarge)
                <button type="button" class="photo-strip-item" data-lightbox-open="{{ $lightboxId }}" data-lightbox-index="{{ $loop->index }}">
                    <img src="{{ $photo->url() }}" alt="{{ $altPrefix }} {{ $loop->iteration }}" loading="lazy">
                </button>
            @else
                <span class="photo-strip-item">
                    <img src="{{ $photo->url() }}" alt="{{ $altPrefix }} {{ $loop->iteration }}" loading="lazy">
                </span>
            @endif
        @endforeach
    </div>

    @if ($enlarge)
        @include('partials.photo-lightbox', ['lightboxId' => $lightboxId, 'photos' => $photos])
    @endif
@endif
