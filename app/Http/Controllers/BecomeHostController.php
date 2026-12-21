<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Enums\UserPermission;
use App\Models\HostVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/**
 * „Zostań gospodarzem”.
 * T85: rolę gospodarza nadaje dopiero Super Admin po weryfikacji (osoba prywatna albo firma z NIP).
 * Klient widzi tu formularz wniosku i jego status, a zweryfikowany gospodarz – wybór typu obiektu.
 */
class BecomeHostController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('host.become', [
            'verification' => $user?->latestHostVerification(),
            'privateLimit' => HostVerification::PRIVATE_LIMIT,
            'allowedTypes' => $user ? $user->allowedPropertyTypes() : array_column(PropertyType::cases(), 'value'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(array_column(PropertyType::cases(), 'value'))],
        ]);

        $user = $request->user();

        // klient bez weryfikacji: najpierw wniosek do Super Admina
        if (! $user->hasPermission(UserPermission::Administrator, UserPermission::Owner)) {
            return redirect()
                ->to(route('become-host').'#weryfikacja')
                ->with('status', 'Aby dodać obiekt, najpierw zweryfikuj konto gospodarza.');
        }

        $type = $validated['type'];

        if (! in_array($type, $user->allowedPropertyTypes(), true)) {
            return redirect()
                ->route('become-host')
                ->with('error', 'Hotel może dodać tylko gospodarz zweryfikowany jako firma (z NIP).');
        }

        if ($user->reachedPropertyLimit()) {
            return redirect()
                ->route('manage.hotels.index')
                ->with('error', 'Jako osoba prywatna możesz mieć najwyżej '.HostVerification::PRIVATE_LIMIT.' obiekty. Zweryfikuj firmę, aby dodać więcej.');
        }

        if (Route::has('manage.wizard.step')) {
            return redirect()->route('manage.wizard.step', [
                'step' => 1,
                'type' => $type,
            ]);
        }

        return redirect()->route('manage.hotels.create', [
            'type' => $type,
        ]);
    }
}
