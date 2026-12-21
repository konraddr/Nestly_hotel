@extends('manage.wizard._layout')

@section('step')
    <p class="muted wizard-lead">
        Dodaj zdjęcia obiektu. Pierwsze zdjęcie będzie okładką. Maks. {{ \App\Http\Controllers\PropertyWizardFinishController::MAX_PHOTOS }} plików JPG lub PNG.
    </p>

    <label class="dropzone" data-wizard-dropzone>
        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/jpg" multiple data-wizard-photos>
        <x-ui.icon name="upload" :size="26" />
        <strong>Przeciągnij zdjęcia lub kliknij, aby wybrać</strong>
        <small>JPG lub PNG. Po wyborze pliki zapiszą się od razu.</small>
    </label>
    @error('photos')<small class="field-error">{{ $message }}</small>@enderror
    @error('photos.*')<small class="field-error">{{ $message }}</small>@enderror

    @if (count($photos))
        <div class="photo-grid">
            @foreach ($photos as $index => $filename)
                <div class="photo-thumb">
                    <img src="{{ $photoUrls[$filename] }}" alt="Zdjęcie {{ $index + 1 }}">
                    @if ($index === 0)
                        <span class="cover-tag">Okładka</span>
                    @endif
                    <div>
                        @if ($index > 0)
                            <button type="submit" name="photo_action" value="cover" formaction="{{ route('manage.wizard.finish.save', ['step' => 4]) }}"
                                    onclick="this.form.photo.value='{{ $filename }}'"
                                    aria-label="Ustaw jako okładkę" title="Ustaw jako okładkę" formnovalidate>
                                <x-ui.icon name="star" :size="13" />
                            </button>
                            <button type="submit" name="photo_action" value="left"
                                    onclick="this.form.photo.value='{{ $filename }}'"
                                    aria-label="Przesuń w lewo" title="Przesuń w lewo" formnovalidate>
                                <x-ui.icon name="left" :size="13" />
                            </button>
                        @endif
                        @if ($index < count($photos) - 1)
                            <button type="submit" name="photo_action" value="right"
                                    onclick="this.form.photo.value='{{ $filename }}'"
                                    aria-label="Przesuń w prawo" title="Przesuń w prawo" formnovalidate>
                                <x-ui.icon name="right" :size="13" />
                            </button>
                        @endif
                        <button type="submit" name="photo_action" value="delete"
                                onclick="this.form.photo.value='{{ $filename }}'"
                                aria-label="Usuń zdjęcie" title="Usuń zdjęcie" formnovalidate>
                            <x-ui.icon name="trash" :size="13" />
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <input type="hidden" name="photo" value="">
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.querySelector('[data-wizard-photos]');
            const zone = document.querySelector('[data-wizard-dropzone]');
            if (!input) return;

            input.addEventListener('change', function () {
                if (input.files && input.files.length) {
                    input.form.submit();
                }
            });

            if (!zone) return;
            zone.addEventListener('dragover', function (event) {
                event.preventDefault();
            });
            zone.addEventListener('drop', function (event) {
                event.preventDefault();
                if (!event.dataTransfer || !event.dataTransfer.files.length) return;
                input.files = event.dataTransfer.files;
                input.form.submit();
            });
        });
    </script>
@endpush
