<?php

use App\Http\Controllers\BecomeHostController;
use Illuminate\Support\Facades\Route;

Route::get('/zostan-gospodarzem', [BecomeHostController::class, 'show'])
    ->name('become-host');

Route::post('/zostan-gospodarzem', [BecomeHostController::class, 'store'])
    ->middleware('auth')
    ->name('become-host.store');
