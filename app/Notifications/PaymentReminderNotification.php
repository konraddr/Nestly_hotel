<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\BuildsWebPushMessage;
use App\Services\NotificationPreferenceService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * T59 – przypomnienie dla gościa o nieopłaconej rezerwacji (lub o naliczonej karze).
 */
class PaymentReminderNotification extends Notification
{
    use BuildsWebPushMessage;
    use Queueable;

    public function __construct(
        public Booking $booking,
        public bool $lateFee = false
    ) {}

    public function via(object $notifiable): array
    {
        return app(NotificationPreferenceService::class)
            ->channelsFor(
                $notifiable,
                'bookings',
                filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key')),
                false
            );
    }

    public function toWebPush(object $notifiable, self $notification): WebPushMessage
    {
        return $this->buildWebPushMessage($this->toArray($notifiable));
    }

    public function toArray(object $notifiable): array
    {
        $hotel = $this->booking->room?->hotel?->name ?? 'obiekt';
        $amount = number_format((float) $this->booking->total_price + (float) $this->booking->late_fee, 2, ',', ' ');

        return [
            'booking_id' => $this->booking->id,
            'event' => $this->lateFee ? 'late_fee' : 'payment_reminder',
            'title' => $this->lateFee ? 'Naliczono opłatę za opóźnienie' : 'Przypomnienie o płatności',
            'message' => $this->lateFee
                ? "Do rezerwacji #{$this->booking->id} ({$hotel}) doliczono opłatę za opóźnienie. Do zapłaty: {$amount} zł."
                : "Rezerwacja #{$this->booking->id} ({$hotel}) czeka na płatność. Do zapłaty: {$amount} zł.",
            'url' => route('bookings.show', $this->booking),
            'action_label' => 'Opłać rezerwację',
        ];
    }
}
