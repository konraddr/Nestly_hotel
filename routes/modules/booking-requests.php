<?php

use App\Http\Controllers\BookingRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can.manage.hotels'])->prefix('manage/prosby')->name('manage.booking-requests.')->group(function () {
    Route::post('/{booking}/akceptuj', [BookingRequestController::class, 'accept'])->name('accept');
    Route::post('/{booking}/odrzuc', [BookingRequestController::class, 'reject'])->name('reject');
});
