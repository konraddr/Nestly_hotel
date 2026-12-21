<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserPermission;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;

#[Fillable(['name', 'last_name', 'email', 'phone', 'password', 'permission', 'payout_iban', 'payout_iban_last4', 'payout_schedule', 'notification_preferences'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'payout_iban'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPushSubscriptions, Notifiable;

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }

    public function workerHotels(): BelongsToMany
    {
        return $this->belongsToMany(
            Hotel::class,
            'workers',
            'worker_id',
            'hotel_id'
        )
            ->using(HotelWorker::class)
            ->withPivot('permissions');
    }

    public function hasPermission(UserPermission ...$permissions): bool
    {
        return in_array($this->permission, $permissions, true);
    }

    public function isBanned(): bool
    {
        return $this->permission?->isBanned() ?? false;
    }

    public function canAccessHotelPanel(): bool
    {
        if ($this->hasPermission(
            UserPermission::Administrator,
            UserPermission::Owner,
            UserPermission::Worker,
        )) {
            return true;
        }

        return $this->workerHotels()->exists();
    }

    /**
     * Kreator oferty i tworzenie obiektów: tylko gospodarz (właściciel) lub administrator.
     * Klient musi najpierw przejść przez „Zostań gospodarzem”, a pracownik hotelu nie tworzy ofert.
     */
    public function canCreateHotel(): bool
    {
        return $this->hasPermission(
            UserPermission::Administrator,
            UserPermission::Owner,
        );
    }

    /** Obiekty, których użytkownik jest właścicielem (T86). */
    public function ownedHotels(): HasMany
    {
        return $this->hasMany(Hotel::class, 'owner_id');
    }

    // ---------------------------------------------------------------- weryfikacja gospodarza (T85)

    public function hostVerifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HostVerification::class);
    }

    /** Ostatni wniosek o weryfikację (oczekujący, zaakceptowany albo odrzucony). */
    public function latestHostVerification(): ?HostVerification
    {
        return $this->hostVerifications()->latest('id')->first();
    }

    public function approvedHostVerification(): ?HostVerification
    {
        return $this->hostVerifications()
            ->where('status', HostVerification::STATUS_APPROVED)
            ->latest('id')
            ->first();
    }

    /**
     * Gospodarz zweryfikowany jako osoba prywatna – ma ograniczenia (bez hoteli, limit obiektów).
     * Administrator i gospodarze z weryfikacją firmową nie mają ograniczeń.
     */
    public function isPrivateHost(): bool
    {
        if ($this->hasPermission(UserPermission::Administrator)) {
            return false;
        }

        return $this->approvedHostVerification()?->type === HostVerification::TYPE_PRIVATE;
    }

    /** Typy obiektów, które użytkownik może dodać. */
    public function allowedPropertyTypes(): array
    {
        return $this->isPrivateHost()
            ? HostVerification::privatePropertyTypes()
            : array_column(\App\Enums\PropertyType::cases(), 'value');
    }

    /** Czy osiągnięto limit obiektów (tylko osoby prywatne). */
    public function reachedPropertyLimit(): bool
    {
        if (! $this->isPrivateHost()) {
            return false;
        }

        return Hotel::query()->where('owner_id', $this->id)->count() >= HostVerification::PRIVATE_LIMIT;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permission' => UserPermission::class,
            'payout_iban' => 'encrypted',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'notification_preferences' => 'array',
        ];
    }

    public function notificationSettings(): array
    {
        return array_replace_recursive([
            'channels' => [
                'push' => true,
                'email' => true,
                'sms' => false,
            ],
            'topics' => [
                'bookings' => true,
                'messages' => true,
                'marketing' => false,
            ],
        ], $this->notification_preferences ?? []);
    }

    public function notificationChannelEnabled(string $channel): bool
    {
        return (bool) ($this->notificationSettings()['channels'][$channel] ?? false);
    }

    public function notificationTopicEnabled(string $topic): bool
    {
        return (bool) ($this->notificationSettings()['topics'][$topic] ?? false);
    }

    /** T72 – czy użytkownik ma włączoną weryfikację dwuetapową. */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }
}
