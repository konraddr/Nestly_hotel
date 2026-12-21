<?php

namespace App\Admin\Tabs;

use App\Models\HostVerification;
use Illuminate\Support\Facades\Schema;

/**
 * Zakładka „Weryfikacja gospodarzy” (T85) – wnioski osób prywatnych i firm.
 */
class VerificationsTab
{
    public function data(): array
    {
        if (! Schema::hasTable('host_verifications')) {
            return ['status' => 'pending', 'verifications' => collect(), 'counts' => []];
        }

        $status = (string) request('status', HostVerification::STATUS_PENDING);
        $allowed = [HostVerification::STATUS_PENDING, HostVerification::STATUS_APPROVED, HostVerification::STATUS_REJECTED];
        $status = in_array($status, $allowed, true) ? $status : HostVerification::STATUS_PENDING;

        return [
            'status' => $status,
            'verifications' => HostVerification::query()
                ->with(['user', 'reviewer'])
                ->where('status', $status)
                ->orderBy($status === HostVerification::STATUS_PENDING ? 'created_at' : 'reviewed_at', $status === HostVerification::STATUS_PENDING ? 'asc' : 'desc')
                ->get(),
            'counts' => HostVerification::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all(),
        ];
    }
}
