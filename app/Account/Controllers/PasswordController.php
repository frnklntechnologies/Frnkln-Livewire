<?php

namespace App\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Services\NotificationService;
use App\Support\AgentParser;
use App\Support\Notifications\NotificationData;
use Carbon\Carbon;
use Frnkln\Support\Helpers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PasswordController extends Controller
{
    /**
     * Show the user's password settings page.
     */
    public function edit(): View
    {
        $user = request()->user();
        $tz = config('app.timezone', 'UTC');
        $passkeys = $user ? $user->passkeys()
            ->latest('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'created_at' => $p->created_at?->diffForHumans(),
                'created_at_formatted' => $p->created_at?->setTimezone($tz)->format('d/m/Y H:i'),
                'last_used_at' => $p->last_used_at ? $p->last_used_at->diffForHumans() : null,
                'last_used_at_formatted' => $p->last_used_at ? $p->last_used_at->setTimezone($tz)->format('d/m/Y H:i') : null,
            ]) : [];

        $currentSessionId = request()->session()->getId();
        $sessions = [];
        $sessionTable = config('session.table', 'sessions');

        if ($user && Schema::connection(config('session.connection'))->hasTable($sessionTable)) {
            $sessions = DB::connection(config('session.connection'))
                ->table($sessionTable)
                ->where('user_id', $user->getAuthIdentifier())
                ->orderBy('last_activity', 'desc')
                ->get()
                ->map(function ($session) use ($currentSessionId, $tz) {
                    $agent = AgentParser::parse($session->user_agent);

                    return [
                        'id' => $session->id,
                        'ip_address' => $session->ip_address ?: '—',
                        'is_current_device' => $session->id === $currentSessionId,
                        'platform' => $agent['platform'],
                        'browser' => $agent['browser'],
                        'device_type' => $agent['device_type'],
                        'last_active' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                        'last_active_formatted' => Carbon::createFromTimestamp($session->last_activity)->setTimezone($tz)->format('d/m/Y H:i'),
                    ];
                })
                ->values()
                ->all();
        }

        return view('dashboard::pages.account.password', [
            'passkeys' => $passkeys,
            'sessions' => $sessions,
        ]);
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->password,
        ]);

        Auth::logoutOtherDevices($request->password);

        try {
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->send(
                NotificationData::make(
                    userId: $user->id,
                    type: 'system.security.password_changed',
                    title: __('notifications.events.password_changed.title'),
                    message: __('notifications.events.password_changed.message'),
                    icon: 'lock-password',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/account/password",
                    plugin: 'core',
                    data: ['ip' => $request->ip()]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return back();
    }

    /**
     * Terminate a specific browser session.
     */
    public function destroySession(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();

        if ($id === $request->session()->getId()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        }

        $sessionTable = config('session.table', 'sessions');

        if (Schema::connection(config('session.connection'))->hasTable($sessionTable)) {
            DB::connection(config('session.connection'))
                ->table($sessionTable)
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', $id)
                ->delete();
        }

        return back();
    }

    /**
     * Terminate all other browser sessions for the user.
     */
    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $user = $request->user();
        $currentSessionId = $request->session()->getId();
        $sessionTable = config('session.table', 'sessions');

        if (Schema::connection(config('session.connection'))->hasTable($sessionTable)) {
            DB::connection(config('session.connection'))
                ->table($sessionTable)
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        return back();
    }
}
