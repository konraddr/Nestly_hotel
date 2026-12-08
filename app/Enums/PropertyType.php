<?php

namespace App\Enums;

enum PropertyType: string
{
    case Hotel = 'hotel';
    case Dom = 'dom';
    case Apartament = 'apartament';
    case Pokoj = 'pokoj';

    public function label(): string
    {
        return match ($this) {
            self::Hotel => 'Hotel',
            self::Dom => 'Dom',
            self::Apartament => 'Apartament',
            self::Pokoj => 'Pokój',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
