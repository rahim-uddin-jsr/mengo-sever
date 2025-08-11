<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v2/user')
    ->name('user.')
    ->group(function () {
        Route::get('/', function (Request $request) {
            // This route can be used to return a welcome message or any other user-related information
        return response()->json([
            'message' => 'Welcome to the User API V2',
        ]);
        });
        // Route::post('/register', [AuthController::class, 'register'])->name('register');
        // Route::post('/login', [AuthController::class, 'login'])->name('login');

        // Route::middleware('auth:user')->group(function () {
        //     Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
        //     Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        // });
    });



