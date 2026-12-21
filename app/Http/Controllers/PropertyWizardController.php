<?php

namespace App\Http\Controllers;

use App\Enums\CancellationPolicy;
use App\Enums\PropertyType;
use App\Models\Amenity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * T54 – Kreator oferty: szkielet i kroki 1–3 (Piotr).
 *
 * Umowa z Danielem (kroki 4–6): dane kreatora są w sesji pod kluczem „property_wizard”:
 * property_type, name, city, address, latitude, longitude, max_guests, bedrooms, bathrooms,
 * amenities (tablica id => cena), instant_booking, cancellation_policy, self_check_in,
 * a w trybie edycji także hotel_id.
 */
class PropertyWizardController extends Controller
{
    public const SESSION_KEY = 'property_wizard';

    public const STEPS = [
        1 => 'Typ obiektu',
        2 => 'Lokalizacja i układ',
        3 => 'Udogodnienia',
        4 => 'Zdjęcia',
        5 => 'Opis i cena',
        6 => 'Podsumowanie',
    ];

    public const TITLES = [
        1 => 'Jaki obiekt chcesz udostępnić?',
        2 => 'Gdzie się znajduje i jak jest urządzony?',
        3 => 'Co oferujesz gościom?',
    ];

    /** Ikony i opisy kafelków z kroku 1 (jak w makiecie AddProperty.tsx). */
    public const TYPE_TILES = [
        'apartament' => ['icon' => 'building', 'text' => 'Mieszkanie lub loft w budynku'],
        'dom' => ['icon' => 'home', 'text' => 'Dom, domek lub willa'],
        'hotel' => ['icon' => 'door', 'text' => 'Hotel, pensjonat, aparthotel'],
        'pokoj' => ['icon' => 'bed', 'text' => 'Pokój w Twoim lokalu'],
    ];

    private const STEP_FIELDS = [
        1 => ['property_type'],
        2 => [
            'name', 'city', 'address', 'latitude', 'longitude',
            'max_guests', 'bedrooms', 'bathrooms',
            'instant_booking', 'cancellation_policy', 'self_check_in',
        ],
        3 => ['amenities'],
    ];

    public function show(Request $request, int $step): View|RedirectResponse
    {
        $wizard = $this->wizard($request);

        // T85: osoba prywatna ma limit obiektów (tryb edycji istniejącego obiektu nie jest blokowany)
        if (blank($wizard['hotel_id'] ?? null) && $request->user()->reachedPropertyLimit()) {
            return redirect()
                ->route('manage.hotels.index')
                ->with('error', 'Jako osoba prywatna możesz mieć najwyżej '.\App\Models\HostVerification::PRIVATE_LIMIT.' obiekty. Zweryfikuj firmę, aby dodać więcej.');
        }
        $reachable = $this->reachableStep($wizard);

        if ($step > $reachable) {
            return redirect()
                ->route('manage.wizard.step', ['step' => $reachable])
                ->with('status', 'Najpierw uzupełnij poprzednie kroki kreatora.');
        }

        $data = [
            'step' => $step,
            'steps' => self::STEPS,
            'stepTitle' => self::TITLES[$step],
            'wizard' => $wizard,
            'reachableStep' => $reachable,
        ];

        return match ($step) {
            1 => view('manage.wizard.step-1', $data + [
                'types' => array_intersect_key(PropertyType::options(), array_flip($request->user()->allowedPropertyTypes())),
                'typeTiles' => self::TYPE_TILES,
                'selectedType' => old(
                    'property_type',
                    PropertyType::tryFrom((string) $request->query('type'))?->value
                        ?? ($wizard['property_type'] ?? null)
                ),
            ]),
            2 => view('manage.wizard.step-2', $data + [
                'cancellationPolicies' => CancellationPolicy::cases(),
            ]),
            3 => view('manage.wizard.step-3', $data + [
                'amenities' => Amenity::orderBy('name')->get(),
                'selectedAmenities' => $wizard['amenities'] ?? [],
            ]),
        };
    }

    public function save(Request $request, int $step): RedirectResponse
    {
        $direction = $request->input('direction', 'next');
        $validator = Validator::make(
            $request->all(),
            $this->rules($step),
            $this->messages(),
            $this->attributes(),
        );

        // „Wstecz” i „Zapisz i wyjdź” nie blokują użytkownika walidacją –
        // zapisujemy tylko poprawne pola, żeby nic nie zginęło.
        if (in_array($direction, ['back', 'exit'], true)) {
            $this->store($request, $this->normalize($step, $validator->valid(), $request));

            if ($direction === 'exit') {
                return redirect()
                    ->route('manage.hotels.index')
                    ->with('status', 'Postęp kreatora został zapisany. Możesz wrócić do niego w każdej chwili.');
            }

            return redirect()->route('manage.wizard.step', ['step' => max(1, $step - 1)]);
        }

        $this->store($request, $this->normalize($step, $validator->validate(), $request));

        if ($step < 3) {
            return redirect()->route('manage.wizard.step', ['step' => $step + 1]);
        }

        if (Route::has('manage.wizard.finish.step')) {
            return redirect()->route('manage.wizard.finish.step', 4);
        }

        return redirect()
            ->route('manage.wizard.step', ['step' => 3])
            ->with('status', 'Kroki 1–3 zapisane. Kolejne kroki kreatora (zdjęcia, opis i cena) będą dostępne wkrótce.');
    }

    private function wizard(Request $request): array
    {
        return (array) $request->session()->get(self::SESSION_KEY, []);
    }

    /** Łączy nowe dane kroku z tym, co już jest w sesji (nic nie ginie przy „Wstecz”). */
    private function store(Request $request, array $data): void
    {
        $request->session()->put(self::SESSION_KEY, array_merge($this->wizard($request), $data));
    }

    /** Najdalszy krok (1–3), na który można wejść; 4 = kroki 1–3 kompletne. */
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

        return array_key_exists('amenities', $wizard) ? 4 : 3;
    }

    private function rules(int $step): array
    {
        return match ($step) {
            1 => [
                'property_type' => ['required', Rule::enum(PropertyType::class), Rule::in(request()->user()?->allowedPropertyTypes() ?? [])],
            ],
            2 => [
                'name' => ['required', 'string', 'min:3', 'max:255'],
                'city' => ['required', 'string', 'max:255'],
                'address' => ['required', 'string', 'max:255'],
                'latitude' => ['required', 'numeric', 'between:-90,90'],
                'longitude' => ['required', 'numeric', 'between:-180,180'],
                'max_guests' => ['required', 'integer', 'min:1', 'max:50'],
                'bedrooms' => ['required', 'integer', 'min:0', 'max:50'],
                'bathrooms' => ['required', 'integer', 'min:0', 'max:50'],
                'instant_booking' => ['boolean'],
                'cancellation_policy' => ['required', Rule::enum(CancellationPolicy::class)],
                'self_check_in' => ['boolean'],
            ],
            3 => [
                'amenities' => [Amenity::query()->exists() ? 'required' : 'nullable', 'array'],
                'amenities.*' => ['integer', 'distinct', 'exists:amenities,id'],
                'amenity_prices' => ['nullable', 'array'],
                'amenity_prices.*' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            ],
        };
    }

    /** Zamienia dane z formularza na format umówiony z Danielem. */
    private function normalize(int $step, array $input, Request $request): array
    {
        if ($step === 3) {
            $prices = (array) ($input['amenity_prices'] ?? []);
            $amenities = [];

            foreach ((array) ($input['amenities'] ?? []) as $amenityId) {
                $amenities[(int) $amenityId] = round((float) ($prices[$amenityId] ?? 0), 2);
            }

            return ['amenities' => $amenities];
        }

        $data = [];

        foreach (self::STEP_FIELDS[$step] as $field) {
            if (in_array($field, ['instant_booking', 'self_check_in'], true)) {
                $data[$field] = $request->boolean($field);

                continue;
            }

            if (! array_key_exists($field, $input)) {
                continue;
            }

            $data[$field] = match ($field) {
                'latitude', 'longitude' => (float) $input[$field],
                'max_guests', 'bedrooms', 'bathrooms' => (int) $input[$field],
                'name', 'city', 'address' => trim((string) $input[$field]),
                default => $input[$field],
            };
        }

        return $data;
    }

    private function messages(): array
    {
        return [
            'required' => 'Pole „:attribute” jest wymagane.',
            'string' => 'Pole „:attribute” musi być tekstem.',
            'min.string' => 'Pole „:attribute” musi mieć co najmniej :min znaki.',
            'max.string' => 'Pole „:attribute” może mieć maksymalnie :max znaków.',
            'min.numeric' => 'Pole „:attribute” musi wynosić co najmniej :min.',
            'max.numeric' => 'Pole „:attribute” może wynosić maksymalnie :max.',
            'integer' => 'Pole „:attribute” musi być liczbą całkowitą.',
            'numeric' => 'Pole „:attribute” musi być liczbą.',
            'between.numeric' => 'Pole „:attribute” musi mieścić się między :min a :max.',
            'boolean' => 'Pole „:attribute” ma nieprawidłową wartość.',
            'enum' => 'Wybierz poprawną wartość pola „:attribute”.',
            'array' => 'Pole „:attribute” ma nieprawidłowy format.',
            'distinct' => 'Udogodnienie zostało wybrane kilka razy.',
            'exists' => 'Wybrane udogodnienie nie istnieje.',
            'amenities.required' => 'Wybierz co najmniej jedno udogodnienie.',
            'property_type.required' => 'Wybierz typ obiektu.',
            'property_type.in' => 'Hotel może dodać tylko gospodarz zweryfikowany jako firma (z NIP).',
            'latitude.required' => 'Zaznacz położenie obiektu na mapie.',
            'longitude.required' => 'Zaznacz położenie obiektu na mapie.',
        ];
    }

    private function attributes(): array
    {
        return [
            'property_type' => 'typ obiektu',
            'name' => 'nazwa obiektu',
            'city' => 'miasto',
            'address' => 'adres',
            'latitude' => 'szerokość geograficzna',
            'longitude' => 'długość geograficzna',
            'max_guests' => 'maksymalna liczba gości',
            'bedrooms' => 'sypialnie',
            'bathrooms' => 'łazienki',
            'instant_booking' => 'natychmiastowa rezerwacja',
            'cancellation_policy' => 'zasady anulowania',
            'self_check_in' => 'samodzielne zameldowanie',
            'amenities' => 'udogodnienia',
            'amenities.*' => 'udogodnienie',
            'amenity_prices.*' => 'cena udogodnienia',
        ];
    }
}
