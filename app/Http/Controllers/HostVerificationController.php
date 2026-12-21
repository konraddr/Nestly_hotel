<?php

namespace App\Http\Controllers;

use App\Enums\UserPermission;
use App\Models\HostVerification;
use App\Rules\Nip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * T85 – użytkownik składa wniosek o weryfikację gospodarza (osoba prywatna albo firma z NIP).
 * Konto gospodarza dostaje dopiero po akceptacji przez Super Admina.
 */
class HostVerificationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasPermission(UserPermission::Administrator, UserPermission::Owner)) {
            return redirect()->route('become-host')->with('status', 'Masz już konto gospodarza.');
        }

        if ($user->hostVerifications()->where('status', HostVerification::STATUS_PENDING)->exists()) {
            return redirect()->route('become-host')->with('status', 'Twój wniosek czeka już na weryfikację.');
        }

        $request->merge(['nip' => Nip::normalize($request->input('nip'))]);
        $isCompany = $request->input('type') === HostVerification::TYPE_COMPANY;

        $validated = $request->validate([
            'type' => ['required', Rule::in([HostVerification::TYPE_PRIVATE, HostVerification::TYPE_COMPANY])],
            'full_name' => ['required', 'string', 'min:5', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'street' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'regex:/^\d{2}-\d{3}$/'],
            'city' => ['required', 'string', 'max:255'],
            'company_name' => [Rule::requiredIf($isCompany), 'nullable', 'string', 'max:255'],
            'nip' => [Rule::requiredIf($isCompany), 'nullable', new Nip],
            'regon' => ['nullable', 'regex:/^(\d{9}|\d{14})$/'],
            'statement' => ['accepted'],
        ], [
            'phone.regex' => 'Podaj numer telefonu (9–15 cyfr, np. +48 600 100 200).',
            'postal_code.regex' => 'Kod pocztowy w formacie 00-000.',
            'regon.regex' => 'REGON ma 9 albo 14 cyfr.',
            'statement.accepted' => 'Potwierdź, że dane są prawdziwe.',
            'company_name.required' => 'Podaj nazwę firmy.',
            'nip.required' => 'Podaj NIP firmy.',
        ], [
            'full_name' => 'imię i nazwisko',
            'phone' => 'telefon',
            'street' => 'ulica i numer',
            'postal_code' => 'kod pocztowy',
            'city' => 'miejscowość',
            'company_name' => 'nazwa firmy',
        ]);

        $user->hostVerifications()->create([
            'type' => $validated['type'],
            'status' => HostVerification::STATUS_PENDING,
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'street' => $validated['street'],
            'postal_code' => $validated['postal_code'],
            'city' => $validated['city'],
            'company_name' => $isCompany ? $validated['company_name'] : null,
            'nip' => $isCompany ? $validated['nip'] : null,
            'regon' => $isCompany ? ($validated['regon'] ?? null) : null,
        ]);

        return redirect()
            ->to(route('become-host').'#weryfikacja')
            ->with('success', 'Wniosek wysłany. Super Admin sprawdzi dane – o decyzji powiadomimy Cię w aplikacji.');
    }
}
