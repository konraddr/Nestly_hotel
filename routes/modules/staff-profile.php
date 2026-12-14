<?php

use App\Http\Controllers\StaffProfileController;
use Illuminate\Support\Facades\Route;

// T67 – Profil pracownika (Daniel).
Route::middleware(['auth', 'can.manage.hotels'])
    ->prefix('manage/hotels/{hotel}/zespol')
    ->name('manage.staff.')
    ->group(function () {
        Route::get('/{user}', [StaffProfileController::class, 'show'])->name('show');
        Route::put('/{user}/notatki', [StaffProfileController::class, 'updateNotes'])->name('notes');
    });
