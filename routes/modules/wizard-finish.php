<?php

use App\Http\Controllers\PropertyWizardFinishController;
use Illuminate\Support\Facades\Route;

// T55 – Kreator oferty, kroki 4–6 i tryb edycji (Daniel).
// Adres /etap/{step} jest inny niż u Piotra (/krok/{step}), żeby trasy się nie nadpisywały.
Route::middleware(['auth', 'can.manage.hotels:create'])
    ->prefix('manage/kreator')
    ->name('manage.wizard.')
    ->group(function () {
        Route::get('/etap/{step}', [PropertyWizardFinishController::class, 'show'])
            ->whereIn('step', [4, 5, 6])
            ->name('finish.step');

        Route::post('/etap/{step}', [PropertyWizardFinishController::class, 'save'])
            ->whereIn('step', [4, 5, 6])
            ->name('finish.save');

        Route::post('/publikuj', [PropertyWizardFinishController::class, 'publish'])
            ->name('publish');

        Route::get('/{hotel}/edytuj', [PropertyWizardFinishController::class, 'edit'])
            ->name('edit');

        Route::get('/zdjecie/{filename}', [PropertyWizardFinishController::class, 'photo'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('finish.photo');
    });
