<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::prefix('v2/admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', function (Request $request) {
            return response()->json([
                'message' => 'Welcome to the Admin API V1',
            ]);
        });
        // Route::post('/login', [AuthController::class, 'login'])->name('login');

        // Route::middleware('auth:admin')->group(function () {
        //     Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
        // });
    });