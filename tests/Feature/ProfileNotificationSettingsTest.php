<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileNotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_save_and_reopen_notification_preferences(): void
    {
        $user = User::factory()->create();
        $preferences = [
            'channels' => [
                'push' => '0',
                'email' => '1',
            ],
            'topics' => [
                'bookings' => '0',
                'messages' => '1',
                'marketing' => '0',
            ],
        ];

        $this->actingAs($user)
            ->put(route('profile.notifications.update'), $preferences)
            ->assertRedirect(route('profile.edit', ['tab' => 'powiadomienia']))
            ->assertSessionHas('success');

        $this->assertSame([
            'channels' => ['push' => false, 'email' => true, 'sms' => false],
            'topics' => ['bookings' => false, 'messages' => true, 'marketing' => false],
        ], $user->fresh()->notificationSettings());

        $this->actingAs($user->fresh())
            ->get(route('profile.edit', ['tab' => 'powiadomienia']))
            ->assertOk()
            ->assertSee('Kanały powiadomień')
            ->assertSee('O czym informować');
    }
}
