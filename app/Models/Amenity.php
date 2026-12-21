<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Amenity extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon'];

    /**
     * T87 – ikony do wyboru w katalogu udogodnień (nazwy z komponentu <x-ui.icon>).
     */
    public const ICONS = [
        'wifi' => 'Wi-Fi / internet',
        'pool' => 'Basen',
        'parking' => 'Parking',
        'snow' => 'Klimatyzacja',
        'coffee' => 'Kawa / śniadanie',
        'kitchen' => 'Kuchnia',
        'tv' => 'Telewizor',
        'bath' => 'Łazienka / wanna',
        'bed' => 'Łóżko / pościel',
        'paw' => 'Zwierzęta',
        'sparkles' => 'SPA / wellness',
        'zap' => 'Ładowarka / prąd',
        'heart' => 'Udogodnienie premium',
        'users' => 'Dla rodzin / grup',
        'lock' => 'Sejf / bezpieczeństwo',
        'door' => 'Samodzielne zameldowanie',
        'smartphone' => 'Smart / aplikacja',
        'globe' => 'Widok / okolica',
        'star' => 'Wyróżnienie',
        'check' => 'Inne',
    ];

    public function hotels(): BelongsToMany
    {
        return $this->belongsToMany(Hotel::class, 'hotel_amenity')
            ->using(HotelAmenity::class)
            ->withPivot('id', 'price')
            ->withTimestamps();
    }

    public function hotelAmenities(): HasMany
    {
        return $this->hasMany(HotelAmenity::class);
    }

    /**
     * Ikona udogodnienia: wybrana przez administratora albo dopasowana po nazwie.
     */
    public function iconName(): string
    {
        if ($this->icon && array_key_exists($this->icon, self::ICONS)) {
            return $this->icon;
        }

        return self::guessIcon((string) $this->name);
    }

    public static function guessIcon(string $name): string
    {
        $name = mb_strtolower($name);

        return match (true) {
            str_contains($name, 'wi-fi') || str_contains($name, 'wifi') || str_contains($name, 'internet') => 'wifi',
            str_contains($name, 'basen') => 'pool',
            str_contains($name, 'parking') || str_contains($name, 'garaż') => 'parking',
            str_contains($name, 'klimatyz') => 'snow',
            str_contains($name, 'śniad') || str_contains($name, 'kaw') || str_contains($name, 'ekspres') || str_contains($name, 'restaur') => 'coffee',
            str_contains($name, 'kuch') || str_contains($name, 'aneks') => 'kitchen',
            str_contains($name, 'zwierz') || str_contains($name, 'pies') => 'paw',
            str_contains($name, 'telew') || str_contains($name, 'tv') => 'tv',
            str_contains($name, 'łóż') || str_contains($name, 'pościel') => 'bed',
            str_contains($name, 'łazien') || str_contains($name, 'wann') || str_contains($name, 'prysz') => 'bath',
            str_contains($name, 'spa') || str_contains($name, 'saun') || str_contains($name, 'masaż') => 'sparkles',
            str_contains($name, 'siłown') || str_contains($name, 'fitness') => 'heart',
            str_contains($name, 'ładow') => 'zap',
            str_contains($name, 'sejf') => 'lock',
            default => 'check',
        };
    }
}
