<?php

namespace App\Admin\Tabs;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Schema;

/**
 * Zakładka „Dziennik” – ostatnie zdarzenia na platformie z filtrem kategorii i wyszukiwarką.
 */
class AuditTab
{
    public function data(): array
    {
        if (! Schema::hasTable('audit_logs')) {
            return ['logs' => collect(), 'category' => 'all', 'q' => '', 'counts' => [], 'missingTable' => true];
        }

        $category = (string) request('category', 'all');
        $category = array_key_exists($category, AuditLog::CATEGORIES) ? $category : 'all';
        $q = trim((string) request('q', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($category !== 'all', fn ($query) => $query->where('category', $category))
            ->when($q !== '', fn ($query) => $query->whereLike('description', '%'.$q.'%', caseSensitive: false))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $counts = AuditLog::query()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        return [
            'logs' => $logs,
            'category' => $category,
            'q' => $q,
            'counts' => $counts,
            'missingTable' => false,
        ];
    }
}
