<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\UserBanService;

class AdminUserBanController extends Controller
{
    public function toggle(Request $request, User $user, UserBanService $bans): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->backToUsers($request, 'Nie możesz zablokować własnego konta.', 'error');
        }

        if ($user->isBanned()) {
            $bans->unban($user);

            return $this->backToUsers($request, 'Konto '.$user->email.' zostało odblokowane.');
        }

        $bans->ban($user);

        return $this->backToUsers($request, 'Konto '.$user->email.' zostało zablokowane.');
    }

    private function backToUsers(Request $request, string $message, string $flash = 'success'): RedirectResponse
    {
        $query = ['tab' => 'users'];
        $search = trim((string) $request->input('q', ''));

        if ($search !== '') {
            $query['q'] = $search;
        }

        return redirect()
            ->route('manage.admin.index', $query)
            ->with($flash, $message);
    }
}
