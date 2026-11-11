<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class SendSecurityNotificationListener
{
    public function __construct(
        protected NotificationService $notificationService,
    ) {}

    /**
     * Handle user login.
     */
    public function onLogin(Login $event): void
    {
        $user = $event->user;
        if (! $user || ! ($user instanceof User)) {
            return;
        }

        // Prevent duplicate login notifications within 10 seconds
        if (! Cache::add("notif_lock:login:{$user->id}", true, now()->addSeconds(10))) {
            return;
        }

        $ip = request()->ip() ?? '127.0.0.1';
        $tz = config('app.timezone', 'UTC');
        $time = now()->setTimezone($tz)->format('d/m/Y H:i');

        try {
            $this->notificationService->send(
                NotificationData::make(
                    userId: $user->id,
                    type: 'system.security.login',
                    title: __('notifications.events.login.title'),
                    message: __('notifications.events.login.message', ['time' => $time, 'ip' => $ip]),
                    icon: 'login-01',
                    level: 'info',
                    actionUrl: '/'.Helpers::adminPrefix().'/account/profile',
                    plugin: 'core',
                    data: ['ip' => $ip, 'time' => $time]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }

    /**
     * Handle user password reset.
     */
    public function onPasswordReset(PasswordReset $event): void
    {
        $user = $event->user;
        if (! $user) {
            return;
        }

        // Prevent duplicate password reset notifications within 10 seconds
        if (! Cache::add("notif_lock:password_reset:{$user->id}", true, now()->addSeconds(10))) {
            return;
        }

        try {
            $this->notificationService->send(
                NotificationData::make(
                    userId: $user->id,
                    type: 'system.security.password_reset',
                    title: __('notifications.events.password_reset.title'),
                    message: __('notifications.events.password_reset.message'),
                    icon: 'IconKey',
                    level: 'warning',
                    actionUrl: '/'.Helpers::adminPrefix().'/account/profile',
                    plugin: 'core',
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }

    /**
     * Handle two-factor authentication confirmed/enabled.
     */
    public function on2FAConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $user = $event->user;
        if (! $user) {
            return;
        }

        if (! Cache::add("notif_lock:2fa_enabled:{$user->id}", true, now()->addSeconds(10))) {
            return;
        }

        try {
            $this->notificationService->send(
                NotificationData::make(
                    userId: $user->id,
                    type: 'system.security.2fa_enabled',
                    title: __('notifications.events.2fa_enabled.title'),
                    message: __('notifications.events.2fa_enabled.message'),
                    icon: 'finger-access',
                    level: 'info',
                    actionUrl: '/'.Helpers::adminPrefix().'/account/two-factor',
                    plugin: 'core',
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }

    /**
     * Handle two-factor authentication disabled.
     */
    public function on2FADisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $user = $event->user;
        if (! $user) {
            return;
        }

        if (! Cache::add("notif_lock:2fa_disabled:{$user->id}", true, now()->addSeconds(10))) {
            return;
        }

        try {
            $this->notificationService->send(
                NotificationData::make(
                    userId: $user->id,
                    type: 'system.security.2fa_disabled',
                    title: __('notifications.events.2fa_disabled.title'),
                    message: __('notifications.events.2fa_disabled.message'),
                    icon: 'shield-ban',
                    level: 'warning',
                    actionUrl: '/'.Helpers::adminPrefix().'/account/two-factor',
                    plugin: 'core',
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }

    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            PasswordReset::class => 'onPasswordReset',
            TwoFactorAuthenticationConfirmed::class => 'on2FAConfirmed',
            TwoFactorAuthenticationDisabled::class => 'on2FADisabled',
        ];
    }
}
