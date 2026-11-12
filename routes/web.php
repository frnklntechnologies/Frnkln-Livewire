<?php

use App\Auth\Controllers\CheckEmailController;
use App\Auth\Controllers\SocialAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| This file loads the separated route files for the dashboard (admin panel)
| and website (public frontend). Social auth routes are shared between both.
|
*/

// Social Auth (shared between dashboard and website)
Route::get('auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
Route::get('auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback')->middleware('throttle:10,1');
Route::post('auth/{provider}/disconnect', [SocialAuthController::class, 'disconnect'])->name('social.disconnect')->middleware(['auth', 'throttle:frnkln.destructive']);

// Registration validation
Route::post('auth/check-email', CheckEmailController::class)
    ->name('auth.check_email')
    ->middleware('throttle:10,1');

// Load separated route files
// Dashboard must be loaded BEFORE the public website routes because they end
// with the /{slug} catch-all route, which must be registered last.
require __DIR__.'/dashboard.php';

// Public website (core-owned; the active theme may add extra routes in its routes/web.php).
require __DIR__.'/website.php';
