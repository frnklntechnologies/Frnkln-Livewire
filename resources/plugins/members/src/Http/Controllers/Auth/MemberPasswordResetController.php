<?php

namespace Plugins\Members\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\CaptchaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Plugins\Members\Http\Controllers\Concerns\ProvidesThemeContext;
use Plugins\Members\Models\Member;

class MemberPasswordResetController extends Controller
{
    use ProvidesThemeContext;

    /**
     * Display the forgot password view.
     */
    public function createRequest(): View
    {
        return view($this->memberView('auth.forgot-password'), [
            ...$this->getThemeContext(),
        ]);
    }

    /**
     * Send a password reset link to the given member.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        app(CaptchaService::class)->ensureValid($request, 'members.enable_captcha_forgot_password', true);

        $status = Password::broker('members')->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors([
            'email' => __($status),
        ]);
    }

    /**
     * Display the password reset view.
     */
    public function createReset(Request $request, string $token): View
    {
        return view($this->memberView('auth.reset-password'), [
            'token' => $token,
            'email' => $request->input('email', ''),
            ...$this->getThemeContext(),
        ]);
    }

    /**
     * Reset the member's password.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker('members')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($member, string $password) use ($request) {
                $member->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                try {
                    AuditLog::create([
                        'user_id' => null,
                        'event' => 'member.password_reset',
                        'auditable_type' => Member::class,
                        'auditable_id' => $member->id,
                        'url' => $request->fullUrl(),
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'new_values' => ['email' => $member->email],
                    ]);
                } catch (\Throwable) {
                    // Failsafe
                }
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('member.login')->with('status', __($status));
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }
}
