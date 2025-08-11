<?php

use Illuminate\Support\Facades\Route;
use App\Support\Api\ApiResponse;



Route::prefix('v1')->group(function () {
    Route::get('/login', function () {
        return ApiResponse::error('Unauthorized', 401, 'Please login first');
    })->name('login');
});
