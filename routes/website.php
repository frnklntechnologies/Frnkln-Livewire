<?php

use App\Http\Controllers\Website\PublicController;
use Frnkln\Support\Helpers;
use Frnkln\Themes\ThemeManager;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website Routes
|--------------------------------------------------------------------------
|
| Owned by the core: the active theme only renders views. A theme may add extra routes in its own
| routes/web.php, loaded before the core routes so they win over the slug catch-all, which is registered last.
|
*/

$themeRoutes = app(ThemeManager::class)->path('routes/web.php');
if (is_file($themeRoutes)) {
    require $themeRoutes;
}

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::post('locale', [PublicController::class, 'locale'])->middleware('throttle:30,1')->name('locale.update');
Route::get('robots.txt', [PublicController::class, 'robots'])->name('robots');

// Public slug catch-all: pages and content resolved by plugins (blog posts…). Must stay last.
Route::get('/{slug}', [PublicController::class, 'show'])
    ->where('slug', Helpers::reservedSlugsPattern())
    ->name('public.slug');
