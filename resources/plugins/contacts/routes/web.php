<?php

use Frnkln\Plugins\Http\Controllers\PluginSettingsController;
use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;
use Plugins\Contacts\Http\Controllers\ContactController;
use Plugins\Contacts\Http\Controllers\PublicContactController;
use Plugins\Contacts\Models\Contact;

$adminDir = Helpers::adminPrefix();

// Public form submission endpoint
Route::post('/contacts/send', [PublicContactController::class, 'submit'])
    ->middleware(['web', 'throttle:15,1'])
    ->name('contacts.public.submit');

// Settings routes
Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/settings')
    ->name('settings.')
    ->group(function () {
        Route::get('/contacts', [PluginSettingsController::class, 'edit'])
            ->defaults('plugin', 'contacts')
            ->name('contacts');

        Route::put('/contacts', [PluginSettingsController::class, 'update'])
            ->defaults('plugin', 'contacts')
            ->name('contacts.update');
    });

Route::redirect($adminDir.'/plugins/contacts/settings', '/'.$adminDir.'/settings/contacts', 301);

// Admin panel routes
Route::middleware(['web', 'auth', 'verified'])
    ->prefix($adminDir.'/contacts')
    ->name('contacts.')
    ->group(function () {
        Route::delete('bulk-destroy', [ContactController::class, 'bulkDestroy'])
            ->middleware(['can:contacts.delete', 'throttle:frnkln.destructive'])
            ->name('bulk_destroy');

        Route::put('bulk-status', [ContactController::class, 'bulkStatus'])
            ->middleware('can:contacts.update')
            ->name('bulk_status');

        Route::get('/', [ContactController::class, 'index'])
            ->middleware('can:contacts.view')
            ->name('index');

        Route::get('unread', [ContactController::class, 'unread'])
            ->middleware('can:contacts.view')
            ->name('unread');

        Route::post('mark-all-read', [ContactController::class, 'markAllRead'])
            ->middleware('can:contacts.update')
            ->name('mark_all_read');

        Route::patch('{contact}/read', [ContactController::class, 'markAsRead'])
            ->middleware('can:contacts.update')
            ->name('read');

        Route::get('{contact}/view', [ContactController::class, 'show'])
            ->middleware('can:contacts.view')
            ->name('show');

        Route::get('{contact}', function (Contact $contact) {
            $adminDir = Helpers::adminPrefix();

            return redirect("/{$adminDir}/contacts/{$contact->uuid}/view", 301);
        })->middleware('can:contacts.view');

        Route::post('{contact}/reply', [ContactController::class, 'reply'])
            ->middleware('can:contacts.reply')
            ->name('reply');

        Route::post('{contact}/note', [ContactController::class, 'addNote'])
            ->middleware('can:contacts.private_notes')
            ->name('note');

        Route::patch('{contact}/status', [ContactController::class, 'updateStatus'])
            ->middleware('can:contacts.update')
            ->name('status');

        Route::delete('{contact}', [ContactController::class, 'destroy'])
            ->middleware(['can:contacts.delete', 'throttle:frnkln.destructive'])
            ->name('destroy');
    });
