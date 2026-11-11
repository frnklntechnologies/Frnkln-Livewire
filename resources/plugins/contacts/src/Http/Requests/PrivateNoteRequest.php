<?php

namespace Plugins\Contacts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PrivateNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('contacts.private_notes') || $this->user()?->hasAnyRole(['Super Admin', 'Admin']);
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
            'content' => 'required|string|min:2|max:15000',
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => __('contacts::contacts.validation.note_content_required'),
        ];
    }
}
