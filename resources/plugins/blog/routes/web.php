<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\Blog\Http\Controllers\BlogSettingsController;
use Plugins\Blog\Http\Controllers\CategoryController;
use Plugins\Blog\Http\Controllers\PostController;
use Plugins\Blog\Http\Controllers\PublicPostController;
use Plugins\Blog\Http\Controllers\ReportController;
use Plugins\Blog\Http\Controllers\TagController;

$adminDir = Helpers::adminPrefix();

// Public: post view counter, called once per page load by the theme script.
Route::middleware(['web', 'throttle:60,1'])
    ->post('/api/posts/{id}/view', [PublicPostController::class, 'trackView'])
    ->whereNumber('id')
    ->name('post.view');

Route::middleware(['web', 'auth', 'verified'])->prefix($adminDir.'/settings')->name('settings.')->group(function () {
    Route::get('/blog', [BlogSettingsController::class, 'edit'])->name('blog');
    Route::put('/blog', [BlogSettingsController::class, 'update'])->name('blog.update');
});

Route::middleware(['web', 'auth', 'verified'])->prefix($adminDir.'/blog')->name('blog.')->group(function () {

    // Posts - bulk routes FIRST to avoid clashing with posts/{post}
    Route::delete('posts/bulk-destroy', [PostController::class, 'bulkDestroy'])->middleware(['can:blog.posts.delete', 'throttle:frnkln.destructive'])->name('posts.bulk_destroy');
    Route::put('posts/bulk-status', [PostController::class, 'bulkStatus'])->middleware('can:blog.posts.edit')->name('posts.bulk_status');

    // Posts resource routes
    Route::get('posts', [PostController::class, 'index'])->middleware('can:blog.posts.view')->name('posts.index');
    Route::get('posts/create', [PostController::class, 'create'])->middleware('can:blog.posts.create')->name('posts.create');
    Route::post('posts', [PostController::class, 'store'])->middleware('can:blog.posts.create')->name('posts.store');
    Route::get('posts/{post}/edit', [PostController::class, 'edit'])->middleware('can:blog.posts.edit')->name('posts.edit');
    Route::put('posts/{post}', [PostController::class, 'update'])->middleware('can:blog.posts.edit')->name('posts.update');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->middleware(['can:blog.posts.delete', 'throttle:frnkln.destructive'])->name('posts.destroy');

    // Categories - bulk routes FIRST to avoid clashing with categories/{category}
    Route::delete('categories/bulk-destroy', [CategoryController::class, 'bulkDestroy'])->middleware(['can:blog.categories.delete', 'throttle:frnkln.destructive'])->name('categories.bulk_destroy');
    Route::put('categories/bulk-status', [CategoryController::class, 'bulkStatus'])->middleware('can:blog.categories.edit')->name('categories.bulk_status');

    // Categories resource routes
    Route::get('categories', [CategoryController::class, 'index'])->middleware('can:blog.categories.view')->name('categories.index');
    Route::get('categories/create', [CategoryController::class, 'create'])->middleware('can:blog.categories.create')->name('categories.create');
    Route::post('categories', [CategoryController::class, 'store'])->middleware('can:blog.categories.create')->name('categories.store');
    Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->middleware('can:blog.categories.edit')->name('categories.edit');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->middleware('can:blog.categories.edit')->name('categories.update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->middleware(['can:blog.categories.delete', 'throttle:frnkln.destructive'])->name('categories.destroy');

    // Tags
    Route::get('tags', [TagController::class, 'index'])->middleware('can:blog.posts.view')->name('tags.index');
    Route::post('tags', [TagController::class, 'store'])->middleware('can:blog.posts.create')->name('tags.store');

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->middleware('can:blog.reports.view')->name('reports.index');

});
