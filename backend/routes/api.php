<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerPasswordResetController;
use App\Http\Controllers\Api\CustomerProfileController;
use App\Http\Controllers\Api\CustomerSocialAuthController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\OrderTrackingController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::get('catalog', [CatalogController::class, 'index'])->middleware('throttle:60,1');
Route::get('seo', [WebsiteController::class, 'seo'])->middleware('throttle:120,1');
Route::post('orders', [CheckoutController::class, 'store'])->middleware('throttle:5,1');
// POST, so the mobile number stays out of addresses and server logs
Route::post('orders/track', [OrderTrackingController::class, 'show'])->middleware('throttle:10,1');

// Reviews of a product: only the approved ones; a new one waits for staff.
// Each has its own count: without a name, looking at pages uses up the tries for sending
Route::get('products/{slug}/reviews', [ReviewController::class, 'index'])->middleware('throttle:60,1,reviews-read');
Route::post('products/{slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1,reviews-write');

// Contact page form: a few messages a minute per visitor is plenty
Route::post('contact', [ContactMessageController::class, 'store'])->middleware('throttle:5,1');
Route::post('newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1');

Route::prefix('customer')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register']);
        Route::post('login', [CustomerAuthController::class, 'login']);
        Route::post('password/code', [CustomerPasswordResetController::class, 'sendCode']);
        Route::post('password/reset', [CustomerPasswordResetController::class, 'reset']);
    });

    // Continue with Google / Facebook. The rest of the API has no session; this needs one
    // to be sure the person coming back is the one who left.
    Route::prefix('social')->group(function () {
        Route::get('providers', [CustomerSocialAuthController::class, 'providers']);

        Route::middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, 'throttle:30,1'])->group(function () {
            Route::post('finish', [CustomerSocialAuthController::class, 'finish']);
            Route::get('{provider}', [CustomerSocialAuthController::class, 'redirect'])->whereIn('provider', ['google', 'facebook']);
            Route::get('{provider}/callback', [CustomerSocialAuthController::class, 'callback'])->whereIn('provider', ['google', 'facebook']);
        });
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
