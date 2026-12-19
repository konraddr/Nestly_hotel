<?php

use App\Http\Controllers\ProfileNotificationSettingsController;
use App\Http\Controllers\ProfileSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::put('/notifications', [ProfileNotificationSettingsController::class, 'update'])
        ->name('notifications.update');
    Route::delete('/sessions/{sessionId}', [ProfileSessionController::class, 'destroy'])
        ->name('sessions.destroy');
    Route::delete('/sessions', [ProfileSessionController::class, 'destroyOthers'])
        ->name('sessions.destroy-others');
});
