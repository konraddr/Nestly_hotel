<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Throwable;

/**
 * Wpis w dzienniku zdarzeń.
 *
 * Użycie: AuditLog::record('rezerwacja', 'booking.created', 'Nowa rezerwacja #12', $booking);
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const CATEGORIES = [
        'konto' => 'Konta',
        'rezerwacja' => 'Rezerwacje',
        'oferta' => 'Oferty',
        'moderacja' => 'Moderacja',
        'platforma' => 'Platforma',
    ];

    protected $fillable = [
        'user_id',
        'category',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Zapisuje zdarzenie. Błąd zapisu nigdy nie przerywa akcji użytkownika.
     */
    public static function record(string $category, string $action, string $description, ?Model $subject = null, ?int $userId = null): void
    {
        try {
            static::query()->create([
                'user_id' => $userId ?? auth()->id(),
                'category' => $category,
                'action' => $action,
                'description' => mb_substr($description, 0, 500),
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
