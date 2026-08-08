<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NoteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::prefix('v1/auth')->name('v1.auth.')->group(function () {

    // Authentication routes
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', function (Request $request) {
            return response()->json([
                'data' => ['user' => $request->user(),],
            ], 200);
        });
    });
});

Route::prefix('v1')->name('v1.')->middleware('auth:sanctum')->group(function () {
    Route::apiResource('notes', NoteController::class);
});