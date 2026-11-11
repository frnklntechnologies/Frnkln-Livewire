<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiEnabled
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isWebhookRequest($request)) {
            return $next($request);
        }

        if (! $this->isApiEnabled()) {
            return response()->json(['message' => __('api.disabled', ['default' => 'API is disabled.'])], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }

    /**
     * Determine if the request is for webhook endpoints which bypass API disable check.
     */
    protected function isWebhookRequest(Request $request): bool
    {
        return $request->is('api/webhooks*', 'webhooks*');
    }

    /**
     * Check if global API access is enabled.
     */
    protected function isApiEnabled(): bool
    {
        return filter_var($this->settings->get('api_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }
}
