<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\MediaManager\Http\Controllers\Api\MediaApiController;
use Plugins\MediaManager\Http\Controllers\FolderController;
use Plugins\MediaManager\Http\Controllers\MediaController;
use Plugins\MediaManager\Http\Controllers\MediaSettingsController;

Route::middleware(['web', 'auth', 'verified'])->prefix(Helpers::adminPrefix().'/media')->name('media.')->group(function () {
    Route::post('/ping', function () {
        return response('Pong', 200);
    })->name('ping');

    // Core Media Routes
    Route::get('/', [MediaController::class, 'index'])->middleware('can:media.view')->name('index');
    Route::post('/', [MediaController::class, 'store'])->middleware('can:media.files.upload')->name('store');
    Route::post('/chunk', [MediaController::class, 'uploadChunk'])->middleware('can:media.files.upload')->name('upload-chunk');
    Route::get('/chunk/status', [MediaController::class, 'chunkStatus'])->middleware('can:media.files.upload')->name('chunk-status');
    Route::delete('/chunk/{uploadId}', [MediaController::class, 'cancelChunk'])->middleware(['can:media.files.upload', 'throttle:frnkln.destructive'])->name('chunk-cancel');

    // Bulk Actions
    Route::post('/bulk/favorite', [MediaController::class, 'bulkFavorite'])->middleware('can:media.files.edit')->name('bulk.favorite');
    Route::post('/bulk/download', [MediaController::class, 'bulkDownload'])->middleware('can:media.files.download')->name('bulk.download');
    Route::delete('/bulk/force-delete', [MediaController::class, 'bulkForceDestroy'])->middleware(['can:media.files.force_delete', 'throttle:frnkln.destructive'])->name('bulk.force-delete');
    Route::put('/bulk/restore', [MediaController::class, 'bulkRestore'])->middleware('can:media.files.restore')->name('bulk.restore');
    Route::delete('/bulk', [MediaController::class, 'bulkDestroy'])->middleware(['can:media.files.delete', 'throttle:frnkln.destructive'])->name('bulk.destroy');
    Route::put('/bulk', [MediaController::class, 'bulkUpdate'])->middleware('can:media.files.edit')->name('bulk.update');

    // Favorites & Track Access
    Route::get('/favorites', [MediaController::class, 'favorites'])->middleware('can:media.view')->name('favorites');
    Route::post('/track-access', [MediaController::class, 'trackAccess'])->middleware('can:media.view')->name('track-access');

    // Trash & Restore
    Route::delete('/trash/empty', [MediaController::class, 'emptyTrash'])->middleware(['can:media.files.force_delete', 'throttle:frnkln.destructive'])->name('trash.empty');
    Route::get('/trash', [MediaController::class, 'trash'])->middleware('can:media.view')->name('trash');
    Route::put('/{media}/restore', [MediaController::class, 'restore'])->middleware('can:media.files.restore')->name('restore');
    Route::delete('/{media}/force-delete', [MediaController::class, 'forceDestroy'])->middleware(['can:media.files.force_delete', 'throttle:frnkln.destructive'])->name('force-delete');

    // Single Item Actions
    Route::post('/{media}/favorite', [MediaController::class, 'toggleFavorite'])->middleware('can:media.files.edit')->name('favorite.toggle');
    Route::post('/{media}/edit-image', [MediaController::class, 'editImage'])->middleware('can:media.files.edit')->name('edit-image');
    Route::get('/{media}/edit', [MediaController::class, 'edit'])->middleware('can:media.view')->name('edit');
    Route::get('/{media}/download', [MediaController::class, 'download'])->middleware('can:media.files.download')->name('download');
    Route::delete('/{media}', [MediaController::class, 'destroy'])->middleware(['can:media.files.delete', 'throttle:frnkln.destructive'])->name('destroy');
    Route::put('/{media}', [MediaController::class, 'update'])->middleware('can:media.files.edit')->name('update'); // Handles rename and move
    Route::get('/{media}/usages', [MediaController::class, 'usages'])->middleware('can:media.view')->name('usages');
    Route::get('/{media}', [MediaController::class, 'show'])->middleware('can:media.view')->name('show');

    // Folder Actions
    Route::post('/folders/{folder}/favorite', [FolderController::class, 'toggleFavorite'])->middleware('can:media.folders.edit')->name('folders.favorite.toggle');
    Route::post('/folders', [FolderController::class, 'store'])->middleware('can:media.folders.create')->name('folders.create');
    Route::put('/folders/{folder}', [FolderController::class, 'update'])->middleware('can:media.folders.edit')->name('folders.update');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->middleware(['can:media.folders.delete', 'throttle:frnkln.destructive'])->name('folders.destroy');
    Route::put('/folders/{folder}/restore', [FolderController::class, 'restore'])->middleware('can:media.folders.restore')->name('folders.restore');
    Route::delete('/folders/{folder}/force-delete', [FolderController::class, 'forceDestroy'])->middleware(['can:media.folders.force_delete', 'throttle:frnkln.destructive'])->name('folders.force-delete');
    Route::get('/folders/{folder}', [FolderController::class, 'show'])->middleware('can:media.view')->name('folders.show');

    // API Routes for Media Picker
    Route::get('/api/index', [MediaApiController::class, 'index'])->middleware('can:media.view')->name('api.index');
});

Route::middleware(['web', 'auth', 'verified'])->prefix(Helpers::adminPrefix().'/settings')->name('settings.')->group(function () {
    Route::get('/media', [MediaSettingsController::class, 'edit'])->middleware('can:media.settings.view')->name('media');
    Route::put('/media', [MediaSettingsController::class, 'update'])->middleware('can:media.settings.update')->name('media.update');
    Route::post('/media/test', [MediaSettingsController::class, 'testConnection'])->middleware(['can:media.settings.view', 'throttle:6,1'])->name('media.test');
});
