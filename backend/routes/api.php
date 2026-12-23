<?php

use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerProfileController;
use Illuminate\Support\Facades\Route;

// Contact page form: a few messages a minute per visitor is plenty
Route::post('contact', [ContactMessageController::class, 'store'])->middleware('throttle:5,1');

Route::prefix('customer')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register']);
        Route::post('login', [CustomerAuthController::class, 'login']);
    });

    Route::middleware('auth:customer')->group(function () {
        Route::get('me', [CustomerAuthController::class, 'me']);
        Route::post('logout', [CustomerAuthController::class, 'logout']);

        Route::middleware('throttle:10,1')->group(function () {
            Route::patch('profile', [CustomerProfileController::class, 'update']);
            Route::put('address', [CustomerProfileController::class, 'updateAddress']);
            Route::put('password', [CustomerProfileController::class, 'updatePassword']);
        });
    });
});
