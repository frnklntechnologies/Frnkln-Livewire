<?php

use App\Auth\Controllers\CheckEmailController;
use App\Auth\Controllers\SocialAuthController;
use Frnkln\Facades\Frnkln;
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
// Dashboard must be loaded BEFORE the theme routes because they contain
// the /{slug} catch-all route which must be registered last.
require __DIR__.'/dashboard.php';

// The active theme already falls back to config('frnkln.themes.default').
$activeThemeRoute = Frnkln::getTheme()->path('routes/web.php');
if (file_exists($activeThemeRoute)) {
    require $activeThemeRoute;
}
