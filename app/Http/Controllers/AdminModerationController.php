<?php

namespace App\Http\Controllers;

use App\Enums\HotelStatus;
use App\Models\Hotel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminModerationController extends Controller
{
    public function approve(Request $request, Hotel $hotel): RedirectResponse
    {
        abort_unless($hotel->status === HotelStatus::Pending, 422);

        $hotel->update(['status' => HotelStatus::Published]);

        return $this->redirectToModeration($request, 'Oferta „'.$hotel->name.'” została zatwierdzona i jest widoczna w katalogu.');
    }

    public function reject(Request $request, Hotel $hotel): RedirectResponse
    {
        abort_unless($hotel->status === HotelStatus::Pending, 422);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $hotel->update(['status' => HotelStatus::Draft]);

        $message = 'Oferta „'.$hotel->name.'” została odrzucona i wróciła do szkiców gospodarza.';
        $reason = trim((string) ($validated['reason'] ?? ''));
        if ($reason !== '') {
            $message .= ' Powód: '.$reason;
        }

        return $this->redirectToModeration($request, $message);
    }

    public function block(Request $request, Hotel $hotel): RedirectResponse
    {
        abort_unless($hotel->status === HotelStatus::Published, 422);

        $hotel->update(['status' => HotelStatus::Blocked]);

        return $this->redirectToModeration($request, 'Oferta „'.$hotel->name.'” została zablokowana i zniknęła z katalogu.');
    }

    public function restore(Request $request, Hotel $hotel): RedirectResponse
    {
        abort_unless($hotel->status === HotelStatus::Blocked, 422);

        $hotel->update(['status' => HotelStatus::Published]);

        return $this->redirectToModeration($request, 'Oferta „'.$hotel->name.'” została przywrócona i jest widoczna w katalogu.');
    }

    private function redirectToModeration(Request $request, string $message): RedirectResponse
    {
        $status = $request->input('status', HotelStatus::Pending->value);

        return redirect()
            ->route('manage.admin.index', ['tab' => 'moderation', 'status' => $status])
            ->with('success', $message);
    }
}
