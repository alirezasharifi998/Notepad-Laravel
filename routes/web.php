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

    if (!Auth::attempt($request->only('email', 'password'))) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    $request->session()->regenerate();

    return response()->json(['message' => 'Logged in', 'user' => Auth::user()]);
})->middleware('web');