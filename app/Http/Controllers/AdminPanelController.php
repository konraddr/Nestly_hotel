<?php

namespace App\Http\Controllers;

use App\Admin\Tabs\AuditTab;
use App\Admin\Tabs\HostsTab;
use App\Admin\Tabs\ModerationTab;
use App\Admin\Tabs\OverviewTab;
use App\Admin\Tabs\PlatformTab;
use App\Admin\Tabs\StaffTab;
use App\Admin\Tabs\UsersTab;
use App\Admin\Tabs\VerificationsTab;
use App\Enums\HotelStatus;
use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminPanelController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = [
            'overview' => OverviewTab::class,
            'moderation' => ModerationTab::class,
            'verifications' => VerificationsTab::class,
            'hosts' => HostsTab::class,
            'users' => UsersTab::class,
            'staff' => StaffTab::class,
            'audit' => AuditTab::class,
            'platform' => PlatformTab::class,
        ];

        $tab = $request->query('tab', 'overview');
        if (! array_key_exists($tab, $tabs)) {
            $tab = 'overview';
        }

        $data = app($tabs[$tab])->data();

        $staffIds = DB::table('workers')->distinct()->pluck('worker_id');
        $adminIds = User::query()->where('permission', UserPermission::Administrator)->pluck('id');

        $counts = [
            'moderation' => Hotel::query()->where('status', HotelStatus::Pending)->count(),
            'verifications' => \Illuminate\Support\Facades\Schema::hasTable('host_verifications')
                ? \App\Models\HostVerification::query()->where('status', 'pending')->count()
                : 0,
            'users' => User::query()->count(),
            'staff' => $staffIds->merge($adminIds)->unique()->count(),
        ];

        return view('admin.index', compact('tab', 'data', 'counts'));
    }
}
