<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckApiKeyScope
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$scopes): Response
    {
        $apiKey = $request->attributes->get('api_key');

        if (! $apiKey instanceof ApiKey) {
            return response()->json([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'API Key authentication is required for this endpoint.',
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        foreach ($scopes as $scope) {
            if (! $apiKey->hasScope($scope)) {
                return response()->json([
                    'error' => [
                        'code' => 'INSUFFICIENT_SCOPE',
                        'message' => "This API key does not have the required scope: {$scope}.",
                    ],
                ], Response::HTTP_FORBIDDEN);
            }
        }

        return $next($request);
    }
}
