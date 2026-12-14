<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * T71 – ustawienia platformy (tylko administrator).
 */
class PlatformSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.platform', [
            'settings' => Setting::allValues(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'contact_email' => ['required', 'email', 'max:255'],
            'commission' => ['required', 'numeric', 'min:0', 'max:30'],
            'guest_fee' => ['required', 'numeric', 'min:0', 'max:25'],
            'min_price' => ['required', 'integer', 'min:1', 'max:100000'],
            'maintenance_text' => ['nullable', 'string', 'max:255'],
        ]);

        $data['review_new_listings'] = $request->boolean('review_new_listings');
        $data['maintenance'] = $request->boolean('maintenance');

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        return redirect()
            ->route('manage.platform.edit')
            ->with('success', 'Ustawienia platformy zostały zapisane.');
    }
}
