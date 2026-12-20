<?php

namespace App\Enums;

enum HotelStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Do weryfikacji',
            self::Published => 'Opublikowana',
            self::Blocked => 'Zablokowana',
        };
    }

    public function pillColor(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Published => 'green',
            self::Blocked => 'red',
        };
    }
}
