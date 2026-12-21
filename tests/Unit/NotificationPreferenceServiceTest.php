<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\NotificationPreferenceService;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

class NotificationPreferenceServiceTest extends TestCase
{
    public function test_default_preferences_keep_existing_booking_channels_enabled(): void
    {
        $channels = app(NotificationPreferenceService::class)
            ->channelsFor(new User, 'bookings', true);

        $this->assertSame(['database', 'mail', WebPushChannel::class], $channels);
    }

    public function test_disabled_topic_suppresses_its_notifications(): void
    {
        $user = new User([
            'notification_preferences' => [
                'topics' => ['bookings' => false],
            ],
        ]);

        $this->assertSame([], app(NotificationPreferenceService::class)->channelsFor($user, 'bookings', true));
    }

    public function test_channel_preferences_and_email_support_are_respected(): void
    {
        $user = new User([
            'notification_preferences' => [
                'channels' => ['email' => false, 'push' => false],
            ],
        ]);

        $this->assertSame(['database'], app(NotificationPreferenceService::class)->channelsFor($user, 'messages', true));
        $this->assertSame(['database', WebPushChannel::class], app(NotificationPreferenceService::class)->channelsFor(new User, 'bookings', true, false));
    }

    public function test_report_notifications_are_not_disabled_by_booking_topic_preferences(): void
    {
        $user = new User([
            'notification_preferences' => [
                'topics' => ['bookings' => false],
            ],
        ]);

        $channels = app(NotificationPreferenceService::class)->channelsFor($user, null, false);

        $this->assertSame(['database', 'mail'], $channels);
    }
}
