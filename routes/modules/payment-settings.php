<?php

use App\Http\Controllers\PaymentSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('profile/platnosci')->name('payment-settings.')->group(function () {
    Route::get('/', [PaymentSettingsController::class, 'index'])->name('index');
    Route::post('/karty', [PaymentSettingsController::class, 'storeCard'])->name('cards.store');
    Route::post('/karty/{paymentMethod}/domyslna', [PaymentSettingsController::class, 'makeDefault'])->name('cards.default');
    Route::delete('/karty/{paymentMethod}', [PaymentSettingsController::class, 'destroyCard'])->name('cards.destroy');
    Route::put('/wyplaty', [PaymentSettingsController::class, 'updatePayout'])->name('payout.update');
});
