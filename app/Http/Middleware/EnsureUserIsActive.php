<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user && ! $user->is_active) {
            return $this->deactivateAndRedirect($request);
        }

        return $next($request);
    }

    /**
     * Terminate the user session and redirect with deactivation message.
     */
    protected function deactivateAndRedirect(Request $request): Response
    {
        auth()->guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['email' => __('auth.account_deactivated', ['default' => 'Your account has been deactivated. Please contact support.'])]);
    }
}
