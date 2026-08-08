<?php

use Illuminate\Support\Facades\Route;
use App\Http\Requests\Api\V1\LoginRequest;

Route::get('/', function () {
    return view('notes');
});


Route::post('/spa/login', function (LoginRequest $request) {
    $validated = $request->validated();

    if (!Auth::attempt($validated)) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    $request->session()->regenerate();

    return response()->json(['message' => 'Logged in', 'user' => Auth::user()]);
})->middleware('web');

Route::post('/spa/logout', function (Illuminate\Http\Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return response()->json(['message' => 'Logged out']);
})->middleware('web');