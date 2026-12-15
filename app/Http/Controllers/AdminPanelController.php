<?php

namespace App\Http\Controllers;

use App\Admin\Tabs\AuditTab;
use App\Admin\Tabs\ModerationTab;
use App\Admin\Tabs\OverviewTab;
use App\Admin\Tabs\PlatformTab;
use App\Admin\Tabs\StaffTab;
use App\Admin\Tabs\UsersTab;
use App\Enums\HotelStatus;
use App\Models\Hotel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPanelController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = [
            'overview' => OverviewTab::class,
            'moderation' => ModerationTab::class,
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

        $counts = [
            'moderation' => Hotel::query()->where('status', HotelStatus::Pending)->count(),
            'users' => User::query()->count(),
        ];

        return view('admin.index', compact('tab', 'data', 'counts'));
    }
}
