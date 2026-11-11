<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Frnkln\Support\Helpers;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionNotLocked
{
    /**
     * Routes that represent background polling and should not refresh the user's idle activity timestamp.
     *
     * @var array<int, string>
     */
    protected array $backgroundRoutes = [
        'notifications.unread',
    ];

    /**
     * Route names that are exempt from lock screen interception.
     *
     * @var array<int, string>
     */
    protected array $exemptRoutes = [
        'user.lock-screen',
        'user.unlock',
        'user.lock',
        'logout',
    ];

    public function __construct(
        protected SettingsService $settings
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isAdminRoute($request) || ! $request->user()) {
            return $next($request);
        }

        if (! $this->isIdleTimeoutEnabled()) {
            return $next($request);
        }

        $currentTime = time();

        if ($this->isSessionLocked($request, $currentTime)) {
            $request->session()->put('dashboard_is_locked', true);

            if ($request->routeIs(...$this->exemptRoutes)) {
                return $next($request);
            }

            return $this->respondLocked($request);
        }

        // Only update activity timestamp on genuine user requests (ignore background polls)
        if (! $this->isBackgroundRequest($request)) {
            $request->session()->put('dashboard_last_activity', $currentTime);
        }

        return $next($request);
    }

    /**
     * Determine if the request targets admin/dashboard routes where lock screen applies.
     */
    protected function isAdminRoute(Request $request): bool
    {
        $adminDir = Helpers::adminDir();

        return $request->is($adminDir.'*', 'dashboard*') ||
            $request->routeIs('user.lock-screen', 'user.unlock', 'user.lock');
    }

    /**
     * Determine if idle timeout feature is enabled.
     */
    protected function isIdleTimeoutEnabled(): bool
    {
        return filter_var(
            $this->settings->get('general.enable_idle_timeout', false),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * Check if the user session is currently locked or expired due to inactivity.
     */
    protected function isSessionLocked(Request $request, int $currentTime): bool
    {
        if ($request->session()->get('dashboard_is_locked', false)) {
            return true;
        }

        $idleMinutes = (int) $this->settings->get('general.idle_timeout_minutes', 15);
        $timeoutSeconds = max(1, $idleMinutes) * 60;
        $lastActivity = $request->session()->get('dashboard_last_activity');

        return (bool) ($lastActivity && ($currentTime - $lastActivity >= $timeoutSeconds));
    }

    /**
     * Build appropriate response when session is locked.
     */
    protected function respondLocked(Request $request): Response
    {
        // For JSON / API / Background / non-HTML requests: return 423 Locked JSON
        if ($request->expectsJson() || $this->isBackgroundRequest($request) || ! $request->acceptsHtml()) {
            return response()->json([
                'message' => __('settings.lock_screen_description'),
                'locked' => true,
                'redirect' => route('user.lock-screen'),
            ], Response::HTTP_LOCKED);
        }

        // For browser navigation and form requests: preserve intended URL and redirect to the lock screen
        if (! $request->routeIs('user.lock-screen') && ! $this->isBackgroundRequest($request)) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('user.lock-screen');
    }

    /**
     * Determine if the request is an automated background poll.
     */
    protected function isBackgroundRequest(Request $request): bool
    {
        return $request->hasHeader('X-Background-Poll') || $request->routeIs(...$this->backgroundRoutes);
    }
}
