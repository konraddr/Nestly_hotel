<?php

namespace App\Http\Middleware;

use App\Enums\UserPermission;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageHotels
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  'panel'|'create'  $ability
     */
    public function handle(Request $request, Closure $next, string $ability = 'panel'): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403, 'Wymagane logowanie.');
        }

        $allowed = match ($ability) {
            'create' => $user->canCreateHotel(),
            default => $user->canAccessHotelPanel(),
        };

        // Klient bez roli gospodarza trafia do „Zostań gospodarzem” zamiast na stronę błędu 403.
        if (! $allowed
            && $ability === 'create'
            && $user->hasPermission(UserPermission::Client)
            && ! $user->canAccessHotelPanel()
            && $request->isMethod('GET')
            && Route::has('become-host')
        ) {
            return redirect()
                ->route('become-host')
                ->with('status', 'Aby dodać obiekt, najpierw zostań gospodarzem.');
        }

        if (! $allowed) {
            abort(403, 'Brak uprawnień do panelu hoteli.');
        }

        return $next($request);
    }
}
