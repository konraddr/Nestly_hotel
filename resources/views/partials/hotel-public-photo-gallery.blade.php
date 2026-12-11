{{-- Galeria obiektu w stylu makiety: 1 duże + 2 małe zdjęcia i „Pokaż wszystkie zdjęcia” (T48, Piotr) --}}
@php
    $hotel->loadMissing('photos');
    $galleryPhotos = $hotel->photos;
    $galleryPreview = $galleryPhotos->take(3);
@endphp

@if ($galleryPhotos->isNotEmpty())
    <div class="gallery count-{{ $galleryPreview->count() }}">
        @foreach ($galleryPreview as $photo)
            <button type="button"
                    class="gallery-item g{{ $loop->index }}"
                    data-lightbox-open="hotel-photos"
                    data-lightbox-index="{{ $loop->index }}">
                <img src="{{ $photo->url() }}" alt="{{ $hotel->name }}, zdjęcie {{ $loop->iteration }}"
                     @if (! $loop->first) loading="lazy" @endif>
            </button>
        @endforeach
        <button type="button" class="gallery-all" data-lightbox-open="hotel-photos" data-lightbox-index="0">
            <x-ui.icon name="grid" :size="15" />
            Pokaż wszystkie zdjęcia ({{ $galleryPhotos->count() }})
        </button>
    </div>

    @include('partials.photo-lightbox', ['lightboxId' => 'hotel-photos', 'photos' => $galleryPhotos])
@else
    <div class="gallery-empty">
        <x-ui.icon name="image" :size="26" />
        <span>Gospodarz nie dodał jeszcze zdjęć tego obiektu.</span>
    </div>
@endif
