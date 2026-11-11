<?php

namespace App\Listeners;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Logout;

class LogLogoutEvent
{
    public function handle(Logout $event): void
    {
        if (! $event->user) {
            return;
        }

        AuditLog::create([
            'user_id' => $event->user instanceof User ? $event->user->id : null,
            'event' => 'logout',
            'auditable_type' => get_class($event->user),
            'auditable_id' => $event->user->id,
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
