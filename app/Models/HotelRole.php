<?php

namespace App\Models;

use App\Enums\HotelWorkerAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * T66 – Rola w zespole: zapisany zestaw uprawnień (HotelWorkerAccess), który właściciel
 * może nadać wielu pracownikom. Po nadaniu uprawnienia roli są kopiowane do workers.permissions.
 */
class HotelRole extends Model
{
    /** Kolory roli z makiety (design/makieta/src/team.ts). */
    public const COLORS = ['coral', 'blue', 'green', 'amber', 'violet', 'gray'];

    protected $fillable = [
        'owner_id',
        'name',
        'description',
        'color',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Uprawnienia roli ograniczone do tych, które istnieją w HotelWorkerAccess.
     *
     * @return list<string>
     */
    public function permissionValues(): array
    {
        $permissions = is_array($this->permissions) ? $this->permissions : [];

        return array_values(array_intersect(HotelWorkerAccess::values(), $permissions));
    }

    public function colorClass(): string
    {
        return in_array($this->color, self::COLORS, true) ? $this->color : 'gray';
    }
}
