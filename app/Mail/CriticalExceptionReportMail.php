<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CriticalExceptionReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $errorDetails
    ) {}

    public function envelope(): Envelope
    {
        $appName = config('app.name', 'Frnkln Technologies');
        $exceptionClass = class_basename($this->errorDetails['class'] ?? 'Exception');
        $subject = sprintf('[%s] Critical Error: %s', strtoupper(config('app.env', 'PRODUCTION')), $exceptionClass);

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->buildHtml(),
        );
    }

    protected function buildHtml(): string
    {
        $d = $this->errorDetails;
        $appName = e(config('app.name', 'Frnkln Technologies'));
        $env = e(strtoupper(config('app.env', 'production')));
        $time = e($d['time'] ?? now()->toIso8601String());
        $class = e($d['class'] ?? 'Exception');
        $message = nl2br(e($d['message'] ?? 'No message provided'));
        $file = e($d['file'] ?? 'unknown');
        $line = e((string) ($d['line'] ?? '0'));
        $url = e($d['url'] ?? 'CLI / Background');
        $method = e($d['method'] ?? 'N/A');
        $ip = e($d['ip'] ?? 'N/A');
        $user = e($d['user'] ?? 'Guest / Unauthenticated');
        $trace = e($d['trace'] ?? '');

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Critical Error Report</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #0f172a; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #e2e8f0;">
    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="max-width: 680px; margin: 0 auto; background-color: #1e293b; border-radius: 12px; border: 1px solid #334155; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);">
        <!-- Header -->
        <tr>
            <td style="padding: 24px 28px; background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); color: #ffffff;">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; opacity: 0.9;">CRITICAL ALERT &bull; {$env}</div>
                <h1 style="margin: 6px 0 0 0; font-size: 20px; font-weight: 700; line-height: 1.3;">{$appName} - Exception Occurred</h1>
                <div style="font-size: 12px; margin-top: 4px; opacity: 0.85;">Timestamp: {$time}</div>
            </td>
        </tr>

        <!-- Body -->
        <tr>
            <td style="padding: 24px 28px;">
                <!-- Error Details Card -->
                <div style="background-color: #0f172a; border-left: 4px solid #ef4444; border-radius: 6px; padding: 16px; margin-bottom: 20px;">
                    <div style="font-size: 13px; font-weight: 600; color: #f87171; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">{$class}</div>
                    <div style="font-size: 15px; color: #f1f5f9; font-weight: 600; margin-top: 8px; line-height: 1.4;">{$message}</div>
                    <div style="font-size: 12px; color: #94a3b8; margin-top: 10px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; word-break: break-all;">
                        <strong>Location:</strong> {$file}:{$line}
                    </div>
                </div>

                <!-- Request Context Table -->
                <table width="100%" cellspacing="0" cellpadding="6" style="margin-bottom: 20px; font-size: 13px; border-collapse: collapse;">
                    <tr style="border-bottom: 1px solid #334155;">
                        <td style="width: 120px; color: #94a3b8; font-weight: 600; padding: 8px 0;">Request URL:</td>
                        <td style="color: #cbd5e1; font-family: ui-monospace, monospace; word-break: break-all; padding: 8px 0;">{$method} {$url}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #334155;">
                        <td style="color: #94a3b8; font-weight: 600; padding: 8px 0;">Client IP:</td>
                        <td style="color: #cbd5e1; font-family: ui-monospace, monospace; padding: 8px 0;">{$ip}</td>
                    </tr>
                    <tr>
                        <td style="color: #94a3b8; font-weight: 600; padding: 8px 0;">User:</td>
                        <td style="color: #cbd5e1; padding: 8px 0;">{$user}</td>
                    </tr>
                </table>

                <!-- Stack Trace -->
                <div style="margin-top: 20px;">
                    <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.5px; margin-bottom: 8px;">Stack Trace</div>
                    <pre style="background-color: #090d16; color: #a5b4fc; padding: 14px; border-radius: 8px; font-size: 11px; line-height: 1.5; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; overflow-x: auto; max-height: 320px; border: 1px solid #1e293b; margin: 0; white-space: pre-wrap; word-break: break-all;">{$trace}</pre>
                </div>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="padding: 16px 28px; background-color: #0f172a; text-align: center; border-top: 1px solid #334155; font-size: 12px; color: #64748b;">
                This automated critical error report was sent from <strong>{$appName}</strong> based on General Settings error reporting configuration.
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
