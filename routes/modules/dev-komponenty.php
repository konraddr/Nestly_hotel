<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// T87: strona z próbkami komponentów tylko w środowisku lokalnym (nie na serwerze)
if (! app()->isLocal()) {
    return;
}

Route::middleware('auth')->group(function () {
    Route::get('/komponenty', fn () => view('dev.komponenty'))->name('dev.komponenty');

    Route::post('/komponenty', function (Request $request) {
        $request->validate([
            'demo_text' => ['required', 'string'],
            'demo_email' => ['required', 'email'],
            'demo_password' => ['required', 'string'],
            'demo_number' => ['required', 'numeric'],
            'demo_date' => ['required', 'date'],
            'demo_textarea' => ['required', 'string'],
            'demo_select' => ['required', 'string'],
        ], [
            'required' => 'To pole jest wymagane.',
            'email' => 'Podaj prawidłowy adres e-mail.',
            'numeric' => 'Podaj liczbę.',
            'date' => 'Podaj prawidłową datę.',
        ]);

        return back()->with('status', 'Formularz demo zapisany.');
    })->name('dev.komponenty.validate');
});
