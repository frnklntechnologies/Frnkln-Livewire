<?php

namespace Plugins\Blueprints\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveBlueprintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('rules'))) {
            $this->merge(['rules' => json_decode($this->input('rules'), true)]);
        }

        if (is_string($this->input('sections'))) {
            $this->merge(['sections' => json_decode($this->input('sections'), true)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,draft',
            'placement' => 'nullable|string|max:50',
            'order' => 'nullable|integer',
            'rules' => 'nullable|array',
            'rules.*' => 'array',
            'rules.*.*.id' => 'nullable',
            'rules.*.*.subject' => 'required|string',
            'rules.*.*.operator' => 'required|string|in:==,!=',
            'rules.*.*.value' => 'nullable',
            'sections' => 'nullable|array',
            'sections.*.id' => 'nullable',
            'sections.*.uuid' => 'nullable|string',
            'sections.*.title' => 'required|string|max:255',
            'sections.*.placement' => 'required|string|in:main,sidebar',
            'sections.*.order' => 'nullable|integer',
            'sections.*.fields' => 'nullable|array',
            'sections.*.fields.*.id' => 'nullable',
            'sections.*.fields.*.uuid' => 'nullable|string',
            'sections.*.fields.*.label' => 'required|string|max:255',
            'sections.*.fields.*.name' => 'required|string|max:100',
            'sections.*.fields.*.type' => 'required|string',
            'sections.*.fields.*.instructions' => 'nullable|string',
            'sections.*.fields.*.placeholder' => 'nullable|string',
            'sections.*.fields.*.default_value' => 'nullable|string',
            'sections.*.fields.*.options' => 'nullable|array',
            'sections.*.fields.*.order' => 'nullable|integer',
            'sections.*.fields.*.is_required' => 'nullable|boolean',
            'sections.*.fields.*.sub_fields' => 'nullable|array',
            'sections.*.fields.*.sub_fields.*.id' => 'nullable',
            'sections.*.fields.*.sub_fields.*.uuid' => 'nullable|string',
            'sections.*.fields.*.sub_fields.*.label' => 'required|string|max:255',
            'sections.*.fields.*.sub_fields.*.name' => 'required|string|max:100',
            'sections.*.fields.*.sub_fields.*.type' => 'required|string',
            'sections.*.fields.*.sub_fields.*.instructions' => 'nullable|string',
            'sections.*.fields.*.sub_fields.*.placeholder' => 'nullable|string',
            'sections.*.fields.*.sub_fields.*.default_value' => 'nullable|string',
            'sections.*.fields.*.sub_fields.*.options' => 'nullable|array',
            'sections.*.fields.*.sub_fields.*.order' => 'nullable|integer',
            'sections.*.fields.*.sub_fields.*.is_required' => 'nullable|boolean',
            'fields' => 'nullable|array',
            'fields.*.id' => 'nullable',
            'fields.*.uuid' => 'nullable|string',
            'fields.*.label' => 'required|string|max:255',
            'fields.*.name' => 'required|string|max:100',
            'fields.*.type' => 'required|string',
            'fields.*.instructions' => 'nullable|string',
            'fields.*.placeholder' => 'nullable|string',
            'fields.*.default_value' => 'nullable|string',
            'fields.*.options' => 'nullable|array',
            'fields.*.order' => 'nullable|integer',
            'fields.*.is_required' => 'nullable|boolean',
            'fields.*.sub_fields' => 'nullable|array',
            'fields.*.sub_fields.*.id' => 'nullable',
            'fields.*.sub_fields.*.uuid' => 'nullable|string',
            'fields.*.sub_fields.*.label' => 'required|string|max:255',
            'fields.*.sub_fields.*.name' => 'required|string|max:100',
            'fields.*.sub_fields.*.type' => 'required|string',
            'fields.*.sub_fields.*.instructions' => 'nullable|string',
            'fields.*.sub_fields.*.placeholder' => 'nullable|string',
            'fields.*.sub_fields.*.default_value' => 'nullable|string',
            'fields.*.sub_fields.*.options' => 'nullable|array',
            'fields.*.sub_fields.*.order' => 'nullable|integer',
            'fields.*.sub_fields.*.is_required' => 'nullable|boolean',
        ];
    }
}
