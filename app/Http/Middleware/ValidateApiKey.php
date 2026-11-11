<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiKey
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

        $token = $this->extractToken($request);

        if (! $token) {
            // Health-check ping endpoint is accessible without token to verify API status
            if ($request->is('api/v1/ping')) {
                return $next($request);
            }

            return response()->json([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => __('api.invalid_or_missing_key', ['default' => 'Invalid or missing API Key. Provide a Bearer token or X-API-KEY header.']),
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        $tokenHash = hash('sha256', $token);
        $apiKey = ApiKey::where('key_hash', $tokenHash)->first();

        // Also check legacy single key fallback for backward compatibility
        if (! $apiKey) {
            $legacyKey = (string) $this->settings->get('api_key', '');
            if ($legacyKey !== '' && hash_equals($legacyKey, $token)) {
                return $next($request);
            }

            return response()->json([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => __('api.invalid_or_missing_key', ['default' => 'Invalid or missing API Key.']),
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Verify active status
        if (! $apiKey->is_active) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => __('api.key_inactive', ['default' => 'This API key has been deactivated.']),
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        // Verify expiration
        if ($apiKey->isExpired()) {
            return response()->json([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => __('api.key_expired', ['default' => 'This API key has expired.']),
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Verify IP whitelist
        if (! $apiKey->isValidForIp($request->ip())) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => __('api.ip_not_allowed', ['default' => 'Your IP address is not authorized for this API key.']),
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        // Update last used metadata via direct query for performance
        ApiKey::where('id', $apiKey->id)->update([
            'last_used_at' => now(),
            'last_used_ip' => $request->ip(),
        ]);

        // Bind authenticated API key to request attributes
        $request->attributes->set('api_key', $apiKey);

        return $next($request);
    }

    /**
     * Determine if request bypasses API key checks.
     */
    protected function isWebhookRequest(Request $request): bool
    {
        return $request->is('api/webhooks*', 'webhooks*');
    }

    /**
     * Extract token from either standard Authorization Bearer header or X-API-KEY.
     */
    protected function extractToken(Request $request): ?string
    {
        $bearer = $request->bearerToken();
        if ($bearer !== null && $bearer !== '') {
            return $bearer;
        }

        $header = $request->header('X-API-KEY');
        if (is_string($header) && trim($header) !== '') {
            return trim($header);
        }

        return null;
    }
}
