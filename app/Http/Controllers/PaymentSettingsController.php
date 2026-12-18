<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\HotelAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentSettingsController extends Controller
{
    public function __construct(
        private readonly HotelAccessService $hotelAccess,
    ) {
        $this->middleware('auth');
    }

    public function index(): RedirectResponse
    {
        return redirect()->route('profile.edit', ['tab' => 'platnosci']);
    }

    /**
     * @return array{
     *     methods: \Illuminate\Support\Collection<int, PaymentMethod>,
     *     commission: float,
     *     payouts: \Illuminate\Support\Collection<int, array{booking: Booking, gross: float, fee: float, net: float}>,
     *     payoutMasked: string|null,
     *     isHost: bool
     * }
     */
    public function tabData(User $user): array
    {
        $commission = $this->commissionPercent();

        return [
            'methods' => $user->paymentMethods()->orderByDesc('is_default')->orderBy('id')->get(),
            'commission' => $commission,
            'payouts' => $this->payoutHistory($user, $commission),
            'payoutMasked' => $user->payout_iban_last4 ? '•••• '.$user->payout_iban_last4 : null,
            'isHost' => $user->canAccessHotelPanel(),
        ];
    }

    private function settingsRedirect(): RedirectResponse
    {
        return redirect()->route('profile.edit', ['tab' => 'platnosci']);
    }

    public function storeCard(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string'],
            'expiry' => ['required', 'string'],
            'cvc' => ['required', 'string'],
        ], [
            'number.required' => 'Podaj numer karty.',
            'expiry.required' => 'Podaj datę ważności.',
            'cvc.required' => 'Podaj kod CVC.',
        ]);

        $digits = preg_replace('/\D+/', '', $validated['number']) ?? '';
        $cvc = preg_replace('/\D+/', '', $validated['cvc']) ?? '';
        $expiry = trim($validated['expiry']);

        $safeInput = $request->except(['number', 'cvc']);

        if (! preg_match('/^\d{16}$/', $digits)) {
            return back()->withErrors(['number' => 'Numer karty musi mieć 16 cyfr.'])->withInput($safeInput);
        }

        if (! preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
            return back()->withErrors(['expiry' => 'Data ważności w formacie MM/RR.'])->withInput($safeInput);
        }

        if (! preg_match('/^\d{3}$/', $cvc)) {
            return back()->withErrors(['cvc' => 'Kod CVC musi mieć 3 cyfry.'])->withInput($safeInput);
        }

        [$month, $yearShort] = explode('/', $expiry);
        $year = 2000 + (int) $yearShort;
        $expiresAt = now()->setDate($year, (int) $month, 1)->endOfMonth();

        if ($expiresAt->lt(now()->startOfDay())) {
            return back()->withErrors(['expiry' => 'Karta jest nieważna.'])->withInput($safeInput);
        }

        $brand = match (true) {
            str_starts_with($digits, '4') => 'Visa',
            str_starts_with($digits, '5') => 'Mastercard',
            default => 'Karta',
        };

        $user = $request->user();

        DB::transaction(function () use ($user, $brand, $digits, $month, $year) {
            $user->paymentMethods()->create([
                'brand' => $brand,
                'last4' => substr($digits, -4),
                'exp_month' => (int) $month,
                'exp_year' => $year,
                'is_default' => $user->paymentMethods()->doesntExist(),
            ]);
        });

        return $this->settingsRedirect()
            ->with('success', 'Karta została dodana.');
    }

    public function makeDefault(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorizeMethod($request, $paymentMethod);

        DB::transaction(function () use ($request, $paymentMethod) {
            $request->user()->paymentMethods()->update(['is_default' => false]);
            $paymentMethod->update(['is_default' => true]);
        });

        return $this->settingsRedirect()
            ->with('success', 'Ustawiono domyślną kartę.');
    }

    public function destroyCard(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorizeMethod($request, $paymentMethod);

        $wasDefault = $paymentMethod->is_default;
        $paymentMethod->delete();

        if ($wasDefault) {
            $next = $request->user()->paymentMethods()->orderBy('id')->first();
            $next?->update(['is_default' => true]);
        }

        return $this->settingsRedirect()
            ->with('success', 'Karta została usunięta.');
    }

    public function updatePayout(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canAccessHotelPanel(), 403);

        $validated = $request->validate([
            'payout_iban' => ['required', 'string'],
            'payout_schedule' => ['required', 'in:after_checkin,weekly,monthly'],
        ], [
            'payout_iban.required' => 'Podaj numer rachunku.',
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', $validated['payout_iban']) ?? '');

        if (! preg_match('/^PL\d{26}$/', $iban)) {
            return back()
                ->withErrors(['payout_iban' => 'Podaj poprawny polski IBAN (PL + 26 cyfr).'])
                ->withInput($request->except('payout_iban'));
        }

        $request->user()->update([
            'payout_iban' => $iban,
            'payout_iban_last4' => substr($iban, -4),
            'payout_schedule' => $validated['payout_schedule'],
        ]);

        return $this->settingsRedirect()
            ->with('success', 'Rachunek do wypłat zapisany.');
    }

    private function authorizeMethod(Request $request, PaymentMethod $paymentMethod): void
    {
        abort_unless($paymentMethod->user_id === $request->user()->id, 403);
    }

    private function commissionPercent(): float
    {
        if (class_exists(\App\Models\Setting::class) && method_exists(\App\Models\Setting::class, 'get')) {
            return (float) \App\Models\Setting::get('commission', 10);
        }

        return 10.0;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{booking: Booking, gross: float, fee: float, net: float}>
     */
    private function payoutHistory($user, float $commission)
    {
        if (! $user->canAccessHotelPanel()) {
            return collect();
        }

        $hotelIds = $this->hotelAccess->hotelsForUser($user)->modelKeys();

        if ($hotelIds === []) {
            return collect();
        }

        return Booking::query()
            ->with(['room.hotel', 'user'])
            ->whereHas('room', fn ($query) => $query->whereIn('hotel_id', $hotelIds))
            ->where('payment_status', PaymentStatus::Paid->value)
            ->latest('check_out')
            ->get()
            ->map(function (Booking $booking) use ($commission) {
                $gross = (float) $booking->total_price;
                $fee = round($gross * ($commission / 100), 2);

                return [
                    'booking' => $booking,
                    'gross' => $gross,
                    'fee' => $fee,
                    'net' => round($gross - $fee, 2),
                ];
            });
    }
}
