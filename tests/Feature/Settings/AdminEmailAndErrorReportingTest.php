<?php

use App\Mail\CriticalExceptionReportMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\ErrorReportingService;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('general settings can update admin_email array with up to 4 emails', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    $response = $this
        ->actingAs($user)
        ->put(route('settings.general.update'), [
            'admin_title' => 'Frnkln Technologies Admin',
            'admin_email' => ['admin1@example.com', 'admin2@example.com'],
            'timezone' => 'UTC',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
            'error_reporting' => true,
            'enable_idle_timeout' => false,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $saved = json_decode((string) Setting::getValue('general.admin_email'), true);
    expect($saved)->toBe(['admin1@example.com', 'admin2@example.com']);

    // Check GET returns the admin_email array
    $response = $this
        ->actingAs($user)
        ->get(route('settings.general'));

    $response->assertOk()
        ->assertViewIs('dashboard::pages.settings.general')
        ->assertViewHas('settings')
        ->assertViewHas('settings.admin_email', ['admin1@example.com', 'admin2@example.com']);
});

test('general settings rejects more than 4 admin emails or invalid email format', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    // 5 emails (exceeds max 4)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.general.update'), [
            'admin_title' => 'Frnkln Technologies Admin',
            'admin_email' => [
                'a1@example.com',
                'a2@example.com',
                'a3@example.com',
                'a4@example.com',
                'a5@example.com',
            ],
            'timezone' => 'UTC',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
        ]);

    $response->assertSessionHasErrors('admin_email');

    // Invalid email format
    $response = $this
        ->actingAs($user)
        ->put(route('settings.general.update'), [
            'admin_title' => 'Frnkln Technologies Admin',
            'admin_email' => ['not-an-email'],
            'timezone' => 'UTC',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
        ]);

    $response->assertSessionHasErrors('admin_email.0');
});

test('error reporting service sends critical error email to admin emails when in production and error_reporting is enabled', function () {
    Mail::fake();
    Cache::flush();

    Setting::setValue('general.error_reporting', true);
    Setting::setValue('general.admin_email', json_encode(['alert1@example.com', 'alert2@example.com']));

    // Force production-like reporting behavior
    config(['app.env' => 'production']);
    config(['frnkln.force_error_reporting' => true]);

    $service = new ErrorReportingService;
    $exception = new RuntimeException('Database connection failed unexpectedly!');

    $service->report($exception);

    Mail::assertSent(CriticalExceptionReportMail::class, function ($mail) {
        return $mail->hasTo('alert1@example.com') && $mail->hasTo('alert2@example.com');
    });
});

test('error reporting service ignores non-critical and client exceptions', function () {
    Mail::fake();
    Cache::flush();

    Setting::setValue('general.error_reporting', true);
    Setting::setValue('general.admin_email', json_encode(['alert@example.com']));
    config(['frnkln.force_error_reporting' => true]);

    $service = new ErrorReportingService;

    // ValidationException
    $service->report(ValidationException::withMessages(['field' => 'Required']));
    // NotFoundHttpException
    $service->report(new NotFoundHttpException('Page not found'));
    // ThrottleRequestsException
    $service->report(new ThrottleRequestsException('Too many requests'));

    Mail::assertNothingSent();
});

test('error reporting service does not send email when error_reporting is disabled', function () {
    Mail::fake();
    Cache::flush();

    Setting::setValue('general.error_reporting', false);
    Setting::setValue('general.admin_email', json_encode(['alert@example.com']));
    config(['frnkln.force_error_reporting' => true]);

    $service = new ErrorReportingService;
    $service->report(new RuntimeException('Fatal system crash'));

    Mail::assertNothingSent();
});

test('error reporting service deduplicates identical exceptions within 5 minutes', function () {
    Mail::fake();
    Cache::flush();

    Setting::setValue('general.error_reporting', true);
    Setting::setValue('general.admin_email', json_encode(['alert@example.com']));
    config(['frnkln.force_error_reporting' => true]);

    $service = new ErrorReportingService;
    $exception = new Exception('Repeated fatal error on same line');

    $service->report($exception);
    $service->report($exception);
    $service->report($exception);

    Mail::assertSent(CriticalExceptionReportMail::class, 1);
});
