<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LockScreenController extends Controller
{
    public function __construct(
        protected SettingsService $settings,
    ) {}

    /**
     * Display the lock screen.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $enabled = $this->settings->bool('general.enable_idle_timeout', false);
        $isLocked = (bool) $request->session()->get('dashboard_is_locked', false);

        // If lock screen is disabled or the session is not actually locked, redirect to dashboard or intended
        if (! $enabled || ! $isLocked) {
            return redirect()->intended(route('dashboard'));
        }

        return view('dashboard::pages.auth.lock-screen', [
            'lockedUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar ?? null,
            ],
        ]);
    }

    /**
     * Unlock the session with password.
     */
    public function unlock(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->forget('dashboard_is_locked');
        $request->session()->put('dashboard_last_activity', time());
        $request->session()->put('auth.password_confirmed_at', time());

        $intended = $request->session()->pull('url.intended', route('dashboard'));
        $appUrl = config('app.url');
        $isSafeUrl = is_string($intended) && (
            (str_starts_with($intended, '/') && ! str_starts_with($intended, '//') && ! str_starts_with($intended, '/\\'))
            || (is_string($appUrl) && $appUrl !== '' && str_starts_with($intended, $appUrl))
        );

        if (
            ! $isSafeUrl ||
            str_contains($intended, '/notifications/') ||
            str_contains($intended, '/api/') ||
            str_ends_with($intended, '/unread')
        ) {
            $intended = route('dashboard');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('settings.session_unlocked_successfully'),
                'redirect' => $intended,
            ]);
        }

        return redirect()->to($intended);
    }

    /**
     * Explicitly lock the session.
     */
    public function lock(Request $request): RedirectResponse
    {
        $request->session()->put('dashboard_is_locked', true);

        return redirect()->route('user.lock-screen');
    }
}
