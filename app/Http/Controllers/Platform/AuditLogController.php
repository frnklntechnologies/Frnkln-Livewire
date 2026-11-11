<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\LogsAuditEvents;
use App\Http\Controllers\Controller;
use App\Mail\AuditLogReport;
use App\Models\AuditLog;
use App\Tables\AuditLogsTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuditLogController extends Controller
{
    use LogsAuditEvents;

    public function index(Request $request): View
    {
        Gate::authorize('audit_logs.view');

        return view('dashboard::pages.platform.audit-logs.index', [
            'table' => (new AuditLogsTable($request))->toArray(),
        ]);
    }

    public function sendReport(Request $request): RedirectResponse
    {
        Gate::authorize('audit_logs.view');

        $validated = $request->validate([
            'email' => 'required|email',
            'search' => 'nullable|string',
            'event' => 'nullable|string',
        ]);

        $targetEmail = $request->user()->email;
        if ($request->user()->hasRole('Super Admin') && ! empty($validated['email'])) {
            $targetEmail = $validated['email'];
        }

        $query = AuditLog::with('user');

        if ($request->filled('search')) {
            $search = (string) $request->search;
            $driver = $query->getConnection()->getDriverName();
            $operator = $driver === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($q) use ($search, $operator) {
                $q->where('event', $operator, "%{$search}%")
                    ->orWhere('auditable_type', $operator, "%{$search}%")
                    ->orWhere('ip_address', $operator, "%{$search}%")
                    ->orWhereHas('user', function ($q) use ($search, $operator) {
                        $q->where('name', $operator, "%{$search}%")
                            ->orWhere('email', $operator, "%{$search}%");
                    });
            });
        }

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        // Get recent logs (limit to avoid memory issues, maybe 100 or 500)
        $logs = $query->latest()->take(100)->get();

        try {
            Mail::to($targetEmail)->send(new AuditLogReport($logs));

            return back()->with('success', __('platform.flash_report_sent'));
        } catch (\Throwable $e) {
            Log::error('Audit report send failed: '.$e->getMessage());

            return back()->with('error', __('platform.flash_report_failed'));
        }
    }

    public function destroyAll(): RedirectResponse
    {
        Gate::authorize('audit_logs.manage');

        $userId = auth()->id();
        $ip = request()->ip();
        $userAgent = request()->userAgent();
        $url = request()->fullUrl();

        Log::warning('Audit logs truncated by user', [
            'user_id' => $userId,
            'ip' => $ip,
            'user_agent' => $userAgent,
        ]);

        AuditLog::query()->delete();

        // Record the purge event so the audit trail is not entirely lost
        $this->auditLog('audit_logs_cleared');

        return back()->with('success', __('platform.flash_audit_deleted'));
    }
}
