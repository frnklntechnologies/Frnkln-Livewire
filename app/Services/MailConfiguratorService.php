<?php

namespace App\Services;

use App\Models\EmailTemplate;
use GuzzleHttp\Client;
use Resend\Transporters\HttpTransporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;
use Throwable;

class MailConfiguratorService
{
    public const DEFAULT_LOGO = 'https://cdn.jsdelivr.net/gh/glincker/thesvg@main/public/icons/frnkln-technologies/default.svg';

    public const SENDMAIL_PATH_REGEX = '/^\/[a-zA-Z0-9\/_\.\-]*sendmail(\s+\-[a-zA-Z0-9]+)*$/';

    public const DEFAULT_SENDMAIL_PATH = '/usr/sbin/sendmail -bs -i';

    public function __construct(
        protected SettingsService $settingsService,
    ) {}

    /**
     * Retrieve all mail settings prefixed with "mail.".
     *
     * @return array<string, mixed>
     */
    public function getMailSettings(): array
    {
        return $this->settingsService->getByPrefix('mail.');
    }

    /**
     * Ensure all registered core and plugin email templates exist in the database.
     */
    public function ensureRegisteredTemplatesExist(): void
    {
        try {
            $allDefinitions = EmailTemplateRegistry::all();
            $existingSlugs = EmailTemplate::pluck('slug')->all();

            foreach ($allDefinitions as $slug => $def) {
                if (! in_array($slug, $existingSlugs, true)) {
                    EmailTemplate::create([
                        'name' => $def['name'] ?? ucfirst(str_replace(['-', '_'], ' ', $slug)),
                        'slug' => $slug,
                        'description' => $def['description'] ?? null,
                        'category' => $def['category'] ?? 'System',
                        'content' => $def['default_content'] ?? ($def['content'] ?? ''),
                    ]);
                }
            }
        } catch (Throwable) {
            // Fail silently if DB schema or tables are not ready
        }
    }

    /**
     * Build the masked configuration array for the mail settings view.
     *
     * @return array<string, mixed>
     */
    public function buildViewConfig(): array
    {
        $settings = $this->getMailSettings();
        $get = fn (string $key, mixed $default = null) => $settings["mail.{$key}"] ?? $default;

        return [
            'driver' => $get('driver', $get('resend_api_key') ? 'resend' : 'smtp'),
            'sender_name' => $get('sender_name', config('app.name', 'Frnkln Technologies')),
            'sender_email' => $get('sender_email', 'noreply@example.com'),
            'reply_to_email' => $get('reply_to_email', ''),
            'test_email' => $get('test_email', ''),

            // SMTP
            'smtp_host' => $get('smtp_host', 'smtp.mailgun.org'),
            'smtp_port' => $get('smtp_port', '587'),
            'smtp_encryption' => $get('smtp_encryption', 'tls'),
            'smtp_username' => $get('smtp_username', ''),
            'smtp_password' => $get('smtp_password') ? $this->maskSecret((string) $get('smtp_password')) : null,
            'has_smtp_password' => ! empty($get('smtp_password')),
            'smtp_local_domain' => $get('smtp_local_domain', ''),

            // Mailgun
            'mailgun_domain' => $get('mailgun_domain', ''),
            'mailgun_secret' => $get('mailgun_secret') ? $this->maskSecret((string) $get('mailgun_secret')) : null,
            'has_mailgun_secret' => ! empty($get('mailgun_secret')),
            'mailgun_endpoint' => $get('mailgun_endpoint', 'api.mailgun.net'),

            // Resend
            'resend_api_key' => $get('resend_api_key') ? $this->maskSecret((string) $get('resend_api_key')) : null,
            'has_resend_api_key' => ! empty($get('resend_api_key')),

            // Brevo
            'brevo_key' => $get('brevo_key') ? $this->maskSecret((string) $get('brevo_key')) : null,
            'has_brevo_key' => ! empty($get('brevo_key')),
            'brevo_login' => $get('brevo_login', ''),

            // Twilio SendGrid
            'sendgrid_api_key' => $get('sendgrid_api_key') ? $this->maskSecret((string) $get('sendgrid_api_key')) : null,
            'has_sendgrid_api_key' => ! empty($get('sendgrid_api_key')),

            // Sendmail
            'sendmail_path' => $get('sendmail_path', self::DEFAULT_SENDMAIL_PATH),

            // Amazon SES
            'ses_key' => $get('ses_key', ''),
            'ses_secret' => $get('ses_secret') ? $this->maskSecret((string) $get('ses_secret')) : null,
            'has_ses_secret' => ! empty($get('ses_secret')),
            'ses_region' => $get('ses_region', 'us-east-1'),

            // Design
            'logo' => $get('logo') ?: self::DEFAULT_LOGO,
            'logo_height' => json_decode((string) $get('logo_height', '[30]'), true),
            'social_links' => json_decode((string) $get('social_links', '[]'), true),
        ];
    }

    /**
     * Persist standard fields and unmasked secrets for the given mail driver.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $secrets
     */
    public function saveConfiguration(string $driver, array $validated, array $secrets): void
    {
        $fields = [
            'driver' => $validated['driver'],
            'sender_name' => $validated['sender_name'],
            'sender_email' => $validated['sender_email'],
            'reply_to_email' => $validated['reply_to_email'] ?? null,
            'test_email' => $validated['test_email'] ?? null,
            'logo' => $validated['logo'] ?? null,
            'logo_height' => json_encode($validated['logo_height'] ?? [30]),
            'social_links' => json_encode($validated['social_links'] ?? []),
        ];

        if ($driver === 'smtp') {
            $fields['smtp_host'] = $validated['smtp_host'];
            $fields['smtp_port'] = $validated['smtp_port'];
            $fields['smtp_encryption'] = $validated['smtp_encryption'] ?? 'tls';
            $fields['smtp_username'] = $validated['smtp_username'] ?? null;
            $fields['smtp_local_domain'] = $validated['smtp_local_domain'] ?? null;
        } elseif ($driver === 'mailgun') {
            $fields['mailgun_domain'] = $validated['mailgun_domain'];
            $fields['mailgun_endpoint'] = $validated['mailgun_endpoint'] ?? 'api.mailgun.net';
        } elseif ($driver === 'brevo') {
            $fields['brevo_login'] = $validated['brevo_login'] ?? null;
        } elseif ($driver === 'sendmail') {
            $fields['sendmail_path'] = $validated['sendmail_path'];
        } elseif ($driver === 'ses') {
            $fields['ses_key'] = $validated['ses_key'];
            $fields['ses_region'] = $validated['ses_region'];
        }

        foreach ($fields as $key => $value) {
            $this->settingsService->set("mail.{$key}", $value);
        }

        foreach ($secrets as $key => $secretValue) {
            if ($secretValue !== null && $secretValue !== '' && ! str_contains((string) $secretValue, '•')) {
                $this->settingsService->set("mail.{$key}", $secretValue);
            }
        }
    }

    /**
     * Validate driver credentials before attempting to send a test email.
     */
    public function validateDriverCredentials(string $driver, callable $get): ?string
    {
        return match ($driver) {
            'smtp' => ! $get('smtp_host') ? __('settings.smtp_host_required') : null,
            'mailgun' => (! $get('mailgun_domain') || ! $get('mailgun_secret')) ? __('settings.mailgun_credentials_required') : null,
            'resend' => ! $get('resend_api_key') ? __('settings.resend_credentials_required') : null,
            'brevo' => ! $get('brevo_key') ? __('settings.brevo_credentials_required') : null,
            'sendgrid' => ! $get('sendgrid_api_key') ? __('settings.sendgrid_credentials_required') : null,
            'ses' => (! $get('ses_key') || ! $get('ses_secret')) ? __('settings.ses_credentials_required') : null,
            default => null,
        };
    }

    /**
     * Configure Laravel's runtime mailer settings for the given driver.
     */
    public function configureRuntimeMailer(string $driver, ?string $senderEmail, ?string $senderName, callable $get, bool $fallbackToConfig = false): void
    {
        if ($senderEmail) {
            config([
                'mail.from.address' => $senderEmail,
                'mail.from.name' => $senderName ?: config('app.name'),
            ]);
        }

        match ($driver) {
            'smtp' => (function () use ($get, $fallbackToConfig) {
                $encryption = $get('smtp_encryption', 'tls');
                $scheme = match ($encryption) {
                    'ssl', 'smtps' => 'smtps',
                    default => null,
                };
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $get('smtp_host', $fallbackToConfig ? config('mail.mailers.smtp.host') : null),
                    'mail.mailers.smtp.port' => (int) ($get('smtp_port') ?: ($fallbackToConfig ? config('mail.mailers.smtp.port', 587) : 587)),
                    'mail.mailers.smtp.scheme' => $scheme,
                    'mail.mailers.smtp.username' => $get('smtp_username', $fallbackToConfig ? config('mail.mailers.smtp.username') : null),
                    'mail.mailers.smtp.password' => $get('smtp_password', $fallbackToConfig ? config('mail.mailers.smtp.password') : null),
                    'mail.mailers.smtp.local_domain' => $get('smtp_local_domain', $fallbackToConfig ? config('mail.mailers.smtp.local_domain') : null),
                ]);
            })(),
            'mailgun' => config([
                'mail.default' => 'mailgun',
                'services.mailgun.domain' => $get('mailgun_domain', $fallbackToConfig ? config('services.mailgun.domain') : null),
                'services.mailgun.secret' => $get('mailgun_secret', $fallbackToConfig ? config('services.mailgun.secret') : null),
                'services.mailgun.endpoint' => $get('mailgun_endpoint', $fallbackToConfig ? config('services.mailgun.endpoint', 'api.mailgun.net') : 'api.mailgun.net'),
            ]),
            'sendmail' => (function () use ($get, $fallbackToConfig) {
                $defaultPath = $fallbackToConfig
                    ? config('mail.mailers.sendmail.path', self::DEFAULT_SENDMAIL_PATH)
                    : self::DEFAULT_SENDMAIL_PATH;
                $rawPath = (string) $get('sendmail_path', $defaultPath);
                $safePath = preg_match(self::SENDMAIL_PATH_REGEX, $rawPath)
                    ? $rawPath
                    : self::DEFAULT_SENDMAIL_PATH;

                config([
                    'mail.default' => 'sendmail',
                    'mail.mailers.sendmail.path' => $safePath,
                ]);
            })(),
            'ses' => config([
                'mail.default' => 'ses',
                'services.ses.key' => $get('ses_key', $fallbackToConfig ? config('services.ses.key') : null),
                'services.ses.secret' => $get('ses_secret', $fallbackToConfig ? config('services.ses.secret') : null),
                'services.ses.region' => $get('ses_region', $fallbackToConfig ? config('services.ses.region', 'us-east-1') : 'us-east-1'),
            ]),
            'brevo' => config([
                'mail.default' => 'brevo',
                'mail.mailers.brevo.transport' => 'smtp',
                'mail.mailers.brevo.host' => 'smtp-relay.brevo.com',
                'mail.mailers.brevo.port' => 587,
                'mail.mailers.brevo.encryption' => 'tls',
                'mail.mailers.brevo.username' => $get('brevo_login') ?: $senderEmail,
                'mail.mailers.brevo.password' => $get('brevo_key'),
            ]),
            'sendgrid' => config([
                'mail.default' => 'sendgrid',
                'mail.mailers.sendgrid.transport' => 'smtp',
                'mail.mailers.sendgrid.host' => 'smtp.sendgrid.net',
                'mail.mailers.sendgrid.port' => 587,
                'mail.mailers.sendgrid.encryption' => 'tls',
                'mail.mailers.sendgrid.username' => 'apikey',
                'mail.mailers.sendgrid.password' => $get('sendgrid_api_key'),
            ]),
            'resend' => (function () use ($get, $fallbackToConfig) {
                $apiKey = $get('resend_api_key');
                if ($apiKey || ! $fallbackToConfig) {
                    config([
                        'mail.default' => 'resend',
                        'resend.key' => $apiKey,
                        'services.resend.key' => $apiKey,
                    ]);

                    if ($apiKey && app()->isLocal()) {
                        app()->singleton(\Resend\Contracts\Client::class, function () use ($apiKey) {
                            $apiKeyObj = ApiKey::from($apiKey);
                            $baseUri = BaseUri::from('api.resend.com');
                            $headers = Headers::withAuthorization($apiKeyObj);

                            $client = new Client(['verify' => false]);
                            $transporter = new HttpTransporter($client, $baseUri, $headers);

                            return new \Resend\Client($transporter);
                        });
                    }
                }
            })(),
            default => null,
        };
    }

    /**
     * Mask a secret value for safe display in the frontend.
     */
    protected function maskSecret(?string $value, int $visibleChars = 4): ?string
    {
        if (empty($value)) {
            return null;
        }

        $length = strlen($value);

        if ($length <= $visibleChars) {
            return str_repeat('•', $length);
        }

        return str_repeat('•', $length - $visibleChars).substr($value, -$visibleChars);
    }
}
