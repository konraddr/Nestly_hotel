<?php

use App\Http\Controllers\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can.manage.hotels'])->group(function () {
    Route::get('/manage/raporty', [AnalyticsController::class, 'index'])->name('manage.analytics.index');
    Route::get('/manage/raporty/csv', [AnalyticsController::class, 'export'])->name('manage.analytics.export');
});
