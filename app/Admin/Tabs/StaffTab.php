<?php

namespace App\Admin\Tabs;

use App\Enums\UserPermission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StaffTab
{
    public function data(): array
    {
        $admins = User::query()
            ->where('permission', UserPermission::Administrator)
            ->orderBy('name')
            ->orderBy('last_name')
            ->get();

        return [
            'admins' => $admins,
            'hasAuditLog' => Schema::hasTable('audit_logs'),
            'lastLogins' => $this->lastLogins($admins->pluck('id')->all()),
        ];
    }

    /**
     * @param  list<int>  $adminIds
     * @return array<int, \Illuminate\Support\Carbon>
     */
    private function lastLogins(array $adminIds): array
    {
        if ($adminIds === [] || ! Schema::hasTable('audit_logs')) {
            return [];
        }

        $columns = Schema::getColumnListing('audit_logs');
        $userColumn = collect(['user_id', 'actor_id', 'admin_id'])->first(
            fn (string $column) => in_array($column, $columns, true)
        );
        $timeColumn = collect(['created_at', 'logged_at', 'occurred_at'])->first(
            fn (string $column) => in_array($column, $columns, true)
        );

        if ($userColumn === null || $timeColumn === null) {
            return [];
        }

        $query = DB::table('audit_logs')
            ->select($userColumn, DB::raw('max('.$timeColumn.') as last_login'))
            ->whereIn($userColumn, $adminIds)
            ->groupBy($userColumn);

        $actionColumn = collect(['action', 'event', 'type'])->first(
            fn (string $column) => in_array($column, $columns, true)
        );

        if ($actionColumn !== null) {
            $query->where(function ($inner) use ($actionColumn) {
                $inner->where($actionColumn, 'like', '%login%')
                    ->orWhere($actionColumn, 'like', '%logow%')
                    ->orWhere($actionColumn, 'like', '%zalog%');
            });
        }

        return $query->pluck('last_login', $userColumn)
            ->map(fn ($value) => $value ? Carbon::parse($value) : null)
            ->filter()
            ->all();
    }
}
