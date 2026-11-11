<?php

use App\Account\Controllers\NotificationPreferencesController;
use App\Account\Controllers\PasswordController;
use App\Account\Controllers\ProfileController;
use App\Account\Controllers\SocialConnectionsController;
use App\Account\Controllers\TwoFactorAuthenticationController;
use App\Http\Controllers\Settings\ApiSettingsController;
use App\Http\Controllers\Settings\CaptchaController;
use App\Http\Controllers\Settings\CustomCodeController;
use App\Http\Controllers\Settings\GeneralController;
use App\Http\Controllers\Settings\GoogleAnalyticsController;
use App\Http\Controllers\Settings\MailSettingsController;
use App\Http\Controllers\Settings\SettingsHubController;
use App\Http\Controllers\Settings\SmartTableSettingsController;
use App\Http\Controllers\Settings\SocialLoginSettingsController;
use App\Http\Controllers\Settings\ThemeController;
use App\Http\Controllers\Settings\WebsiteTrackingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('account/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('account/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('account/profile', [ProfileController::class, 'destroy'])
        ->middleware('throttle:frnkln.destructive')
        ->name('profile.destroy');

    Route::get('account/password', [PasswordController::class, 'edit'])->name('user-password.edit');
    Route::put('account/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
    Route::delete('account/sessions/{id}', [PasswordController::class, 'destroySession'])
        ->middleware('throttle:frnkln.destructive')
        ->name('user-sessions.destroy');
    Route::delete('account/sessions', [PasswordController::class, 'destroyOtherSessions'])
        ->middleware('throttle:frnkln.destructive')
        ->name('user-sessions.destroy-others');

    Route::get('account/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    Route::get('account/social-connections', [SocialConnectionsController::class, 'index'])
        ->name('account.social-connections');

    Route::get('account/notifications', [NotificationPreferencesController::class, 'edit'])
        ->name('account.notifications.edit');
    Route::put('account/notifications', [NotificationPreferencesController::class, 'update'])
        ->name('account.notifications.update');

    Route::get('account/appearance', fn () => view('dashboard::pages.account.appearance'))
        ->name('appearance.edit');

    Route::get('account/delete', fn () => view('dashboard::pages.account.delete'))
        ->name('profile.delete');

    // General Settings
    Route::get('settings', [SettingsHubController::class, 'index'])->name('settings.index');
    Route::get('settings/general', [GeneralController::class, 'edit'])->name('settings.general');
    Route::put('settings/general', [GeneralController::class, 'update'])->name('settings.general.update');
    Route::get('settings/smart-tables', [SmartTableSettingsController::class, 'edit'])->name('settings.smart-tables');
    Route::put('settings/smart-tables', [SmartTableSettingsController::class, 'update'])->name('settings.smart-tables.update');

    Route::get('settings/appearance', [SettingsHubController::class, 'appearance'])->name('settings.appearance');

    // Theme
    Route::get('settings/theme', [ThemeController::class, 'edit'])->name('settings.theme');
    Route::put('settings/theme', [ThemeController::class, 'update'])->name('settings.theme.update');

    // Mail
    Route::get('settings/mail', [MailSettingsController::class, 'edit'])->name('settings.mail');
    Route::put('settings/mail/config', [MailSettingsController::class, 'updateConfig'])->name('settings.mail.config.update');
    Route::post('settings/mail/test', [MailSettingsController::class, 'sendTestEmail'])->middleware('throttle:6,1')->name('settings.mail.test');
    Route::put('settings/mail/templates/{id}', [MailSettingsController::class, 'updateTemplate'])->name('settings.mail.templates.update');
    Route::get('settings/mail/templates/{id}/edit', [MailSettingsController::class, 'editTemplate'])->name('settings.mail.templates.edit');
    Route::match(['get', 'post'], 'settings/mail/templates/{id}/preview', [MailSettingsController::class, 'previewTemplate'])->name('settings.mail.templates.preview');
    Route::post('settings/mail/templates/{id}/reset', [MailSettingsController::class, 'resetTemplate'])->middleware('throttle:frnkln.destructive')->name('settings.mail.templates.reset');

    // Analytics
    Route::get('settings/google-analytics', [GoogleAnalyticsController::class, 'edit'])->name('settings.google-analytics');
    Route::put('settings/google-analytics', [GoogleAnalyticsController::class, 'update'])->name('settings.google-analytics.update');
    Route::post('settings/google-analytics/test', [GoogleAnalyticsController::class, 'test'])->middleware('throttle:6,1')->name('settings.google-analytics.test');

    // Website Tracking
    Route::get('settings/website-tracking', [WebsiteTrackingController::class, 'edit'])->name('settings.website-tracking');
    Route::put('settings/website-tracking', [WebsiteTrackingController::class, 'update'])->name('settings.website-tracking.update');

    // CAPTCHA
    Route::get('settings/captcha', [CaptchaController::class, 'edit'])->name('settings.captcha');
    Route::put('settings/captcha', [CaptchaController::class, 'update'])->name('settings.captcha.update');

    // Social Login
    Route::get('settings/social-login', [SocialLoginSettingsController::class, 'edit'])->name('settings.social-login');
    Route::put('settings/social-login', [SocialLoginSettingsController::class, 'update'])->name('settings.social-login.update');

    // API Settings
    Route::get('settings/api', [ApiSettingsController::class, 'edit'])->name('settings.api');
    Route::put('settings/api', [ApiSettingsController::class, 'update'])->name('settings.api.update');
    Route::post('settings/api/keys', [ApiSettingsController::class, 'storeKey'])->name('settings.api.keys.store');
    Route::patch('settings/api/keys/{key}/toggle', [ApiSettingsController::class, 'toggleKey'])->name('settings.api.keys.toggle');
    Route::delete('settings/api/keys/{key}', [ApiSettingsController::class, 'deleteKey'])
        ->middleware('throttle:frnkln.destructive')
        ->name('settings.api.keys.destroy');
    Route::post('settings/api/generate-key', [ApiSettingsController::class, 'generateKey'])->name('settings.api.generate-key');
    Route::delete('settings/api/delete-key', [ApiSettingsController::class, 'deleteLegacyKey'])
        ->middleware('throttle:frnkln.destructive')
        ->name('settings.api.delete-key');

    // Custom Code
    Route::get('custom-css', [CustomCodeController::class, 'editCss'])->name('settings.custom-css');
    Route::put('custom-css', [CustomCodeController::class, 'updateCss'])->name('settings.custom-css.update');
    Route::get('custom-html', [CustomCodeController::class, 'editHtml'])->name('settings.custom-html');
    Route::put('custom-html', [CustomCodeController::class, 'updateHtml'])->name('settings.custom-html.update');
    Route::get('robots-txt', [CustomCodeController::class, 'editRobots'])->name('settings.robots-txt');
    Route::put('robots-txt', [CustomCodeController::class, 'updateRobots'])->name('settings.robots-txt.update');
    Route::post('robots-txt/upload', [CustomCodeController::class, 'uploadRobots'])
        ->middleware('throttle:frnkln.write')
        ->name('settings.robots-txt.upload');

});
