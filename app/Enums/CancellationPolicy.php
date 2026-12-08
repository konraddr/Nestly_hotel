<?php

namespace App\Enums;

enum CancellationPolicy: string
{
    case Elastyczne = 'elastyczne';
    case Umiarkowane = 'umiarkowane';
    case Restrykcyjne = 'restrykcyjne';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function description(): string
    {
        return match ($this) {
            self::Elastyczne => 'Pełny zwrot do 24 h przed przyjazdem.',
            self::Umiarkowane => 'Pełny zwrot do 5 dni przed przyjazdem.',
            self::Restrykcyjne => 'Zwrot 50% do 7 dni przed przyjazdem.',
        };
    }
}
