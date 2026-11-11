<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\Members\Http\Controllers\Admin\MemberController;
use Plugins\Members\Http\Controllers\Admin\MemberSettingsController;
use Plugins\Members\Http\Controllers\Auth\MemberLoginController;
use Plugins\Members\Http\Controllers\Auth\MemberPasswordResetController;
use Plugins\Members\Http\Controllers\Auth\MemberRegisterController;
use Plugins\Members\Http\Controllers\Portal\MemberDashboardController;
use Plugins\Members\Http\Controllers\Portal\MemberProfileController;

/*
|--------------------------------------------------------------------------
| Public Member Auth Routes (Theme Integration)
|--------------------------------------------------------------------------
*/
Route::middleware(['web', 'member.guest'])->group(function () {
    Route::get('/login', [MemberLoginController::class, 'create'])->name('member.login');
    Route::post('/login', [MemberLoginController::class, 'store'])->middleware('throttle:6,1')->name('member.login.store');

    Route::get('/register', [MemberRegisterController::class, 'create'])->name('member.register');
    Route::post('/register', [MemberRegisterController::class, 'store'])->middleware('throttle:6,1')->name('member.register.store');

    Route::get('/forgot-password', [MemberPasswordResetController::class, 'createRequest'])->name('member.password.request');
    Route::post('/forgot-password', [MemberPasswordResetController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('member.password.email');

    Route::get('/reset-password/{token}', [MemberPasswordResetController::class, 'createReset'])->name('member.password.reset');
    Route::post('/reset-password', [MemberPasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('member.password.update');
});

Route::middleware(['web'])->group(function () {
    Route::post('/logout', [MemberLoginController::class, 'destroy'])->name('member.logout');
});

/*
|--------------------------------------------------------------------------
| Protected Member Portal Routes (/account)
|--------------------------------------------------------------------------
*/
Route::middleware(['web', 'member.auth', 'member.active'])->prefix('account')->group(function () {
    Route::get('/', function () {
        return redirect()->route('member.account');
    });
    Route::get('/profile', [MemberDashboardController::class, 'index'])->name('member.account');
    Route::get('/profile/edit', [MemberProfileController::class, 'edit'])->name('member.profile');
    Route::put('/profile', [MemberProfileController::class, 'update'])->name('member.profile.update');
    Route::put('/password', [MemberProfileController::class, 'updatePassword'])->name('member.password.update_password');
});

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes (/admin/members or /dashboard/members)
|--------------------------------------------------------------------------
*/
$adminDir = Helpers::adminPrefix();

Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/settings')
    ->name('settings.')
    ->group(function () {
        Route::get('/members', [MemberSettingsController::class, 'index'])->name('members');
        Route::match(['put', 'post'], '/members', [MemberSettingsController::class, 'update'])->name('members.update');
    });

Route::redirect($adminDir.'/plugins/members/settings', '/'.$adminDir.'/settings/members');

// Canonical members.* routes
Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/members')
    ->name('members.')
    ->group(function () {
        Route::get('/', [MemberController::class, 'index'])->middleware('can:members.view')->name('index');
        Route::get('/create', [MemberController::class, 'create'])->middleware('can:members.create')->name('create');
        Route::post('/', [MemberController::class, 'store'])->middleware('can:members.create')->name('store');
        Route::get('/settings', fn () => redirect()->route('settings.members'));
        Route::delete('/bulk', [MemberController::class, 'bulkDestroy'])->middleware(['can:members.delete', 'throttle:frnkln.destructive'])->name('bulk_destroy');
        Route::put('/bulk/status', [MemberController::class, 'bulkStatus'])->middleware('can:members.edit')->name('bulk_status');
        Route::get('/{member}/edit', [MemberController::class, 'edit'])->middleware('can:members.edit')->name('edit');
        Route::put('/{member}', [MemberController::class, 'update'])->middleware('can:members.edit')->name('update');
        Route::delete('/{member}', [MemberController::class, 'destroy'])->middleware(['can:members.delete', 'throttle:frnkln.destructive'])->name('destroy');
    });
