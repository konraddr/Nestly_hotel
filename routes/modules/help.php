<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// T90 – „Pomoc i zgłoszenia”: lista zgłoszeń użytkownika (formularz: manage.reports.create)
Route::middleware('auth')
    ->prefix('manage')
    ->name('manage.')
    ->group(function () {
        Route::get('/zgloszenia', [ReportController::class, 'index'])->name('reports.index');
    });
