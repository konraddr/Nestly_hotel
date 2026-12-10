<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Enums\UserPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

class BecomeHostController extends Controller
{
    public function show()
    {
        return view('host.become');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(array_column(PropertyType::cases(), 'value'))],
        ]);

        $user = $request->user();

        if ($user->hasPermission(UserPermission::Client)) {
            $user->update(['permission' => UserPermission::Owner]);
        }

        $type = $validated['type'];

        if (Route::has('manage.wizard.step')) {
            return redirect()->route('manage.wizard.step', [
                'step' => 1,
                'type' => $type,
            ]);
        }

        return redirect()->route('manage.hotels.create', [
            'type' => $type,
        ]);
    }
}
