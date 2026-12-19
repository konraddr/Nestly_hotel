<?php

use App\Http\Controllers\PlatformSettingsController;
use Illuminate\Support\Facades\Route;

// T71 – Ustawienia platformy (Konrad). Tylko administrator (permission:0).
Route::middleware(['auth', 'permission:0'])
    ->prefix('manage/platforma')
    ->name('manage.platform.')
    ->group(function () {
        Route::get('/', [PlatformSettingsController::class, 'edit'])->name('edit');
        Route::put('/', [PlatformSettingsController::class, 'update'])->name('update');
    });
