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
        $hotel->update(['status' => HotelStatus::Published]);

        return $this->redirectToModeration($request, 'Oferta „'.$hotel->name.'” została zatwierdzona i jest widoczna w katalogu.');
    }

    public function block(Request $request, Hotel $hotel): RedirectResponse
    {
        $hotel->update(['status' => HotelStatus::Blocked]);

        return $this->redirectToModeration($request, 'Oferta „'.$hotel->name.'” została zablokowana i zniknęła z katalogu.');
    }

    private function redirectToModeration(Request $request, string $message): RedirectResponse
    {
        $status = $request->input('status', HotelStatus::Pending->value);

        return redirect()
            ->route('manage.admin.index', ['tab' => 'moderation', 'status' => $status])
            ->with('success', $message);
    }
}
