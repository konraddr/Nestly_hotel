<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileSessionController extends Controller
{
    public function destroy(Request $request, string $sessionId): RedirectResponse
    {
        abort_unless(config('session.driver') === 'database', 404);

        $deleted = DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->where('id', $sessionId)
            ->delete();

        abort_if($deleted === 0, 404);

        if (hash_equals($request->session()->getId(), $sessionId)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Ta sesja została zakończona.');
        }

        return redirect()
            ->route('profile.edit', ['tab' => 'sesje'])
            ->with('success', 'Sesja została zakończona.');
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        abort_unless(config('session.driver') === 'database', 404);

        DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()
            ->route('profile.edit', ['tab' => 'sesje'])
            ->with('success', 'Pozostałe sesje zostały zakończone.');
    }
}
