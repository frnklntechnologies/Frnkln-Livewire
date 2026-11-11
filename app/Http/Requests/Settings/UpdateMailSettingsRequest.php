<?php

namespace App\Http\Requests\Settings;

use App\Services\MailConfiguratorService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMailSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('settings.mail');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $driver = (string) $this->input('driver', 'smtp');

        return self::rulesForDriver($driver);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function rulesForDriver(string $driver): array
    {
        $rules = [
            'driver' => 'required|string|in:smtp,mailgun,resend,sendmail,ses,brevo,sendgrid',
            'sender_name' => 'required|string|max:255',
            'sender_email' => 'required|email|max:255',
            'reply_to_email' => 'nullable|email|max:255',
            'test_email' => 'nullable|email|max:255',
            'logo' => 'nullable|string',
            'logo_height' => 'array',
            'social_links' => 'array',
        ];

        return match ($driver) {
            'smtp' => array_merge($rules, [
                'smtp_host' => 'required|string|max:255',
                'smtp_port' => 'required|numeric|between:1,65535',
                'smtp_encryption' => 'nullable|string|in:tls,ssl,none,null,starttls',
                'smtp_username' => 'nullable|string|max:255',
                'smtp_password' => 'nullable|string',
                'smtp_local_domain' => 'nullable|string|max:255',
            ]),
            'mailgun' => array_merge($rules, [
                'mailgun_domain' => 'required|string|max:255',
                'mailgun_secret' => 'nullable|string',
                'mailgun_endpoint' => 'nullable|string|max:255',
            ]),
            'resend' => array_merge($rules, [
                'resend_api_key' => 'nullable|string',
            ]),
            'brevo' => array_merge($rules, [
                'brevo_key' => 'nullable|string',
                'brevo_login' => 'nullable|string|max:255',
            ]),
            'sendgrid' => array_merge($rules, [
                'sendgrid_api_key' => 'nullable|string',
            ]),
            'sendmail' => array_merge($rules, [
                'sendmail_path' => [
                    'required',
                    'string',
                    'max:255',
                    'regex:'.MailConfiguratorService::SENDMAIL_PATH_REGEX,
                ],
            ]),
            'ses' => array_merge($rules, [
                'ses_key' => 'required|string|max:255',
                'ses_secret' => 'nullable|string',
                'ses_region' => 'required|string|max:255',
            ]),
            default => $rules,
        };
    }
}
