<?php

namespace Frnkln\Plugins\Http\Middleware;

use Closure;
use Frnkln\Plugins\Exceptions\PluginDisabledException;
use Frnkln\Plugins\PluginManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePluginEnabled
{
    public function __construct(
        protected PluginManager $pluginManager
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $pluginId): Response
    {
        if (! $this->pluginManager->isEnabled($pluginId)) {
            throw new PluginDisabledException($pluginId);
        }

        return $next($request);
    }
}
