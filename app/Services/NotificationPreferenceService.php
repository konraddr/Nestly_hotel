<?php

namespace App\Services;

use App\Models\User;
use NotificationChannels\WebPush\WebPushChannel;

class NotificationPreferenceService
{
    public function channelsFor(
        object $notifiable,
        ?string $topic,
        bool $webPushAvailable,
        bool $emailSupported = true
    ): array {
        if ($notifiable instanceof User && $topic !== null && ! $notifiable->notificationTopicEnabled($topic)) {
            return [];
        }

        $channels = ['database'];

        if ($emailSupported && (! ($notifiable instanceof User) || $notifiable->notificationChannelEnabled('email'))) {
            $channels[] = 'mail';
        }

        if ($webPushAvailable && (! ($notifiable instanceof User) || $notifiable->notificationChannelEnabled('push'))) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }
}
