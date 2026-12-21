<?php

namespace App\Models;

use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Wniosek o weryfikację gospodarza (T85).
 *
 * - osoba prywatna: najwyżej PRIVATE_LIMIT obiektów, tylko dom / apartament / pokój (bez hotelu),
 * - firma (NIP): wszystkie typy obiektów, bez limitu.
 * Wniosek akceptuje lub odrzuca wyłącznie Super Admin (panel administratora → „Weryfikacja gospodarzy”).
 */
class HostVerification extends Model
{
    public const TYPE_PRIVATE = 'private';

    public const TYPE_COMPANY = 'company';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const PRIVATE_LIMIT = 2;

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'full_name',
        'phone',
        'street',
        'postal_code',
        'city',
        'company_name',
        'nip',
        'regon',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isCompany(): bool
    {
        return $this->type === self::TYPE_COMPANY;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function typeLabel(): string
    {
        return $this->isCompany() ? 'Firma' : 'Osoba prywatna';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Zweryfikowany',
            self::STATUS_REJECTED => 'Odrzucony',
            default => 'Oczekuje na weryfikację',
        };
    }

    /** NIP w formacie 123-456-78-90 */
    public function formattedNip(): ?string
    {
        if (! $this->nip) {
            return null;
        }

        return substr($this->nip, 0, 3).'-'.substr($this->nip, 3, 3).'-'.substr($this->nip, 6, 2).'-'.substr($this->nip, 8, 2);
    }

    /** Typy obiektów dostępne dla osoby prywatnej */
    public static function privatePropertyTypes(): array
    {
        return [PropertyType::Dom->value, PropertyType::Apartament->value, PropertyType::Pokoj->value];
    }
}
