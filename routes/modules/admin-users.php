<?php

use App\Http\Controllers\AdminUserBanController;
use Illuminate\Support\Facades\Route;

// T69 – blokada konta administratora. Tylko administrator (permission:0).
Route::middleware(['auth', 'permission:0'])
    ->prefix('manage/admin/users')
    ->name('manage.admin.users.')
    ->group(function () {
        Route::patch('/{user}/ban', [AdminUserBanController::class, 'toggle'])->name('ban');
    });
