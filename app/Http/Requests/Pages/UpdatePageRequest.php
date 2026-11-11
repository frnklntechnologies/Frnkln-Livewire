<?php

namespace App\Http\Requests\Pages;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Page;
use App\Rules\UniqueSlugAcrossEntities;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('pages.edit') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Page $page */
        $page = $this->route('page');
        $isHomepage = $page instanceof Page ? $page->isHomepage() : false;
        $pageId = $page instanceof Page ? $page->id : (int) $page;

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'template' => ['required', Rule::enum(PageTemplate::class)],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'faq_schema' => ['nullable', 'array'],
            'faq_schema.*.question' => ['required', 'string'],
            'faq_schema.*.answer' => ['required', 'string'],
        ];

        if (! $isHomepage) {
            $rules['slug'] = [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                new UniqueSlugAcrossEntities($pageId),
            ];
        }

        return $rules;
    }
}
