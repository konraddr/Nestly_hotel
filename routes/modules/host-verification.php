<?php

use App\Http\Controllers\AdminHostVerificationController;
use App\Http\Controllers\HostVerificationController;
use Illuminate\Support\Facades\Route;

// T85 – weryfikacja gospodarza
Route::post('/zostan-gospodarzem/weryfikacja', [HostVerificationController::class, 'store'])
    ->middleware('auth')
    ->name('host-verification.store');

Route::middleware(['auth', 'permission:0'])
    ->prefix('manage/admin/weryfikacje')
    ->name('manage.admin.verifications.')
    ->group(function () {
        Route::patch('/{verification}/akceptuj', [AdminHostVerificationController::class, 'approve'])->name('approve');
        Route::patch('/{verification}/odrzuc', [AdminHostVerificationController::class, 'reject'])->name('reject');
    });
