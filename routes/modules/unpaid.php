<?php

use App\Http\Controllers\UnpaidBookingController;
use Illuminate\Support\Facades\Route;

// T59 – Niezapłacone rezerwacje (Konrad).
Route::middleware(['auth', 'can.manage.hotels'])
    ->prefix('manage/niezaplacone')
    ->name('manage.unpaid.')
    ->group(function () {
        Route::get('/', [UnpaidBookingController::class, 'index'])->name('index');
        Route::post('/przypomnij-wszystkim', [UnpaidBookingController::class, 'remindAll'])->name('remind-all');
        Route::post('/{booking}/przypomnij', [UnpaidBookingController::class, 'remind'])->name('remind');
        Route::post('/{booking}/kara', [UnpaidBookingController::class, 'lateFee'])->name('late-fee');
        Route::post('/{booking}/oplacona', [UnpaidBookingController::class, 'markPaid'])->name('paid');
    });
