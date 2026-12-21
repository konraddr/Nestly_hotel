<?php

namespace App\Http\Controllers;

use App\Enums\UserPermission;
use App\Models\HostVerification;
use App\Notifications\HostVerificationDecisionNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * T85 – Super Admin akceptuje albo odrzuca wnioski o weryfikację gospodarza.
 * Akceptacja nadaje rolę gospodarza (Owner).
 */
class AdminHostVerificationController extends Controller
{
    public function approve(Request $request, HostVerification $verification): RedirectResponse
    {
        abort_unless($verification->isPending(), 404);

        DB::transaction(function () use ($request, $verification) {
            $verification->update([
                'status' => HostVerification::STATUS_APPROVED,
                'rejection_reason' => null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $user = $verification->user;
            if ($user && $user->hasPermission(UserPermission::Client, UserPermission::Worker)) {
                $user->update(['permission' => UserPermission::Owner]);
            }
        });

        $verification->user?->notify(new HostVerificationDecisionNotification($verification));

        return redirect()
            ->route('manage.admin.index', ['tab' => 'verifications'])
            ->with('success', 'Zweryfikowano: '.$verification->full_name.' ('.$verification->typeLabel().').');
    }

    public function reject(Request $request, HostVerification $verification): RedirectResponse
    {
        abort_unless($verification->isPending(), 404);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Podaj powód odrzucenia – użytkownik go zobaczy.',
        ]);

        $verification->update([
            'status' => HostVerification::STATUS_REJECTED,
            'rejection_reason' => $validated['reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $verification->user?->notify(new HostVerificationDecisionNotification($verification));

        return redirect()
            ->route('manage.admin.index', ['tab' => 'verifications'])
            ->with('success', 'Wniosek odrzucony: '.$verification->full_name.'.');
    }
}
