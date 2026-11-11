<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\LogsAuditEvents;
use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class MaintenanceController extends Controller
{
    use LogsAuditEvents;

    /**
     * Display the maintenance mode management page.
     */
    public function index(): View
    {
        Gate::authorize('maintenance.manage');

        $isDown = $this->isMaintenanceModeActive();
        $bypassUrl = session('bypass_url_generated');
        $showConfirmation = session('show_maintenance_confirmation', false);

        // Clear session data after passing to view
        if ($bypassUrl) {
            session()->forget('bypass_url_generated');
        }
        if ($showConfirmation) {
            session()->forget('show_maintenance_confirmation');
        }

        return view('dashboard::pages.platform.maintenance.index', [
            'isMaintenanceMode' => $isDown,
            'bypassUrl' => $bypassUrl,
            'showConfirmation' => $showConfirmation,
        ]);
    }

    /**
     * Generate bypass token without activating maintenance mode yet.
     */
    public function generateToken(Request $request): RedirectResponse
    {
        Gate::authorize('maintenance.manage');

        $validated = $request->validate([
            'retry' => 'nullable|integer|min:0',
            'secret' => 'nullable|boolean',
        ]);

        $bypassUrl = null;
        $secret = null;

        if ($validated['secret'] ?? false) {
            $secret = Str::random(40);
            $bypassUrl = url('/').'/'.$secret;
        }

        // Store in session for later use when actually activating
        session([
            'maintenance_retry' => $validated['retry'] ?? null,
            'maintenance_secret' => $secret,
            'bypass_url_generated' => $bypassUrl,
            'show_maintenance_confirmation' => true,
        ]);

        return redirect()->route('maintenance.index');
    }

    /**
     * Cancel activation and clear session data.
     */
    public function cancel(Request $request): RedirectResponse
    {
        Gate::authorize('maintenance.manage');

        session()->forget(['maintenance_retry', 'maintenance_secret']);

        return back();
    }

    /**
     * Activate maintenance mode using previously generated token.
     */
    public function activate(Request $request): SymfonyResponse
    {
        Gate::authorize('maintenance.manage');

        $options = [];

        $retry = session('maintenance_retry');
        if ($retry && $retry > 0) {
            $options['--retry'] = $retry;
        }

        $secret = session('maintenance_secret');

        // Create response with bypass cookie before activating
        $response = back()->with('success', __('platform.flash_maintenance_activated'));

        if ($secret) {
            $options['--secret'] = $secret;

            // Set the bypass cookie BEFORE activating maintenance mode
            // Using Laravel's MaintenanceModeBypassCookie class for proper hashing
            $response = $response->withCookie(
                MaintenanceModeBypassCookie::create($secret)
            );
        }

        Artisan::call('down', $options);

        $auditOptions = $options;
        if (isset($auditOptions['--secret'])) {
            $auditOptions['--secret'] = '[REDACTED]';
        }

        $this->auditLog('maintenance_mode_activated', $auditOptions);

        try {
            $user = Auth::user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->sendToAdmins(
                NotificationData::make(
                    userId: 0,
                    type: 'system.maintenance.activated',
                    title: __('notifications.events.maintenance_activated.title'),
                    message: __('notifications.events.maintenance_activated.message', ['user' => $user?->name ?? 'Admin']),
                    icon: 'IconAlertTriangle',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/platform/maintenance",
                    plugin: 'core',
                    data: ['activated_by' => $user?->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        // Clear session data
        session()->forget(['maintenance_retry', 'maintenance_secret']);

        return $response;
    }

    /**
     * Deactivate maintenance mode.
     */
    public function deactivate(): RedirectResponse
    {
        Gate::authorize('maintenance.manage');

        Artisan::call('up');

        $this->auditLog('maintenance_mode_deactivated');

        try {
            $user = Auth::user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->sendToAdmins(
                NotificationData::make(
                    userId: 0,
                    type: 'system.maintenance.deactivated',
                    title: __('notifications.events.maintenance_deactivated.title'),
                    message: __('notifications.events.maintenance_deactivated.message', ['user' => $user?->name ?? 'Admin']),
                    icon: 'IconCheck',
                    level: 'success',
                    actionUrl: "/{$adminDir}/platform/maintenance",
                    plugin: 'core',
                    data: ['deactivated_by' => $user?->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return back()->with('success', __('platform.flash_maintenance_deactivated'));
    }

    /**
     * Check if maintenance mode is currently active.
     */
    protected function isMaintenanceModeActive(): bool
    {
        return app()->isDownForMaintenance();
    }
}
