<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Ustawienia platformy w postaci klucz → wartość (T71).
 * Użycie: Setting::get('commission', 10), Setting::set('commission', 12).
 */
class Setting extends Model
{
    public const DEFAULTS = [
        'site_name' => 'Nestly',
        'contact_email' => 'kontakt@nestly.pl',
        'commission' => '10',
        'guest_fee' => '5',
        'min_price' => '50',
        'review_new_listings' => '0',
        'ai_vibe' => '1',
        'maintenance' => '0',
        'maintenance_text' => 'Trwają prace serwisowe. Niektóre funkcje mogą chwilowo nie działać.',
    ];

    protected $fillable = ['key', 'value'];

    public static function allValues(): array
    {
        return Cache::rememberForever('nestly.settings', function () {
            try {
                if (! Schema::hasTable('settings')) {
                    return self::DEFAULTS;
                }

                return array_merge(self::DEFAULTS, self::query()->pluck('value', 'key')->all());
            } catch (Throwable) {
                return self::DEFAULTS;
            }
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::allValues()[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => is_bool($value) ? (int) $value : $value]);
        Cache::forget('nestly.settings');
    }
}
