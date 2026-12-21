<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    protected $fillable = [
        'user_id',
        'brand',
        'last4',
        'exp_month',
        'exp_year',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'exp_month' => 'integer',
            'exp_year' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expiresLabel(): string
    {
        return sprintf('%02d/%02d', $this->exp_month, $this->exp_year % 100);
    }

    public function logoLabel(): string
    {
        return match ($this->brand) {
            'Visa' => 'VISA',
            'Mastercard' => 'MC',
            default => 'CARD',
        };
    }
};
