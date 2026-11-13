<?php

namespace App\Http\Middleware;

use Closure;
use Frnkln\Support\Helpers;
use Frnkln\Themes\View\AdminBar;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Injects the public-site admin bar (Frnkln\Themes\View\AdminBar) right before </body> of every public HTML page,
 * whatever theme renders it: themes need no markup, directive or support of their own (like the WordPress bar).
 * The dashboard, API, assets, JSON/AJAX/Livewire requests, redirects, downloads and non-HTML responses are left
 * untouched, and so is any page that already contains the bar.
 */
class InjectAdminBar
{
    public function __construct(protected AdminBar $adminBar) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->appliesTo($request, $response)) {
            return $response;
        }

        try {
            $bar = (string) $this->adminBar->render();
        } catch (Throwable $exception) {
            report($exception);

            return $response;
        }

        if ($bar === '') {
            return $response;
        }

        $content = (string) $response->getContent();
        $position = strripos($content, '</body>');

        if ($position === false || str_contains($content, 'data-frnkln-admin-bar')) {
            return $response;
        }

        $response->setContent(substr($content, 0, $position).$bar."\n".substr($content, $position));
        $response->headers->remove('Content-Length');

        return $response;
    }

    protected function appliesTo(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax() || $request->hasHeader('X-Livewire')) {
            return false;
        }

        if (! $response instanceof IlluminateResponse || $response->isRedirection()) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', 'text/html');
        if (! str_contains($contentType, 'text/html')) {
            return false;
        }

        $admin = trim(Helpers::adminPrefix(), '/');

        return ! $request->is($admin, $admin.'/*', 'api', 'api/*', '_assets/*', 'vendor/*', 'storage/*', 'livewire/*');
    }
}
