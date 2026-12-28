<?php

use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

// The customer website. No session: visitors and Google need no cookie here.
Route::withoutMiddleware('web')->group(function () {
    Route::get('/', [WebsiteController::class, 'home']);
    Route::get('robots.txt', [WebsiteController::class, 'robots']);
    Route::get('sitemap.xml', [WebsiteController::class, 'sitemap']);

    // Every address nothing else uses
    Route::fallback([WebsiteController::class, 'page'])
        ->where('fallbackPlaceholder', '(?!(?:api|storage|livewire[^/]*)(?:/|$)).*');
});
