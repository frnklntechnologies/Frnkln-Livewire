<?php

namespace Plugins\Contacts\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class SubmitContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:255',
            'email' => 'required|email:filter|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'subject' => 'required|string|min:3|max:255',
            'content' => 'required|string|min:5|max:10000',
            '_hp_contact_check' => 'nullable|max:0',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('contacts::contacts.validation.name_required'),
            'email.required' => __('contacts::contacts.validation.email_required'),
            'email.email' => __('contacts::contacts.validation.email_invalid'),
            'subject.required' => __('contacts::contacts.validation.subject_required'),
            'content.required' => __('contacts::contacts.validation.content_required'),
            '_hp_contact_check.max' => __('contacts::contacts.validation.spam_detected'),
        ];
    }

    /**
     * Additional validation for honeypot, form enabled status, and submission rate.
     */
    protected function passedValidation(): void
    {
        $enabled = filter_var(Setting::getValue('contacts.enabled', true), FILTER_VALIDATE_BOOLEAN);
        if (! $enabled) {
            throw ValidationException::withMessages([
                'form' => __('contacts::contacts.validation.form_disabled'),
            ]);
        }

        // Honeypot check
        if (! empty($this->input('_hp_contact_check'))) {
            throw ValidationException::withMessages([
                'spam' => __('contacts::contacts.validation.spam_detected'),
            ]);
        }

        // Submission interval throttle check (anti-spam / flood protection)
        $minInterval = (int) Setting::getValue('contacts.min_seconds_between_submissions', 15);
        if ($minInterval > 0) {
            $clientIp = $this->ip();
            $cacheKey = 'contact_submit_interval_'.md5($clientIp);

            if (! Cache::add($cacheKey, now()->timestamp, $minInterval)) {
                throw ValidationException::withMessages([
                    'rate_limit' => __('contacts::contacts.validation.rate_limit_exceeded', ['seconds' => $minInterval]),
                ]);
            }
        }
    }
}
