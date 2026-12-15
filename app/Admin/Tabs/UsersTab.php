<?php

namespace App\Admin\Tabs;

use App\Models\User;

class UsersTab
{
    public function data(): array
    {
        $q = trim((string) request('q', ''));

        $users = User::query()
            ->withCount(['bookings', 'reports', 'workerHotels'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->whereLike('name', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('last_name', '%'.$q.'%', caseSensitive: false)
                        ->orWhereLike('email', '%'.$q.'%', caseSensitive: false);
                });
            })
            ->orderBy('name')
            ->orderBy('last_name')
            ->get();

        return [
            'q' => $q,
            'users' => $users,
        ];
    }
}
