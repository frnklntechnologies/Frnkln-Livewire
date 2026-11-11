<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\Faq\Http\Controllers\FaqCategoryController;
use Plugins\Faq\Http\Controllers\FaqItemController;
use Plugins\Faq\Models\FaqCategory;

$adminDir = Helpers::adminPrefix();

Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/faq')
    ->name('faq.')
    ->group(function () {
        // ---- FAQ Categories ----
        Route::delete('categories/bulk-destroy', [FaqCategoryController::class, 'bulkDestroy'])
            ->middleware(['can:faq.categories.delete', 'throttle:frnkln.destructive'])
            ->name('categories.bulk_destroy');
        Route::get('categories', [FaqCategoryController::class, 'index'])
            ->middleware('can:faq.categories.view')
            ->name('categories.index');
        Route::get('categories/create', [FaqCategoryController::class, 'create'])
            ->middleware('can:faq.categories.create')
            ->name('categories.create');
        Route::post('categories', [FaqCategoryController::class, 'store'])
            ->middleware('can:faq.categories.create')
            ->name('categories.store');
        Route::get('categories/{faqCategory}/edit', [FaqCategoryController::class, 'edit'])
            ->middleware('can:faq.categories.edit')
            ->name('categories.edit');
        Route::put('categories/{faqCategory}', [FaqCategoryController::class, 'update'])
            ->middleware('can:faq.categories.edit')
            ->name('categories.update');
        Route::delete('categories/{faqCategory}', [FaqCategoryController::class, 'destroy'])
            ->middleware(['can:faq.categories.delete', 'throttle:frnkln.destructive'])
            ->name('categories.destroy');

        // ---- FAQ Items (Questions) ----
        Route::delete('items/bulk-destroy', [FaqItemController::class, 'bulkDestroy'])
            ->middleware(['can:faq.items.delete', 'throttle:frnkln.destructive'])
            ->name('items.bulk_destroy');
        Route::get('items', [FaqItemController::class, 'index'])
            ->middleware('can:faq.items.view')
            ->name('items.index');
        Route::get('items/create', [FaqItemController::class, 'create'])
            ->middleware('can:faq.items.create')
            ->name('items.create');
        Route::post('items', [FaqItemController::class, 'store'])
            ->middleware('can:faq.items.create')
            ->name('items.store');
        Route::get('items/{faqItem}/edit', [FaqItemController::class, 'edit'])
            ->middleware('can:faq.items.edit')
            ->name('items.edit');
        Route::put('items/{faqItem}', [FaqItemController::class, 'update'])
            ->middleware('can:faq.items.edit')
            ->name('items.update');
        Route::delete('items/{faqItem}', [FaqItemController::class, 'destroy'])
            ->middleware(['can:faq.items.delete', 'throttle:frnkln.destructive'])
            ->name('items.destroy');
    });

// Public API
Route::prefix('api/faq')->middleware('throttle:60,1')->name('faq.api.')->group(function () {
    Route::get('/', function () {
        $categories = FaqCategory::where('status', 'published')
            ->with(['faqs' => fn ($q) => $q->where('status', 'published')->orderBy('order')])
            ->orderBy('order')
            ->get();

        return response()->json($categories);
    })->name('list');
});
