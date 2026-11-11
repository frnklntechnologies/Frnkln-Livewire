<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\Blueprints\Http\Controllers\BlueprintController;
use Plugins\Blueprints\Http\Controllers\BlueprintSettingsController;

$adminDir = Helpers::adminPrefix();

Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/settings')
    ->name('settings.')
    ->group(function () {
        Route::get('/blueprints', [BlueprintSettingsController::class, 'edit'])->name('blueprints');
        Route::put('/blueprints', [BlueprintSettingsController::class, 'update'])->name('blueprints.update');
        Route::post('/blueprints/clear-cache', [BlueprintSettingsController::class, 'clearCache'])->middleware('throttle:frnkln.destructive')->name('blueprints.clear_cache');
    });

Route::redirect($adminDir.'/plugins/blueprints/settings', '/'.$adminDir.'/settings/blueprints', 301);

Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/blueprints')
    ->name('blueprints.')
    ->group(function () {
        Route::get('/', [BlueprintController::class, 'index'])->middleware('can:blueprints.view')->name('index');
        Route::get('/create', [BlueprintController::class, 'create'])->middleware('can:blueprints.create')->name('create');
        Route::post('/', [BlueprintController::class, 'store'])->middleware('can:blueprints.create')->name('store');
        Route::delete('/bulk-destroy', [BlueprintController::class, 'bulkDestroy'])->middleware(['can:blueprints.delete', 'throttle:frnkln.destructive'])->name('bulk_destroy');
        Route::put('/bulk-status', [BlueprintController::class, 'bulkStatus'])->middleware('can:blueprints.edit')->name('bulk_status');
        Route::get('/{blueprint}/edit', [BlueprintController::class, 'edit'])->middleware('can:blueprints.edit')->name('edit');
        Route::put('/{blueprint}', [BlueprintController::class, 'update'])->middleware('can:blueprints.edit')->name('update');
        Route::delete('/{blueprint}', [BlueprintController::class, 'destroy'])->middleware(['can:blueprints.delete', 'throttle:frnkln.destructive'])->name('destroy');
        Route::patch('/{blueprint}/toggle', [BlueprintController::class, 'toggleActive'])->middleware('can:blueprints.edit')->name('toggle');
    });
