<?php

namespace Plugins\Members\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Plugins\Members\Http\Controllers\Concerns\ProvidesThemeContext;
use Plugins\Members\Http\Requests\MemberLoginRequest;
use Plugins\Members\Models\Member;

class MemberLoginController extends Controller
{
    use ProvidesThemeContext;

    /**
     * Display the member login view.
     */
    public function create(): View
    {
        return view($this->memberView('auth.login'), [
            ...$this->getThemeContext(),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(MemberLoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::guard('member')->attempt($credentials, $remember)) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'email' => __('members::members.auth.invalid_credentials'),
            ]);
        }

        $request->clearRateLimiter();

        /** @var Member $member */
        $member = Auth::guard('member')->user();

        if (! $member->is_active) {
            Auth::guard('member')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('member.login')->withErrors([
                'email' => __('members::members.auth.inactive_account'),
            ]);
        }

        $member->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $request->session()->regenerate();

        try {
            AuditLog::create([
                'user_id' => null,
                'event' => 'member.login',
                'auditable_type' => Member::class,
                'auditable_id' => $member->id,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'new_values' => [
                    'email' => $member->email,
                    'name' => $member->name,
                ],
            ]);
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect()->intended(route('member.account'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('member.login');
    }
}
