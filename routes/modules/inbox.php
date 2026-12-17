<?php

use App\Http\Controllers\InboxController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/wiadomosci', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('/wiadomosci/{hotel}', [InboxController::class, 'show'])->name('inbox.show');
});
