<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileNotificationSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channels' => ['required', 'array'],
            'channels.push' => ['required', 'boolean'],
            'channels.email' => ['required', 'boolean'],
            'topics' => ['required', 'array'],
            'topics.bookings' => ['required', 'boolean'],
            'topics.messages' => ['required', 'boolean'],
            'topics.marketing' => ['required', 'boolean'],
        ]);

        $settings = $request->user()->notificationSettings();
        $request->user()->forceFill([
            'notification_preferences' => [
                'channels' => [
                    'push' => (bool) $validated['channels']['push'],
                    'email' => (bool) $validated['channels']['email'],
                    'sms' => (bool) ($settings['channels']['sms'] ?? false),
                ],
                'topics' => [
                    'bookings' => (bool) $validated['topics']['bookings'],
                    'messages' => (bool) $validated['topics']['messages'],
                    'marketing' => (bool) $validated['topics']['marketing'],
                ],
            ],
        ])->save();

        return redirect()
            ->route('profile.edit', ['tab' => 'powiadomienia'])
            ->with('success', 'Ustawienia powiadomień zostały zapisane.');
    }
}
