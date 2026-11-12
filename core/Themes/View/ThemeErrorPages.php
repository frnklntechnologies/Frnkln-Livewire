<?php

namespace Frnkln\Themes\View;

use Frnkln\Support\Helpers;
use Frnkln\Themes\Theme;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Public error pages rendered by the active theme (`theme::errors.{status}`, with its header and footer).
 * The dashboard, API, asset routes and JSON requests keep the core error responses.
 */
class ThemeErrorPages
{
    /**
     * @var array<int, int>
     */
    public const STATUSES = [403, 404, 500, 503];

    public function __construct(protected Theme $theme) {}

    public function render(Throwable $exception, Request $request): ?Response
    {
        if (! $exception instanceof HttpExceptionInterface || ! $this->appliesTo($request)) {
            return null;
        }

        $status = $exception->getStatusCode();
        if (! in_array($status, self::STATUSES, true) || ! $this->theme->hasView("errors.{$status}")) {
            return null;
        }

        // Server errors keep the framework's debug page while debugging.
        if ($status >= 500 && config('app.debug')) {
            return null;
        }

        try {
            return response()->view($this->theme->view("errors.{$status}"), ['exception' => $exception], $status);
        } catch (Throwable $renderError) {
            report($renderError);

            return null;
        }
    }

    protected function appliesTo(Request $request): bool
    {
        if ($request->expectsJson()) {
            return false;
        }

        $admin = trim(Helpers::adminPrefix(), '/');

        return ! $request->is($admin, $admin.'/*', 'api', 'api/*', '_assets/*', 'vendor/*', 'storage/*', 'livewire/*');
    }
}
