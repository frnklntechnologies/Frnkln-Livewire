<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\Slider\Http\Controllers\SliderController;
use Plugins\Slider\Http\Controllers\SliderSettingsController;

$adminDir = Helpers::adminPrefix();

Route::middleware(['web', 'auth', 'verified'])->prefix($adminDir.'/settings')->name('settings.')->group(function () {
    Route::get('/slider', [SliderSettingsController::class, 'edit'])->name('slider');
    Route::put('/slider', [SliderSettingsController::class, 'update'])->name('slider.update');
});

Route::redirect($adminDir.'/plugins/slider/settings', '/'.$adminDir.'/settings/slider', 301);

Route::middleware(['web', 'auth', 'verified'])->prefix($adminDir.'/slider')->name('slider.')->group(function () {
    Route::get('/', [SliderController::class, 'index'])->middleware('can:slider.view')->name('index');
    Route::get('/create', [SliderController::class, 'create'])->middleware('can:slider.create')->name('create');
    Route::post('/', [SliderController::class, 'store'])->middleware('can:slider.create')->name('store');
    Route::delete('/bulk-destroy', [SliderController::class, 'bulkDestroy'])->middleware(['can:slider.delete', 'throttle:frnkln.destructive'])->name('bulk_destroy');
    Route::put('/bulk-status', [SliderController::class, 'bulkStatus'])->middleware('can:slider.edit')->name('bulk_status');
    Route::get('/{slider}/edit', [SliderController::class, 'edit'])->middleware('can:slider.edit')->name('edit');
    Route::put('/{slider}', [SliderController::class, 'update'])->middleware('can:slider.edit')->name('update');
    Route::delete('/{slider}', [SliderController::class, 'destroy'])->middleware(['can:slider.delete', 'throttle:frnkln.destructive'])->name('destroy');
});
