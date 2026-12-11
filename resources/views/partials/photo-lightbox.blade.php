{{--
    Lightbox zdjęć w stylu makiety (ListingDetail.tsx) – T48, Piotr.
    Parametry:
      $lightboxId – identyfikator galerii (domyślnie „hotel-photos”),
      $photos     – kolekcja modeli Photo albo tablica adresów URL.
    Otwieranie: dowolny element z data-lightbox-open="{id}" i opcjonalnie data-lightbox-index="0".
--}}
@php
    $lightboxId = $lightboxId ?? 'hotel-photos';
    $lightboxPhotos = collect($photos ?? [])
        ->map(fn ($photo) => is_string($photo) ? $photo : $photo->url())
        ->values();
@endphp

@if ($lightboxPhotos->isNotEmpty())
    <div class="lightbox"
         data-lightbox="{{ $lightboxId }}"
         data-photos="{{ $lightboxPhotos->toJson() }}"
         role="dialog"
         aria-modal="true"
         aria-label="Galeria zdjęć"
         hidden>
        <button type="button" class="icon-only light lightbox-close" data-lightbox-close aria-label="Zamknij">
            <x-ui.icon name="close" :size="20" />
        </button>
        @if ($lightboxPhotos->count() > 1)
            <button type="button" class="lightbox-nav prev" data-lightbox-prev aria-label="Poprzednie">
                <x-ui.icon name="left" :size="20" />
            </button>
        @endif
        <img src="" alt="" data-lightbox-img>
        @if ($lightboxPhotos->count() > 1)
            <button type="button" class="lightbox-nav next" data-lightbox-next aria-label="Następne">
                <x-ui.icon name="right" :size="20" />
            </button>
        @endif
        <span class="lightbox-count" data-lightbox-count></span>
    </div>
@endif

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let openBox = null;

            function photosOf(box) {
                try {
                    return JSON.parse(box.dataset.photos || '[]');
                } catch (error) {
                    return [];
                }
            }

            function render(box) {
                const photos = photosOf(box);
                const index = parseInt(box.dataset.index || '0', 10);
                const img = box.querySelector('[data-lightbox-img]');
                const count = box.querySelector('[data-lightbox-count]');

                if (!photos.length || !img) {
                    return;
                }

                img.src = photos[index];
                img.alt = 'Zdjęcie ' + (index + 1) + ' z ' + photos.length;

                if (count) {
                    count.textContent = (index + 1) + ' / ' + photos.length;
                }
            }

            function show(box, index) {
                const photos = photosOf(box);

                if (!photos.length) {
                    return;
                }

                box.dataset.index = String(Math.min(Math.max(index, 0), photos.length - 1));
                box.hidden = false;
                document.body.style.overflow = 'hidden';
                openBox = box;
                render(box);
                box.querySelector('[data-lightbox-close]')?.focus();
            }

            function move(box, delta) {
                const photos = photosOf(box);
                const index = parseInt(box.dataset.index || '0', 10);

                box.dataset.index = String((index + delta + photos.length) % photos.length);
                render(box);
            }

            function close(box) {
                box.hidden = true;
                document.body.style.overflow = '';
                openBox = null;
            }

            document.addEventListener('click', function (event) {
                const trigger = event.target.closest('[data-lightbox-open]');

                if (trigger) {
                    const box = document.querySelector('[data-lightbox="' + trigger.dataset.lightboxOpen + '"]');

                    if (box) {
                        event.preventDefault();
                        show(box, parseInt(trigger.dataset.lightboxIndex || '0', 10));
                    }

                    return;
                }

                const box = event.target.closest('[data-lightbox]');

                if (!box) {
                    return;
                }

                if (event.target.closest('[data-lightbox-prev]')) {
                    move(box, -1);
                } else if (event.target.closest('[data-lightbox-next]')) {
                    move(box, 1);
                } else if (event.target.closest('[data-lightbox-close]') || !event.target.closest('[data-lightbox-img]')) {
                    close(box);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (!openBox) {
                    return;
                }

                if (event.key === 'Escape') {
                    close(openBox);
                } else if (event.key === 'ArrowLeft') {
                    move(openBox, -1);
                } else if (event.key === 'ArrowRight') {
                    move(openBox, 1);
                }
            });
        });
    </script>
@endPushOnce
