<?php

use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

// T72 – Weryfikacja dwuetapowa (Konrad).

// Ustawienia konta (zalogowany użytkownik)
Route::middleware('auth')->prefix('profile/2fa')->name('two-factor.')->group(function () {
    Route::post('/wlacz', [TwoFactorController::class, 'enable'])->name('enable');
    Route::post('/potwierdz', [TwoFactorController::class, 'confirm'])->name('confirm');
    Route::post('/anuluj', [TwoFactorController::class, 'cancel'])->name('cancel');
    Route::post('/kody', [TwoFactorController::class, 'regenerateCodes'])->name('codes');
    Route::delete('/', [TwoFactorController::class, 'disable'])->name('disable');
});

// Drugi krok logowania (użytkownik jeszcze niezalogowany)
Route::middleware('guest')->prefix('logowanie/kod')->name('two-factor.')->group(function () {
    Route::get('/', [TwoFactorController::class, 'challenge'])->name('challenge');
    Route::post('/', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('verify');
});
