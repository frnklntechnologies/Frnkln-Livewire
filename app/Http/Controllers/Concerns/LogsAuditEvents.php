<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait LogsAuditEvents
{
    /**
     * Record an audit log entry for the current request.
     *
     * @param  array<string, mixed>  $newValues
     * @param  array<string, mixed>  $oldValues
     */
    protected function auditLog(
        string $event,
        array $newValues = [],
        array $oldValues = [],
        ?int $auditableId = null,
        ?string $auditableType = null,
    ): void {
        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'new_values' => $newValues ?: null,
            'old_values' => $oldValues ?: null,
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
