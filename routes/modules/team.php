<?php

use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// T65 – Zespół: lista pracowników i zaproszenia (Piotr).
Route::middleware(['auth', 'can.manage.hotels'])
    ->prefix('manage/zespol')
    ->name('manage.team.')
    ->group(function () {
        Route::get('/', [TeamController::class, 'index'])->name('index');
    });
