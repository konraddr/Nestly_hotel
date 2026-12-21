<?php

namespace App\Http\Controllers;

use App\Enums\HotelStatus;
use App\Models\Hotel;
use App\Models\User;
use App\Notifications\AdminActionNotification;
use App\Services\UserBanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * T86 – Super Admin zarządza gospodarzami (panel administratora → „Gospodarze”):
 * blokada całego konta gospodarza (wszystkie oferty znikają z katalogu)
 * albo wyłączenie / ponowne włączenie pojedynczego obiektu.
 */
class AdminHostController extends Controller
{
    public function toggleHost(Request $request, User $user, UserBanService $bans): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->back($request, 'Nie możesz zablokować własnego konta.', 'error');
        }

        $reason = trim((string) $request->input('reason', ''));

        if ($user->isBanned()) {
            $bans->unban($user);
            $user->notify(new AdminActionNotification(
                'host_unblocked',
                'Konto gospodarza odblokowane',
                'Twoje konto i opublikowane obiekty są znów widoczne dla gości.',
                route('manage.hotels.index'),
                'Moje obiekty'
            ));

            return $this->back($request, 'Gospodarz '.$user->email.' odblokowany – jego oferty wróciły do katalogu.');
        }

        $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.required' => 'Podaj powód blokady – gospodarz go zobaczy.']
        );

        $bans->ban($user);
        $user->notify(new AdminActionNotification(
            'host_blocked',
            'Konto gospodarza zablokowane',
            'Super Admin zablokował Twoje konto. Powód: '.$reason.'. Twoje oferty są niewidoczne dla gości.'
        ));

        $hotels = Hotel::query()->where('owner_id', $user->id)->count();

        return $this->back($request, 'Gospodarz '.$user->email.' zablokowany. Ukryto ofert: '.$hotels.'.');
    }

    public function toggleHotel(Request $request, Hotel $hotel): RedirectResponse
    {
        if ($hotel->status === HotelStatus::Blocked) {
            $hotel->update(['status' => HotelStatus::Published]);
            $hotel->owner?->notify(new AdminActionNotification(
                'hotel_enabled',
                'Obiekt ponownie włączony',
                'Obiekt „'.$hotel->name.'” jest znów widoczny w katalogu.',
                route('hotels.show', $hotel),
                'Zobacz ofertę'
            ));

            return $this->back($request, 'Obiekt „'.$hotel->name.'” włączony.');
        }

        if ($hotel->status !== HotelStatus::Published) {
            return $this->back($request, 'Wyłączyć można tylko opublikowany obiekt. Oferty w weryfikacji obsłużysz w „Moderacji ofert”.', 'error');
        }

        $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.required' => 'Podaj powód wyłączenia – gospodarz go zobaczy.']
        );

        $hotel->update(['status' => HotelStatus::Blocked]);
        $hotel->owner?->notify(new AdminActionNotification(
            'hotel_disabled',
            'Obiekt wyłączony przez administratora',
            'Obiekt „'.$hotel->name.'” został ukryty w katalogu. Powód: '.trim((string) $request->input('reason')).'.',
            route('manage.hotels.index'),
            'Moje obiekty'
        ));

        return $this->back($request, 'Obiekt „'.$hotel->name.'” wyłączony – zniknął z katalogu.');
    }

    private function back(Request $request, string $message, string $flash = 'success'): RedirectResponse
    {
        $query = array_filter([
            'tab' => 'hosts',
            'q' => trim((string) $request->input('q', '')) ?: null,
        ]);

        return redirect()->route('manage.admin.index', $query)->with($flash, $message);
    }
}
