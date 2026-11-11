<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'channels' => ['nullable', 'array'],
            'channels.in_app' => ['nullable', 'boolean'],
            'channels.email' => ['nullable', 'boolean'],
            'channels.sound' => ['nullable', 'boolean'],
            'categories' => ['nullable', 'array'],
            'categories.security' => ['nullable', 'boolean'],
            'categories.system' => ['nullable', 'boolean'],
            'categories.content' => ['nullable', 'boolean'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['nullable', 'array'],
            'modules.*.in_app' => ['nullable', 'boolean'],
            'modules.*.email' => ['nullable', 'boolean'],
        ];
    }
}
