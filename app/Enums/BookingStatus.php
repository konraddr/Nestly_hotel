<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Oczekująca',
            self::Active => 'Aktywna',
            self::Completed => 'Zakończona',
            self::Cancelled => 'Anulowana',
        };
    }
}
