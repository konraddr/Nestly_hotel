<?php

use App\Http\Controllers\HotelRoleController;
use Illuminate\Support\Facades\Route;

// T66 – Role i uprawnienia (Piotr). CRUD pod /manage/zespol/role, nazwy manage.roles.*.
Route::middleware(['auth', 'can.manage.hotels'])
    ->prefix('manage/zespol')
    ->name('manage.')
    ->group(function () {
        Route::prefix('role')->name('roles.')->group(function () {
            Route::get('/', [HotelRoleController::class, 'index'])->name('index');
            Route::get('/nowa', [HotelRoleController::class, 'create'])->name('create');
            Route::post('/', [HotelRoleController::class, 'store'])->name('store');
            Route::get('/{role}/edytuj', [HotelRoleController::class, 'edit'])->name('edit');
            Route::put('/{role}', [HotelRoleController::class, 'update'])->name('update');
            Route::delete('/{role}', [HotelRoleController::class, 'destroy'])->name('destroy');
        });

        // Nadanie roli i tytułu pracownikowi obiektu.
        Route::put('/obiekty/{hotel}/pracownicy/{user}', [HotelRoleController::class, 'assign'])
            ->name('team.members.update');
    });
