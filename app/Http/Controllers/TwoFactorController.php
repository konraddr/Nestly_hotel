<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * T72 – włączanie/wyłączanie 2FA w ustawieniach konta oraz drugi krok logowania.
 */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    /** Krok 1: generujemy sekret (na razie tylko w sesji – zapis dopiero po potwierdzeniu kodem). */
    public function enable(Request $request): RedirectResponse
    {
        $request->session()->put('tfa_setup_secret', $this->twoFactor->generateSecret());

        return $this->backToSecurity();
    }

    /** Krok 2: użytkownik wpisuje kod z aplikacji – jeśli pasuje, 2FA jest włączone. */
    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $secret = $request->session()->get('tfa_setup_secret');

        if (! $secret) {
            return $this->backToSecurity()->with('error', 'Zacznij konfigurację od nowa.');
        }

        if (! $this->twoFactor->verify($secret, $request->input('code'))) {
            return $this->backToSecurity()->withErrors(['code' => 'Nieprawidłowy kod. Sprawdź, czy godzina w telefonie jest ustawiona automatycznie.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('tfa_setup_secret');

        return $this->backToSecurity()
            ->with('success', 'Weryfikacja dwuetapowa została włączona.')
            ->with('tfa_recovery_codes', $codes);
    }

    /** Przerwanie konfiguracji przed potwierdzeniem. */
    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('tfa_setup_secret');

        return $this->backToSecurity();
    }

    /** Nowe kody zapasowe (stare przestają działać). */
    public function regenerateCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $codes = $this->twoFactor->generateRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $this->backToSecurity()
            ->with('success', 'Wygenerowano nowe kody zapasowe.')
            ->with('tfa_recovery_codes', $codes);
    }

    /** Wyłączenie 2FA – wymaga hasła. */
    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return $this->backToSecurity()->with('success', 'Weryfikacja dwuetapowa została wyłączona.');
    }

    /** Drugi krok logowania – formularz kodu. */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('tfa_login_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    /** Drugi krok logowania – sprawdzenie kodu z aplikacji albo kodu zapasowego. */
    public function verify(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('tfa_login_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['tfa_login_id', 'tfa_remember']);

            return redirect()->route('login');
        }

        $request->validate([
            'code' => ['nullable', 'string', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        $ok = $request->filled('code')
            ? $this->twoFactor->verify($user->two_factor_secret, $request->input('code'))
            : $this->twoFactor->useRecoveryCode($user, $request->input('recovery_code'));

        if (! $ok) {
            return back()->withErrors([
                $request->filled('code') ? 'code' : 'recovery_code' => 'Nieprawidłowy kod. Spróbuj ponownie.',
            ]);
        }

        $remember = (bool) $request->session()->pull('tfa_remember', false);
        $request->session()->forget('tfa_login_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('hotels.index'))->with('success', 'Witaj ponownie, '.$user->name.'!');
    }

    private function backToSecurity(): RedirectResponse
    {
        return redirect()->route('profile.edit', ['tab' => 'bezpieczenstwo']);
    }
}
