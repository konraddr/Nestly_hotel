<?php

use App\Http\Controllers\AdminHostController;
use Illuminate\Support\Facades\Route;

// T86 – Super Admin: blokada gospodarza i wyłączanie pojedynczych obiektów
Route::middleware(['auth', 'permission:0'])
    ->prefix('manage/admin/gospodarze')
    ->name('manage.admin.hosts.')
    ->group(function () {
        Route::patch('/{user}/blokada', [AdminHostController::class, 'toggleHost'])->name('toggle');
        Route::patch('/obiekt/{hotel}/widocznosc', [AdminHostController::class, 'toggleHotel'])->name('hotel');
    });
