<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerOrderController;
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

// Every limit has a name at the end, so each is counted alone. Without one, Laravel counts them
// together, and looking at a few pages would use up the tries for sending an order.
Route::get('catalog', [CatalogController::class, 'index'])->middleware('throttle:60,1,catalog');
Route::get('seo', [WebsiteController::class, 'seo'])->middleware('throttle:120,1,seo');
Route::post('orders', [CheckoutController::class, 'store'])->middleware('throttle:5,1,orders');
Route::post('coupons/check', [CouponController::class, 'check'])->middleware('throttle:10,1,coupons');
// POST, so the mobile number stays out of addresses and server logs
Route::post('orders/track', [OrderTrackingController::class, 'show'])->middleware('throttle:10,1,order-tracking');

// Reviews of a product: only the approved ones; a new one waits for staff.
Route::get('products/{slug}/reviews', [ReviewController::class, 'index'])->middleware('throttle:60,1,reviews-read');
Route::post('products/{slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1,reviews-write');

// Contact page form: a few messages a minute per visitor is plenty
Route::post('contact', [ContactMessageController::class, 'store'])->middleware('throttle:5,1,contact');
Route::post('newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1,newsletter');

Route::prefix('customer')->group(function () {
    Route::middleware('throttle:10,1,sign-in')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register']);
        Route::post('login', [CustomerAuthController::class, 'login']);
        Route::post('password/code', [CustomerPasswordResetController::class, 'sendCode']);
        Route::post('password/reset', [CustomerPasswordResetController::class, 'reset']);
    });

    // Continue with Google / Facebook. The rest of the API has no session; this needs one
    // to be sure the person coming back is the one who left.
    Route::prefix('social')->group(function () {
        Route::get('providers', [CustomerSocialAuthController::class, 'providers']);

        Route::middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, 'throttle:30,1,social-sign-in'])->group(function () {
            Route::post('finish', [CustomerSocialAuthController::class, 'finish']);
            Route::get('{provider}', [CustomerSocialAuthController::class, 'redirect'])->whereIn('provider', ['google', 'facebook']);
            Route::get('{provider}/callback', [CustomerSocialAuthController::class, 'callback'])->whereIn('provider', ['google', 'facebook']);
        });
    });

    Route::middleware('auth:customer')->group(function () {
        Route::get('me', [CustomerAuthController::class, 'me']);
        Route::post('logout', [CustomerAuthController::class, 'logout']);
        Route::get('orders', [CustomerOrderController::class, 'index'])->middleware('throttle:60,1,order-history');

        Route::middleware('throttle:10,1,profile')->group(function () {
            Route::patch('profile', [CustomerProfileController::class, 'update']);
            Route::put('address', [CustomerProfileController::class, 'updateAddress']);
            Route::put('password', [CustomerProfileController::class, 'updatePassword']);
        });
    });
});
