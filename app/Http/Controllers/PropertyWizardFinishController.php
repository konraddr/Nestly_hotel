<?php

namespace App\Http\Controllers;

use App\Enums\HotelWorkerAccess;
use App\Enums\UserPermission;
use App\Models\Amenity;
use App\Models\Hotel;
use App\Models\Photo;
use App\Services\AmenityInheritanceService;
use App\Services\HotelAccessService;
use App\Services\PhotoUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * T55 – Kreator oferty: kroki 4–6 i tryb edycji (Daniel).
 *
 * Dane są w sesji pod kluczem „property_wizard” (umowa z Piotrem, T54).
 * Zdjęcia tymczasowe: storage/app/wizard/{session_id}, nazwy w sesji „photos”.
 */
class PropertyWizardFinishController extends Controller
{
    public const MAX_PHOTOS = 10;

    public function __construct(
        private readonly AmenityInheritanceService $amenityService,
        private readonly HotelAccessService $hotelAccess,
        private readonly PhotoUploadService $photoUploadService,
    ) {}

    public function show(Request $request, int $step): View|RedirectResponse
    {
        $wizard = $this->wizard($request);
        $reachable = $this->reachableStep($wizard);

        if ($step > $reachable) {
            return $this->redirectToStep($reachable)
                ->with('status', 'Najpierw uzupełnij poprzednie kroki kreatora.');
        }

        $amenities = Amenity::query()
            ->whereIn('id', array_keys($wizard['amenities'] ?? []))
            ->orderBy('name')
            ->get();

        return view('manage.wizard.step-'.$step, [
            'step' => $step,
            'steps' => PropertyWizardController::STEPS,
            'stepTitle' => match ($step) {
                4 => 'Dodaj zdjęcia obiektu',
                5 => 'Opisz ofertę i ustal cenę',
                6 => 'Sprawdź i opublikuj',
            },
            'wizard' => $wizard,
            'reachableStep' => $reachable,
            'wizardAction' => $step === 6
                ? route('manage.wizard.publish')
                : route('manage.wizard.finish.save', ['step' => $step]),
            'wizardBackUrl' => $step === 4
                ? route('manage.wizard.step', ['step' => 3])
                : route('manage.wizard.finish.step', ['step' => $step - 1]),
            'photos' => $this->photos($wizard),
            'photoUrls' => collect($this->photos($wizard))
                ->mapWithKeys(fn (string $name) => [$name => route('manage.wizard.finish.photo', $name)])
                ->all(),
            'amenities' => $amenities,
            'suggestedPrice' => $this->suggestedPrice($wizard),
        ]);
    }

    public function save(Request $request, int $step): RedirectResponse
    {
        $wizard = $this->wizard($request);
        $reachable = $this->reachableStep($wizard);

        if ($step > $reachable) {
            return $this->redirectToStep($reachable)
                ->with('status', 'Najpierw uzupełnij poprzednie kroki kreatora.');
        }

        $direction = (string) $request->input('direction', 'next');

        if ($step === 4) {
            if ($request->hasFile('photos') || $request->filled('photo_action')) {
                $this->handlePhotoAction($request);

                return redirect()->route('manage.wizard.finish.step', ['step' => 4]);
            }

            if (in_array($direction, ['back', 'exit'], true)) {
                return $this->leaveStep($direction, $step);
            }

            if ($this->photos($this->wizard($request)) === []) {
                return redirect()
                    ->route('manage.wizard.finish.step', ['step' => 4])
                    ->withErrors(['photos' => 'Dodaj co najmniej jedno zdjęcie obiektu.']);
            }

            return redirect()->route('manage.wizard.finish.step', ['step' => 5]);
        }

        if ($step === 5) {
            $validator = Validator::make(
                $request->all(),
                $this->step5Rules(),
                $this->step5Messages(),
                $this->step5Attributes(),
            );

            if (in_array($direction, ['back', 'exit'], true)) {
                $this->store($request, $this->normalizeStep5($validator->valid()));

                return $this->leaveStep($direction, $step);
            }

            $this->store($request, $this->normalizeStep5($validator->validate()));

            return redirect()->route('manage.wizard.finish.step', ['step' => 6]);
        }

        return redirect()->route('manage.wizard.finish.step', ['step' => 6]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $wizard = $this->wizard($request);
        $reachable = $this->reachableStep($wizard);

        if ($reachable < 6) {
            return $this->redirectToStep($reachable)
                ->with('status', 'Uzupełnij wszystkie kroki przed publikacją.');
        }

        $isEdit = filled($wizard['hotel_id'] ?? null);
        $hotel = null;

        // T85: ograniczenia osoby prywatnej (typ obiektu i limit) przy dodawaniu nowego obiektu
        if (! $isEdit) {
            $user = $request->user();
            if (! in_array($wizard['property_type'] ?? null, $user->allowedPropertyTypes(), true)) {
                return redirect()
                    ->route('manage.wizard.step', ['step' => 1])
                    ->with('error', 'Hotel może dodać tylko gospodarz zweryfikowany jako firma (z NIP).');
            }
            if ($user->reachedPropertyLimit()) {
                return redirect()
                    ->route('manage.hotels.index')
                    ->with('error', 'Jako osoba prywatna możesz mieć najwyżej '.\App\Models\HostVerification::PRIVATE_LIMIT.' obiekty.');
            }
        }

        if ($isEdit) {
            $hotel = Hotel::query()->findOrFail($wizard['hotel_id']);
            $this->hotelAccess->authorizeHotelCapability($request->user(), $hotel, HotelWorkerAccess::Hotel);
        }

        $hotel = DB::transaction(function () use ($request, $wizard, $hotel, $isEdit) {
            $payload = [
                'name' => $wizard['name'],
                'property_type' => $wizard['property_type'],
                'instant_booking' => (bool) ($wizard['instant_booking'] ?? true),
                'cancellation_policy' => $wizard['cancellation_policy'],
                'self_check_in' => (bool) ($wizard['self_check_in'] ?? false),
                'description' => $wizard['description'],
                'city' => $wizard['city'],
                'address' => $wizard['address'],
                'latitude' => $wizard['latitude'],
                'longitude' => $wizard['longitude'],
            ];

            if ($isEdit) {
                $hotel->update($payload);
            } else {
                // T91: przy włączonej moderacji (Ustawienia platformy) nowa oferta czeka na Super Admina
                $needsReview = \App\Models\Setting::get('review_new_listings') == '1'
                    && ! $request->user()->hasPermission(\App\Enums\UserPermission::Administrator);

                $hotel = Hotel::query()->create($payload + [
                    'status' => $needsReview ? \App\Enums\HotelStatus::Pending : \App\Enums\HotelStatus::Published,
                    'owner_id' => $request->user()->id,
                ]);

                $hotel->workers()->syncWithoutDetaching([
                    $request->user()->id => ['permissions' => HotelWorkerAccess::values()],
                ]);

                if ($request->user()->hasPermission(UserPermission::Client)) {
                    $request->user()->update(['permission' => UserPermission::Owner]);
                }
            }

            $roomData = [
                'name' => $wizard['room_name'],
                'description' => $wizard['description'],
                'capacity' => (int) $wizard['capacity'],
                'bedrooms' => (int) ($wizard['bedrooms'] ?? 0),
                'bathrooms' => (int) ($wizard['bathrooms'] ?? 0),
                'price_per_night' => $wizard['price_per_night'],
                'quantity' => (int) $wizard['quantity'],
            ];

            $room = $hotel->rooms()->orderBy('id')->first();

            if ($room) {
                $room->update($roomData);
            } else {
                $room = $hotel->rooms()->create($roomData);
            }

            $amenityPrices = $wizard['amenities'] ?? [];
            $this->amenityService->syncHotelAmenities($hotel, $amenityPrices);
            $this->amenityService->syncRoomAmenities($room->fresh(), $amenityPrices);

            $this->publishPhotos($request, $hotel);

            if ($hotel->photos()->count() === 0) {
                throw new \RuntimeException('Nie udało się zapisać zdjęć obiektu.');
            }

            return $hotel;
        });

        $this->clearWizard($request);

        return redirect()
            ->route('manage.hotels.index')
            ->with('success', $isEdit
                ? 'Obiekt „'.$hotel->name.'” został zaktualizowany.'
                : ($hotel->status === \App\Enums\HotelStatus::Pending
                    ? 'Obiekt „'.$hotel->name.'” został wysłany do weryfikacji. Pojawi się w katalogu po akceptacji administratora.'
                    : 'Obiekt „'.$hotel->name.'” został opublikowany.'));
    }

    public function edit(Request $request, Hotel $hotel): RedirectResponse
    {
        $this->hotelAccess->authorizeHotelCapability($request->user(), $hotel, HotelWorkerAccess::Hotel);

        $hotel->load(['amenities', 'rooms', 'photos']);
        $room = $hotel->rooms->sortBy('id')->first();

        $this->clearTempPhotos($request);
        $request->session()->put(PropertyWizardController::SESSION_KEY, [
            'photo_sid' => $request->session()->getId(),
        ]);

        $photos = [];
        $order = 0;

        foreach ($hotel->photos as $photo) {
            $copied = $this->copyExistingPhoto($request, $photo);
            if ($copied !== null) {
                $photos[] = $copied;
                $order++;
            }
        }

        $amenities = [];
        foreach ($hotel->amenities as $amenity) {
            $amenities[(int) $amenity->id] = (float) $amenity->pivot->price;
        }

        $request->session()->put(PropertyWizardController::SESSION_KEY, [
            'hotel_id' => $hotel->id,
            'property_type' => $hotel->property_type?->value ?? $hotel->property_type,
            'name' => $hotel->name,
            'city' => $hotel->city,
            'address' => $hotel->address,
            'latitude' => $hotel->latitude !== null ? (float) $hotel->latitude : null,
            'longitude' => $hotel->longitude !== null ? (float) $hotel->longitude : null,
            'max_guests' => $room?->capacity ?? 2,
            'bedrooms' => $room?->bedrooms ?? 1,
            'bathrooms' => $room?->bathrooms ?? 1,
            'amenities' => $amenities,
            'instant_booking' => (bool) $hotel->instant_booking,
            'cancellation_policy' => $hotel->cancellation_policy?->value ?? $hotel->cancellation_policy ?? 'elastyczne',
            'self_check_in' => (bool) $hotel->self_check_in,
            'photos' => $photos,
            'description' => $hotel->description ?: ($room?->description ?? ''),
            'room_name' => $room?->name ?? $hotel->name,
            'price_per_night' => $room?->price_per_night,
            'quantity' => $room?->quantity ?? 1,
            'capacity' => $room?->capacity ?? 2,
            'photo_sid' => $request->session()->getId(),
        ]);

        return redirect()->route('manage.wizard.step', ['step' => 1]);
    }

    public function photo(Request $request, string $filename): StreamedResponse
    {
        $wizard = $this->wizard($request);
        abort_unless(in_array($filename, $this->photos($wizard), true), 404);

        $path = $this->tempPath($request, $filename);
        abort_unless($this->tempDisk()->exists($path), 404);

        return $this->tempDisk()->response($path);
    }

    private function handlePhotoAction(Request $request): void
    {
        $action = (string) $request->input('photo_action', '');
        $wizard = $this->wizard($request);
        $photos = $this->photos($wizard);

        if ($request->hasFile('photos')) {
            $files = $request->file('photos');
            $files = is_array($files) ? $files : [$files];

            Validator::make(
                ['photos' => $files],
                [
                    'photos' => ['array', 'max:'.self::MAX_PHOTOS],
                    'photos.*' => [
                        File::image()
                            ->types(config('photos.allowed_mimes', ['jpeg', 'jpg', 'png']))
                            ->max((int) config('photos.max_size_kb', 5120)),
                    ],
                ],
                [
                    'photos.*.image' => 'Każdy plik musi być zdjęciem.',
                    'photos.*.max' => 'Zdjęcie nie może być większe niż :max kilobajtów.',
                ],
            )->validate();

            foreach ($files as $file) {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    continue;
                }
                if (count($photos) >= self::MAX_PHOTOS) {
                    break;
                }
                $photos[] = $this->storeTempPhoto($request, $file);
            }

            $this->store($request, ['photos' => array_values($photos)]);

            return;
        }

        if ($action === '') {
            return;
        }

        $filename = (string) $request->input('photo');

        if (! in_array($filename, $photos, true)) {
            return;
        }

        $index = array_search($filename, $photos, true);

        if ($action === 'delete') {
            $this->tempDisk()->delete($this->tempPath($request, $filename));
            unset($photos[$index]);
        } elseif ($action === 'cover' && $index > 0) {
            unset($photos[$index]);
            array_unshift($photos, $filename);
        } elseif ($action === 'left' && $index > 0) {
            [$photos[$index - 1], $photos[$index]] = [$photos[$index], $photos[$index - 1]];
        } elseif ($action === 'right' && $index < count($photos) - 1) {
            [$photos[$index + 1], $photos[$index]] = [$photos[$index], $photos[$index + 1]];
        }

        $this->store($request, ['photos' => array_values($photos)]);
    }

    private function storeTempPhoto(Request $request, UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $name = Str::uuid()->toString().'.'.$ext;
        $this->tempDisk()->put($this->tempPath($request, $name), $file->get());

        return $name;
    }

    private function copyExistingPhoto(Request $request, Photo $photo): ?string
    {
        $disk = Storage::disk($this->photoUploadService->disk());
        if (! $disk->exists($photo->storagePath())) {
            return null;
        }

        $name = Str::uuid()->toString().'.'.$photo->file_type;
        $this->tempDisk()->put($this->tempPath($request, $name), $disk->get($photo->storagePath()));

        return $name;
    }

    private function publishPhotos(Request $request, Hotel $hotel): void
    {
        foreach ($hotel->photos()->get() as $photo) {
            $this->photoUploadService->delete($photo);
        }

        $order = 1;
        foreach ($this->photos($this->wizard($request)) as $filename) {
            $full = storage_path('app/'.$this->tempPath($request, $filename));
            if (! is_file($full)) {
                continue;
            }

            $uploaded = new UploadedFile($full, $filename, mime_content_type($full) ?: 'image/jpeg', null, true);
            $this->photoUploadService->upload($uploaded, $hotel, $order);
            $order++;
        }
    }

    private function leaveStep(string $direction, int $step): RedirectResponse
    {
        if ($direction === 'exit') {
            return redirect()
                ->route('manage.hotels.index')
                ->with('status', 'Postęp kreatora został zapisany. Możesz wrócić do niego w każdej chwili.');
        }

        return $this->redirectToStep($step - 1);
    }

    private function redirectToStep(int $step): RedirectResponse
    {
        if ($step <= 3) {
            return redirect()->route('manage.wizard.step', ['step' => max(1, $step)]);
        }

        return redirect()->route('manage.wizard.finish.step', ['step' => min(6, $step)]);
    }

    private function wizard(Request $request): array
    {
        return (array) $request->session()->get(PropertyWizardController::SESSION_KEY, []);
    }

    private function store(Request $request, array $data): void
    {
        $request->session()->put(
            PropertyWizardController::SESSION_KEY,
            array_merge($this->wizard($request), $data),
        );
    }

    /** @return list<string> */
    private function photos(array $wizard): array
    {
        return array_values(array_filter((array) ($wizard['photos'] ?? []), fn ($name) => is_string($name) && $name !== ''));
    }

    private function reachableStep(array $wizard): int
    {
        if (blank($wizard['property_type'] ?? null)) {
            return 1;
        }

        foreach (['name', 'city', 'address', 'latitude', 'longitude', 'max_guests', 'bedrooms', 'bathrooms', 'cancellation_policy'] as $field) {
            if (blank($wizard[$field] ?? null)) {
                return 2;
            }
        }

        if (! array_key_exists('amenities', $wizard)) {
            return 3;
        }

        if ($this->photos($wizard) === []) {
            return 4;
        }

        foreach (['description', 'room_name', 'price_per_night', 'quantity', 'capacity'] as $field) {
            if (blank($wizard[$field] ?? null) && ($wizard[$field] ?? null) !== 0 && ($wizard[$field] ?? null) !== 0.0) {
                return 5;
            }
        }

        return 6;
    }

    private function step5Rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:40', 'max:5000'],
            'room_name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'price_per_night' => ['required', 'numeric', 'min:'.(float) \App\Models\Setting::get('min_price', 50), 'max:100000'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    private function step5Messages(): array
    {
        return [
            'required' => 'Pole „:attribute” jest wymagane.',
            'string' => 'Pole „:attribute” musi być tekstem.',
            'max.string' => 'Pole „:attribute” może mieć maksymalnie :max znaków.',
            'integer' => 'Pole „:attribute” musi być liczbą całkowitą.',
            'numeric' => 'Pole „:attribute” musi być liczbą.',
            'min.numeric' => 'Pole „:attribute” musi wynosić co najmniej :min.',
            'min.integer' => 'Pole „:attribute” musi wynosić co najmniej :min.',
        ];
    }

    private function step5Attributes(): array
    {
        return [
            'description' => 'opis',
            'room_name' => 'nazwa pokoju',
            'capacity' => 'pojemność',
            'price_per_night' => 'cena za noc',
            'quantity' => 'liczba pokoi',
        ];
    }

    private function normalizeStep5(array $input): array
    {
        $data = [];

        if (array_key_exists('description', $input)) {
            $data['description'] = trim((string) $input['description']);
        }
        if (array_key_exists('room_name', $input)) {
            $data['room_name'] = trim((string) $input['room_name']);
        }
        if (array_key_exists('capacity', $input) && $input['capacity'] !== null && $input['capacity'] !== '') {
            $data['capacity'] = (int) $input['capacity'];
        }
        if (array_key_exists('price_per_night', $input) && $input['price_per_night'] !== null && $input['price_per_night'] !== '') {
            $data['price_per_night'] = round((float) $input['price_per_night'], 2);
        }
        if (array_key_exists('quantity', $input) && $input['quantity'] !== null && $input['quantity'] !== '') {
            $data['quantity'] = (int) $input['quantity'];
        }

        return $data;
    }

    private function suggestedPrice(array $wizard): int
    {
        $base = match ($wizard['property_type'] ?? 'apartament') {
            'hotel' => 420,
            'dom' => 480,
            'pokoj' => 210,
            default => 330,
        };

        $price = $base + ((int) ($wizard['bedrooms'] ?? 1) * 40);
        if (str_contains(mb_strtolower((string) ($wizard['city'] ?? '')), 'warszawa')) {
            $price += 40;
        }

        return (int) (round($price / 10) * 10);
    }

    private function tempDisk()
    {
        return Storage::build([
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
        ]);
    }

    private function tempDir(Request $request): string
    {
        $wizard = $this->wizard($request);
        $sid = $wizard['photo_sid'] ?? $request->session()->getId();

        if (($wizard['photo_sid'] ?? null) !== $sid) {
            $this->store($request, ['photo_sid' => $sid]);
        }

        return 'wizard/'.$sid;
    }

    private function tempPath(Request $request, string $filename): string
    {
        return $this->tempDir($request).'/'.$filename;
    }

    private function clearTempPhotos(Request $request): void
    {
        $dir = $this->tempDir($request);
        if ($this->tempDisk()->exists($dir)) {
            $this->tempDisk()->deleteDirectory($dir);
        }
    }

    private function clearWizard(Request $request): void
    {
        $this->clearTempPhotos($request);
        $request->session()->forget(PropertyWizardController::SESSION_KEY);
    }
}
