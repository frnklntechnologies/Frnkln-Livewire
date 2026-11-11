<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use Frnkln\Support\Helpers;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AuditLogReport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public $logs) {}

    public function envelope(): Envelope
    {
        $subject = (string) (EmailTemplate::where('slug', 'audit-log-report')->value('name') ?? 'Audit Log Report');

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $body = app(EmailService::class)->render('audit-log-report', [
            'audit_logs_table' => $this->buildTable(),
            'action_url' => url('/'.Helpers::adminPrefix().'/platform/audit-logs'),
        ]);

        return new Content(htmlString: $body);
    }

    private function buildTable(): string
    {
        $rows = collect($this->logs)->map(function ($log) {
            $date = $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-';
            $userName = e($log->user?->name ?? 'Sistema');
            $userEmail = $log->user?->email ? '<div style="font-size: 11px; color: #6b7280; margin-top: 2px;">'.e($log->user->email).'</div>' : '';
            $event = strtolower((string) $log->event);

            $badgeStyle = match (true) {
                str_contains($event, 'create') || str_contains($event, 'register') => 'background-color: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;',
                str_contains($event, 'update') || str_contains($event, 'edit') => 'background-color: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;',
                str_contains($event, 'delete') || str_contains($event, 'destroy') || str_contains($event, 'clear') => 'background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;',
                str_contains($event, 'login') || str_contains($event, 'auth') => 'background-color: #eef2ff; color: #4f46e5; border: 1px solid #c7d2fe;',
                str_contains($event, 'logout') => 'background-color: #fdf4ff; color: #9333ea; border: 1px solid #f5d0fe;',
                str_contains($event, 'restore') => 'background-color: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0;',
                default => 'background-color: #f3f4f6; color: #374151; border: 1px solid #e5e7eb;',
            };

            $subject = $log->auditable_type
                ? sprintf(
                    '<span style="font-family: monospace, Consolas, Monaco, sans-serif; background-color: #f3f4f6; color: #1f2937; padding: 3px 7px; border-radius: 4px; font-size: 12px; font-weight: 500;">%s #%s</span>',
                    e(class_basename($log->auditable_type)),
                    e((string) $log->auditable_id)
                )
                : '<span style="color: #9ca3af; font-size: 12px;">&mdash;</span>';

            $ip = $log->ip_address
                ? '<span style="font-family: monospace, Consolas, Monaco, sans-serif; font-size: 12px; color: #6b7280;">'.e($log->ip_address).'</span>'
                : '<span style="color: #9ca3af; font-size: 12px;">&mdash;</span>';

            return sprintf(
                '<tr>
                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; color: #111827; white-space: nowrap; font-weight: 600;">%s</td>
                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #111827;"><div style="font-weight: 600;">%s</div>%s</td>
                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6;"><span style="display: inline-block; padding: 3px 10px; font-size: 11px; font-weight: 600; border-radius: 9999px; text-transform: uppercase; %s">%s</span></td>
                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px;">%s</td>
                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px;">%s</td>
                </tr>',
                e($date),
                $userName,
                $userEmail,
                $badgeStyle,
                e($log->event),
                $subject,
                $ip
            );
        })->implode("\n");

        $tableTemplate = EmailTemplate::where('slug', 'audit-log-table')->value('content')
            ?? EmailTemplateRegistry::getDefaultAuditLogTableContent();

        return str_replace(['{{ rows }}', '{rows}'], $rows, $tableTemplate);
    }

    public function attachments(): array
    {
        return [];
    }
}
