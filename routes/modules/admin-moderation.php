<?php

use App\Http\Controllers\AdminModerationController;
use Illuminate\Support\Facades\Route;

// T68 – Moderacja ofert (Maciej). Tylko administrator (permission:0).
Route::middleware(['auth', 'permission:0'])
    ->prefix('manage/admin/moderation')
    ->name('manage.admin.moderation.')
    ->group(function () {
        Route::patch('/{hotel}/approve', [AdminModerationController::class, 'approve'])->name('approve');
        Route::patch('/{hotel}/reject', [AdminModerationController::class, 'reject'])->name('reject');
        Route::patch('/{hotel}/block', [AdminModerationController::class, 'block'])->name('block');
        Route::patch('/{hotel}/restore', [AdminModerationController::class, 'restore'])->name('restore');
    });
