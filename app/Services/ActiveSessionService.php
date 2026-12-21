<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActiveSessionService
{
    public function forUser(User $user, string $currentSessionId): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        $activeSince = now()->subMinutes((int) config('session.lifetime'))->timestamp;

        return DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', $activeSince)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session): array => [
                'id' => $session->id,
                'device' => $this->deviceName($session->user_agent),
                'ip_address' => $session->ip_address,
                'last_activity' => Carbon::createFromTimestamp((int) $session->last_activity)->diffForHumans(),
                'is_current' => hash_equals($currentSessionId, (string) $session->id),
            ]);
    }

    private function deviceName(?string $userAgent): string
    {
        $userAgent = $userAgent ?? '';
        $platform = match (true) {
            Str::contains($userAgent, ['iPhone', 'iPad']) => 'iOS',
            Str::contains($userAgent, 'Android') => 'Android',
            Str::contains($userAgent, 'Windows') => 'Windows',
            Str::contains($userAgent, ['Macintosh', 'Mac OS']) => 'macOS',
            Str::contains($userAgent, 'Linux') => 'Linux',
            default => 'Nieznane urządzenie',
        };
        $browser = match (true) {
            Str::contains($userAgent, ['Edg/', 'EdgiOS/', 'EdgA/']) => 'Edge',
            Str::contains($userAgent, 'Firefox/') => 'Firefox',
            Str::contains($userAgent, 'Chrome/') => 'Chrome',
            Str::contains($userAgent, 'Safari/') => 'Safari',
            default => 'Przeglądarka',
        };

        return $platform.' · '.$browser;
    }
}
