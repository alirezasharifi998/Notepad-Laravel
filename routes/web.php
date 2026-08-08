<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('notes');
});


Route::post('/spa/login', function (Request $request) {
    $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (!Auth::attempt($request->validated())) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    $request->session()->regenerate();

    return response()->json(['message' => 'Logged in', 'user' => Auth::user()]);
})->middleware('web');

Route::post('/spa/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return response()->json(['message' => 'Logged out']);
})->middleware(['web', 'auth:sanctum']);