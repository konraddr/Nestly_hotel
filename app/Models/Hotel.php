<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Hotel extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'property_type',
        'instant_booking',
        'cancellation_policy',
        'self_check_in',
        'status',
        'description',
        'city',
        'address',
        'latitude',
        'longitude',
    ];

    protected $attributes = [
        'status' => 'published',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'property_type' => \App\Enums\PropertyType::class,
            'cancellation_policy' => \App\Enums\CancellationPolicy::class,
            'instant_booking' => 'boolean',
            'self_check_in' => 'boolean',
            'status' => \App\Enums\HotelStatus::class,
        ];
    }

    public function isPublished(): bool
    {
        return ($this->status ?? \App\Enums\HotelStatus::Published) === \App\Enums\HotelStatus::Published;
    }

    /**
     * Oferty widoczne publicznie: opublikowane i należące do niezablokowanego gospodarza (T86).
     */
    public function scopePublished($query)
    {
        return $query
            ->where('hotels.status', \App\Enums\HotelStatus::Published)
            ->whereDoesntHave('owner', fn ($owner) => $owner->where('permission', \App\Enums\UserPermission::Banned));
    }

    /** Gospodarz obiektu jest zablokowany przez Super Admina (T86). */
    public function ownerIsBanned(): bool
    {
        return $this->owner?->isBanned() ?? false;
    }

    /** Oferta dostępna dla gości: opublikowana i gospodarz nie jest zablokowany (T86). */
    public function isPubliclyAvailable(): bool
    {
        return $this->isPublished() && ! $this->ownerIsBanned();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function hotelAmenities(): HasMany
    {
        return $this->hasMany(HotelAmenity::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'hotel_amenity')
            ->using(HotelAmenity::class)
            ->withPivot('id', 'price')
            ->withTimestamps();
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'workers',
            'hotel_id',
            'worker_id'
        )
            ->using(HotelWorker::class)
            ->withPivot('permissions');
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'imageable')->orderBy('order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
