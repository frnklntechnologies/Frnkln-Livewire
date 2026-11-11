<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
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
        $locale = $this->resolveLocale($request);

        if ($locale !== '') {
            app()->setLocale($locale);
        }

        return $next($request);
    }

    /**
     * Determine user or default locale from session or settings.
     */
    protected function resolveLocale(Request $request): string
    {
        if ($request->session()->has('locale')) {
            return (string) $request->session()->get('locale');
        }

        return (string) $this->settings->get('general.default_locale', config('app.locale', 'pt_BR'));
    }
}
