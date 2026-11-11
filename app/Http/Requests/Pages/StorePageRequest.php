<?php

namespace App\Http\Requests\Pages;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Rules\UniqueSlugAcrossEntities;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('pages.create') ?? false;
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        if (empty($this->slug) && ! empty($this->title)) {
            $this->merge(['slug' => Str::slug($this->title)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                new UniqueSlugAcrossEntities,
            ],
            'description' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'template' => ['required', Rule::enum(PageTemplate::class)],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'faq_schema' => ['nullable', 'array'],
            'faq_schema.*.question' => ['required', 'string'],
            'faq_schema.*.answer' => ['required', 'string'],
        ];
    }
}
