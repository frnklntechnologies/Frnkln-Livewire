<?php

use App\Models\Setting;
use Frnkln\Support\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Themes\Consora\Http\Controllers\ConsoraThemeController;

/*
|--------------------------------------------------------------------------
| Consora Theme Website Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [ConsoraThemeController::class, 'index'])->name('home');
Route::post('/api/posts/{id}/view', [ConsoraThemeController::class, 'trackView'])
    ->middleware('throttle:60,1')
    ->name('post.view');

Route::post('locale', function (Request $request) {
    $request->validate(['locale' => ['required', 'string', 'in:en,pt_BR']]);
    session()->put('locale', $request->input('locale'));

    return redirect()->back();
})->name('locale.update');

Route::get('robots.txt', function () {
    $content = Setting::getValue('robots_txt', "User-agent: *\nDisallow:");

    return response($content)->header('Content-Type', 'text/plain');
});

// Public slug catch-all — must be last to avoid conflicting with named routes and admin panel
Route::get('/{slug}', [ConsoraThemeController::class, 'show'])
    ->where('slug', Helpers::reservedSlugsPattern())
    ->name('public.slug');
