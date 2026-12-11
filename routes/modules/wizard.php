<?php

use App\Http\Controllers\PropertyWizardController;
use Illuminate\Support\Facades\Route;

// T54 – Kreator oferty, kroki 1–3 (Piotr). Kroki 4–6 Daniela są pod /manage/kreator/etap/{step}.
Route::middleware(['auth', 'can.manage.hotels:create'])
    ->prefix('manage/kreator')
    ->name('manage.wizard.')
    ->group(function () {
        Route::get('/krok/{step}', [PropertyWizardController::class, 'show'])
            ->whereIn('step', [1, 2, 3])
            ->name('step');

        Route::post('/krok/{step}', [PropertyWizardController::class, 'save'])
            ->whereIn('step', [1, 2, 3])
            ->name('save');
    });
