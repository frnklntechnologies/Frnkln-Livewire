<?php

namespace Plugins\Contacts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReplyContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('contacts.reply') || $this->user()?->hasAnyRole(['Super Admin', 'Admin']);
    }

    protected function prepareForValidation(): void
    {
        $content = (string) $this->input('content', '');
        $stripped = trim(strip_tags($content));
        if ($stripped === '') {
            $this->merge(['content' => '']);
        }
    }

    public function rules(): array
    {
        return [
            'content' => 'required|string|min:3|max:15000',
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => __('contacts::contacts.validation.reply_content_required'),
        ];
    }
}
