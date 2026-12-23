<?php

use Illuminate\Support\Facades\Route;

// A shortcut for our own computers. On the live domain "/" is the customer
// website (frontend/dist), so the admin address must never show there.
Route::get('/', function () {
    abort_if(app()->isProduction(), 404);

    return redirect(config('app.admin_path'));
});
