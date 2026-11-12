<?php

namespace App\Http\Requests\Platform;

use App\Rules\ThemePageTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdatePageBuilderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('pages.edit');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|nullable|in:draft,published',
            'template' => ['sometimes', 'nullable', 'string', new ThemePageTemplate],
            'builder_content' => 'required|array',
            'builder_content.sections' => 'present|array',
        ];
    }
}
