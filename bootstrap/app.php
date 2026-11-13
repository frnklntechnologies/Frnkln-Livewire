<?php

use App\Http\Middleware\AjaxFormResponse;
use App\Http\Middleware\CheckApiKeyScope;
use App\Http\Middleware\EnsureApiEnabled;
use App\Http\Middleware\EnsureSessionNotLocked;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\InjectAdminBar;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServerTimingMiddleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ValidateApiKey;
use App\Services\ErrorReportingService;
use Frnkln\Plugins\Http\Middleware\EnsurePluginEnabled;
use Frnkln\Themes\View\ThemeErrorPages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            SecurityHeaders::class,
            HandleAppearance::class,
            SetLocale::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnsureUserIsActive::class,
            EnsureSessionNotLocked::class,
            AjaxFormResponse::class,
            // Public-site admin bar for signed-in staff, injected in any theme's pages.
            InjectAdminBar::class,
        ]);

        if (env('APP_ENV') === 'local') {
            $middleware->web(append: [ServerTimingMiddleware::class]);
        }

        $middleware->api(append: [
            EnsureApiEnabled::class,
            ValidateApiKey::class,
        ]);

        $middleware->alias([
            'plugin' => EnsurePluginEnabled::class,
            'api.scope' => CheckApiKeyScope::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $e): void {
            app(ErrorReportingService::class)->report($e);
        });

        // Public error pages (404, 403, 500, 503) rendered with the active theme's own layout.
        $exceptions->render(fn (HttpExceptionInterface $e, Request $request) => app(ThemeErrorPages::class)->render($e, $request));

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->expectsJson()) {
                $seconds = $e->getHeaders()['Retry-After'] ?? 60;
                $message = __('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]);

                // Show the message under the email field on auth forms; elsewhere the flash toast carries it.
                $errorKey = $request->has('email') ? 'email' : 'throttle';

                return back()
                    ->withErrors([$errorKey => $message])
                    ->with('error', $message);
            }
        });
    })->create();
