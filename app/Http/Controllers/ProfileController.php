<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyProfileRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\ActiveSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Zakładki ustawień konta (T71). Kolejne zakładki wypełniają: T72 Konrad, T73 Dominik, T74 Szymon. */
    public const TABS = [
        'profil' => ['label' => 'Profil', 'icon' => 'user'],
        'bezpieczenstwo' => ['label' => 'Bezpieczeństwo', 'icon' => 'shield'],
        'powiadomienia' => ['label' => 'Powiadomienia', 'icon' => 'bell'],
        'sesje' => ['label' => 'Aktywne sesje', 'icon' => 'lock'],
        'platnosci' => ['label' => 'Płatności i wypłaty', 'icon' => 'card'],
    ];

    public function edit(Request $request): View
    {
        $tab = (string) $request->query('tab', 'profil');

        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'profil';
        }

        $sessionTrackingAvailable = config('session.driver') === 'database';
        $sessions = $tab === 'sesje' && $sessionTrackingAvailable
            ? app(ActiveSessionService::class)->forUser($request->user(), $request->session()->getId())
            : collect();
        $notificationSettings = $request->user()->notificationSettings();

        return view('profile.edit', [
            'user' => $request->user(),
            'tab' => $tab,
            'tabs' => self::TABS,
            'notificationSettings' => $notificationSettings,
            'sessions' => $sessions,
            'sessionTrackingAvailable' => $sessionTrackingAvailable,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'last_name', 'phone', 'email']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $request->user()->update($data);

        return redirect()
            ->route('profile.edit', ['tab' => $request->filled('password') ? 'bezpieczenstwo' : 'profil'])
            ->with('success', $request->filled('password') ? 'Hasło zostało zmienione.' : 'Profil został zaktualizowany.');
    }

    public function destroy(DestroyProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('hotels.index')
            ->with('success', 'Twoje konto zostało usunięte.');
    }
}
