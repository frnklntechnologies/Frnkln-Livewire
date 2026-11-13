<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\PasswordConfirmationStatusController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardPartialsController;
use App\Http\Controllers\EditLockController;
use App\Http\Controllers\KanbanController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LockScreenController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageBuilderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Platform\AuditLogController;
use App\Http\Controllers\Platform\CleanupController;
use App\Http\Controllers\Platform\CronjobController;
use App\Http\Controllers\Platform\MaintenanceController;
use App\Http\Controllers\Platform\MenuController;
use App\Http\Controllers\Platform\PlatformController;
use App\Http\Controllers\Platform\PluginController;
use App\Http\Controllers\Platform\RoleController;
use App\Http\Controllers\Platform\ThemesController;
use App\Http\Controllers\Platform\ThemeWidgetsController;
use App\Http\Controllers\Platform\UserController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\SearchController;
use Frnkln\Plugins\Http\Controllers\PluginSettingsController;
use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard Routes
|--------------------------------------------------------------------------
|
| Routes for the admin dashboard panel. All routes are prefixed with
| the configured admin directory (default 'admin') and require authentication.
|
*/

// Panel language (language switcher of the dashboard and of its sign-in screens, which run under the same prefix,
// so it cannot require authentication). Exclusive to the panel: the public site has no language switcher.
Route::post(Helpers::adminPrefix().'/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

Route::middleware(['auth:web', 'verified'])->prefix(Helpers::adminPrefix())->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/layout', [DashboardController::class, 'updateLayout'])->name('dashboard.layout.update');
    Route::post('/layout/reset', [DashboardController::class, 'resetLayout'])->middleware('throttle:frnkln.destructive')->name('dashboard.layout.reset');

    require __DIR__.'/settings.php';

    Route::get('/search', [SearchController::class, 'search'])->name('search');

    Route::get('/_partials/navigation', [DashboardPartialsController::class, 'navigation'])->name('dashboard.navigation');

    Route::get('/_partials/{partial}', [DashboardPartialsController::class, 'show'])
        ->whereIn('partial', array_keys(DashboardPartialsController::PARTIALS))
        ->name('dashboard.partials');

    // Notification Center Routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread', [NotificationController::class, 'unread'])->name('unread');
        Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::delete('/clear-read', [NotificationController::class, 'clearRead'])->middleware('throttle:frnkln.destructive')->name('clear-read');
        Route::delete('/{notification}', [NotificationController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('destroy');
    });

    Route::get('/platform', [PlatformController::class, 'index'])->name('platform.index');

    Route::prefix('platform/cleanup')->name('cleanup.')->group(function () {
        Route::get('/', [CleanupController::class, 'index'])->name('index');
        Route::post('/clear', [CleanupController::class, 'clear'])->middleware('throttle:frnkln.destructive')->name('clear');
        Route::post('/clear-all', [CleanupController::class, 'clearAll'])->middleware('throttle:frnkln.destructive')->name('clear-all');
    });

    Route::prefix('platform/maintenance')->name('maintenance.')->group(function () {
        Route::get('/', [MaintenanceController::class, 'index'])->name('index');
        Route::post('/generate-token', [MaintenanceController::class, 'generateToken'])->name('generate-token');
        Route::post('/cancel', [MaintenanceController::class, 'cancel'])->middleware('throttle:frnkln.destructive')->name('cancel');
        Route::post('/activate', [MaintenanceController::class, 'activate'])->middleware('throttle:frnkln.destructive')->name('activate');
        Route::post('/deactivate', [MaintenanceController::class, 'deactivate'])->middleware('throttle:frnkln.destructive')->name('deactivate');
    });

    Route::prefix('plugins')->name('plugins.')->group(function () {
        Route::get('/', [PluginController::class, 'index'])->name('index');
        Route::get('/{id}/screenshot', [PluginController::class, 'screenshot'])->name('screenshot');
        Route::post('/toggle', [PluginController::class, 'toggle'])->middleware('throttle:frnkln.destructive')->name('toggle');
        Route::get('/{plugin}/settings', [PluginSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/{plugin}/settings', [PluginSettingsController::class, 'update'])->name('settings.update');
        Route::delete('/{id}', [PluginController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('destroy');
    });

    Route::prefix('themes')->name('themes.')->group(function () {
        Route::get('/', [ThemesController::class, 'index'])->name('index');

        // Widgets of the active theme's widget areas (Appearance → Widgets).
        Route::get('/widgets', [ThemeWidgetsController::class, 'index'])->name('widgets.index');
        Route::post('/widgets', [ThemeWidgetsController::class, 'store'])->name('widgets.store');
        Route::post('/widgets/reorder', [ThemeWidgetsController::class, 'reorder'])->middleware('throttle:60,1')->name('widgets.reorder');
        Route::put('/widgets/{widget}', [ThemeWidgetsController::class, 'update'])->name('widgets.update');
        Route::delete('/widgets/{widget}', [ThemeWidgetsController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('widgets.destroy');

        // Demo content (presets of theme.json).
        Route::post('/{id}/presets/{preset}', [ThemesController::class, 'importPreset'])->middleware('throttle:frnkln.destructive')->name('presets.import');

        Route::get('/{id}/screenshot', [ThemesController::class, 'screenshot'])->name('screenshot');
        Route::get('/{id}/impact', [ThemesController::class, 'impact'])->middleware('throttle:60,1')->name('impact');
        Route::post('/{id}/activate', [ThemesController::class, 'activate'])->middleware('throttle:frnkln.destructive')->name('activate');
        Route::delete('/{id}', [ThemesController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('destroy');
    });

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Kanban Board
    Route::prefix('kanban')->name('kanban.')->group(function () {
        Route::get('/', [KanbanController::class, 'index'])->name('index');
        Route::post('/tasks', [KanbanController::class, 'storeTask'])->name('tasks.store');
        Route::put('/tasks/{task}', [KanbanController::class, 'updateTask'])->name('tasks.update');
        Route::delete('/tasks/{task}', [KanbanController::class, 'destroyTask'])->middleware('throttle:frnkln.destructive')->name('tasks.destroy');
        Route::post('/tasks/reorder', [KanbanController::class, 'reorderTasks'])->name('tasks.reorder');

        Route::post('/columns', [KanbanController::class, 'storeColumn'])->name('columns.store');
        Route::put('/columns/{column}', [KanbanController::class, 'updateColumn'])->name('columns.update');
        Route::delete('/columns/{column}', [KanbanController::class, 'destroyColumn'])->middleware('throttle:frnkln.destructive')->name('columns.destroy');
        Route::post('/columns/reorder', [KanbanController::class, 'reorderColumns'])->name('columns.reorder');

        Route::post('/tasks/{task}/comments', [KanbanController::class, 'storeComment'])->name('tasks.comments.store');
        Route::delete('/comments/{comment}', [KanbanController::class, 'destroyComment'])->middleware('throttle:frnkln.destructive')->name('comments.destroy');
        Route::post('/tasks/{task}/attachments', [KanbanController::class, 'storeAttachment'])->name('tasks.attachments.store');
        Route::delete('/attachments/{attachment}', [KanbanController::class, 'destroyAttachment'])->middleware('throttle:frnkln.destructive')->name('attachments.destroy');
        Route::post('/tasks/{task}/checklists', [KanbanController::class, 'storeChecklist'])->name('tasks.checklists.store');
        Route::patch('/checklists/{checklist}/toggle', [KanbanController::class, 'toggleChecklist'])->name('checklists.toggle');
        Route::delete('/checklists/{checklist}', [KanbanController::class, 'destroyChecklist'])->middleware('throttle:frnkln.destructive')->name('checklists.destroy');
    });

    // Menu Management
    Route::delete('menus/bulk', [MenuController::class, 'bulkDestroy'])->middleware('throttle:frnkln.destructive')->name('menus.bulk.destroy');
    Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('menus.destroy');
    Route::resource('menus', MenuController::class)->except(['destroy', 'show']);

    // Audit Logs
    Route::get('/platform/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::post('/platform/audit-logs/report', [AuditLogController::class, 'sendReport'])->middleware('throttle:6,1')->name('audit-logs.report');
    Route::delete('/platform/audit-logs/delete-all', [AuditLogController::class, 'destroyAll'])->middleware('throttle:frnkln.destructive')->name('audit-logs.destroy-all');

    // Cronjob
    Route::get('/platform/cronjob', [CronjobController::class, 'index'])->name('cronjob.index');

    // Revisions (generic, type-whitelisted inside the controller)
    Route::get('/revisions/{type}/{id}', [RevisionController::class, 'index'])->name('revisions.index');
    Route::post('/revisions/{type}/{id}/{revision}/restore', [RevisionController::class, 'restore'])->whereNumber('revision')->name('revisions.restore');
    Route::delete('/revisions/{type}/{id}/bulk', [RevisionController::class, 'bulkDestroy'])->middleware('throttle:frnkln.destructive')->name('revisions.bulk-destroy');
    Route::delete('/revisions/{type}/{id}/clear', [RevisionController::class, 'clear'])->middleware('throttle:frnkln.destructive')->name('revisions.clear');
    Route::delete('/revisions/{type}/{id}/{revision}', [RevisionController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->whereNumber('revision')->name('revisions.destroy');
    // Role Management
    Route::delete('platform/roles/bulk', [RoleController::class, 'bulkDestroy'])->middleware('throttle:frnkln.destructive')->name('roles.bulk.destroy');
    Route::delete('platform/roles/{role}', [RoleController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('roles.destroy');
    Route::resource('platform/roles', RoleController::class)->except(['destroy', 'show']);

    // User Management
    Route::put('platform/users/bulk/status', [UserController::class, 'bulkStatus'])->name('users.bulk.status');
    Route::post('platform/users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('throttle:frnkln.destructive')->name('users.reset-password');
    Route::delete('platform/users/bulk', [UserController::class, 'bulkDestroy'])->middleware('throttle:frnkln.destructive')->name('users.bulk.destroy');
    Route::delete('platform/users/{user}', [UserController::class, 'destroy'])->middleware('throttle:frnkln.destructive')->name('users.destroy');
    Route::resource('platform/users', UserController::class)->except(['destroy', 'show']);

    // Edit Lock Concurrency Routes
    Route::prefix('api/edit-lock')->name('edit-lock.')->group(function () {
        Route::post('/heartbeat', [EditLockController::class, 'heartbeat'])->name('heartbeat');
        Route::post('/release', [EditLockController::class, 'release'])->name('release');
        Route::post('/takeover', [EditLockController::class, 'takeover'])->name('takeover');
    });

    // Pages Routes
    Route::prefix('pages')->name('pages.')->group(function () {
        Route::get('/', [PageController::class, 'index'])->middleware('can:pages.view')->name('index');
        Route::get('/create', [PageController::class, 'create'])->middleware('can:pages.create')->name('create');
        Route::post('/', [PageController::class, 'store'])->middleware('can:pages.create')->name('store');
        Route::post('/builder/block-preview', [PageBuilderController::class, 'previewBlock'])->middleware(['can:pages.edit', 'throttle:120,1'])->name('builder.block_preview');
        Route::get('/{page}/builder', [PageBuilderController::class, 'edit'])->middleware('can:pages.edit')->name('builder');
        Route::put('/{page}/builder', [PageBuilderController::class, 'update'])->middleware('can:pages.edit')->name('builder.update');
        Route::get('/{page}/edit', [PageController::class, 'edit'])->middleware('can:pages.edit')->name('edit');
        Route::put('/{page}', [PageController::class, 'update'])->middleware('can:pages.edit')->name('update');
        Route::delete('/{page}', [PageController::class, 'destroy'])->middleware(['can:pages.delete', 'throttle:frnkln.destructive'])->name('destroy');
        Route::post('/bulk-update', [PageController::class, 'bulkUpdate'])->middleware('can:pages.edit')->name('bulk-update');
        Route::post('/bulk-delete', [PageController::class, 'bulkDelete'])->middleware(['can:pages.delete', 'throttle:frnkln.destructive'])->name('bulk-delete');
    });
});

Route::middleware(['auth'])->prefix(Helpers::adminPrefix())->group(function () {
    Route::get('/user/password-confirmation-status', PasswordConfirmationStatusController::class)->name('user-password.confirmation-status');

    // Lock screen routes
    Route::get('/lock', [LockScreenController::class, 'show'])->name('user.lock-screen');
    Route::post('/lock', [LockScreenController::class, 'unlock'])->middleware('throttle:10,1')->name('user.unlock');
    Route::post('/lock/trigger', [LockScreenController::class, 'lock'])->name('user.lock');
});
