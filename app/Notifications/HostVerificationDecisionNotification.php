<?php

namespace App\Notifications;

use App\Models\HostVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * T85 – informacja dla użytkownika o decyzji Super Admina w sprawie weryfikacji gospodarza.
 */
class HostVerificationDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(public HostVerification $verification) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $approved = $this->verification->isApproved();

        return [
            'event' => $approved ? 'host_verification_approved' : 'host_verification_rejected',
            'title' => $approved ? 'Konto gospodarza zweryfikowane' : 'Weryfikacja gospodarza odrzucona',
            'message' => $approved
                ? ($this->verification->isCompany()
                    ? 'Twoja firma została zweryfikowana. Możesz dodawać obiekty wszystkich typów.'
                    : 'Twoje konto zostało zweryfikowane. Jako osoba prywatna możesz dodać do '.HostVerification::PRIVATE_LIMIT.' obiektów (dom, apartament, pokój).')
                : 'Powód: '.($this->verification->rejection_reason ?: 'brak podanego powodu').'. Popraw dane i wyślij wniosek ponownie.',
            'url' => $approved ? route('manage.wizard.step', ['step' => 1]) : route('become-host').'#weryfikacja',
            'action_label' => $approved ? 'Dodaj obiekt' : 'Popraw wniosek',
        ];
    }
}
