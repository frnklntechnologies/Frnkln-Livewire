<?php

namespace App\Services;

use App\Mail\CriticalExceptionReportMail;
use App\Models\Setting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ErrorReportingService
{
    /**
     * Exception classes that should not trigger critical error reporting.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected array $dontReport = [
        ValidationException::class,
        AuthenticationException::class,
        AuthorizationException::class,
        NotFoundHttpException::class,
        ThrottleRequestsException::class,
        TokenMismatchException::class,
    ];

    /**
     * Report a throwable by sending an email alert to admin emails if conditions are met.
     */
    public function report(Throwable $e): void
    {
        try {
            if (! $this->shouldReport($e)) {
                return;
            }

            $recipients = $this->getAdminEmails();
            if (empty($recipients)) {
                return;
            }

            // Deduplication throttle: don't send identical error more than once every 5 minutes
            $errorHash = md5($e::class.':'.$e->getFile().':'.$e->getLine().':'.$e->getMessage());
            $throttleKey = "error_report_sent_{$errorHash}";

            if (! Cache::add($throttleKey, true, now()->addMinutes(5))) {
                return;
            }

            $errorDetails = $this->extractErrorDetails($e);

            Mail::to($recipients)->send(new CriticalExceptionReportMail($errorDetails));
        } catch (Throwable $mailException) {
            // Ensure error reporting never crashes the application
            Log::error('Failed to send critical error reporting email: '.$mailException->getMessage(), [
                'exception' => $mailException,
            ]);
        }
    }

    /**
     * Determine if error reporting is active and the exception is critical.
     */
    public function shouldReport(Throwable $e): bool
    {
        // 1. Must have error_reporting enabled
        $isEnabled = filter_var(Setting::getValue('general.error_reporting', false), FILTER_VALIDATE_BOOLEAN);
        if (! $isEnabled) {
            return false;
        }

        // 2. Must be in production (or configured test environment)
        $isProduction = app()->environment('production') || config('frnkln.force_error_reporting', false);
        if (! $isProduction) {
            return false;
        }

        // 3. Ignore non-critical exceptions
        foreach ($this->dontReport as $type) {
            if ($e instanceof $type) {
                return false;
            }
        }

        // 4. Ignore standard 4xx HTTP exceptions
        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
            return false;
        }

        return true;
    }

    /**
     * Retrieve validated admin email addresses from settings.
     *
     * @return array<int, string>
     */
    public function getAdminEmails(): array
    {
        $raw = Setting::getValue('general.admin_email');

        if (empty($raw)) {
            return [];
        }

        $emails = is_string($raw) && str_starts_with(trim($raw), '[')
            ? json_decode($raw, true)
            : (array) $raw;

        if (! is_array($emails)) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', $emails),
            fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
        ));
    }

    /**
     * Extract relevant diagnostic details from the exception and request.
     *
     * @return array<string, mixed>
     */
    protected function extractErrorDetails(Throwable $e): array
    {
        $request = request();

        $user = null;
        if ($request && $request->user()) {
            $u = $request->user();
            $user = sprintf('%s (#%s) &lt;%s&gt;', $u->name ?? 'User', $u->id ?? '?', $u->email ?? '');
        }

        return [
            'class' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'url' => $request ? $request->fullUrl() : 'N/A',
            'method' => $request ? $request->method() : 'CLI',
            'ip' => $request ? $request->ip() : 'N/A',
            'user' => $user ?: 'Guest / Unauthenticated',
            'time' => now()->toIso8601String(),
        ];
    }
}
