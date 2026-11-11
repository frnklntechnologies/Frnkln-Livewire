<?php

namespace App\Listeners;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Login;

class LogLoginEvent
{
    public function handle(Login $event): void
    {
        AuditLog::create([
            'user_id' => $event->user instanceof User ? $event->user->id : null,
            'event' => 'login',
            'auditable_type' => get_class($event->user),
            'auditable_id' => $event->user->id,
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
