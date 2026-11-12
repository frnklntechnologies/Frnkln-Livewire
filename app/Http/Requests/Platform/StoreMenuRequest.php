<?php

namespace App\Http\Requests\Platform;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('menus.create') ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $raw = $this->input('items') ?? $this->input('items_json');
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $this->merge(['items' => $decoded]);
            }
        }

        if ($this->has('is_active')) {
            $this->merge([
                'is_active' => filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN),
            ]);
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
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/'],
            'is_active' => ['boolean'],
            'items' => ['nullable', 'array'],
            'items.*.title' => ['required_with:items', 'string', 'max:255'],
            'items.*.url' => ['nullable', 'string', 'max:2048', 'not_regex:/^\s*(javascript|vbscript|data):/i'],
            'items.*.target' => ['nullable', 'string', 'in:_self,_blank'],
            'items.*.type' => ['nullable', 'string', 'max:50'],
            'items.*.reference_type' => [
                'nullable',
                'string',
                'in:Page,App\Models\Page,Category,Plugins\Blog\Models\Category,Post,Plugins\Blog\Models\Post',
            ],
            'items.*.reference_id' => ['nullable'],
            'items.*.children' => ['nullable', 'array'],
        ];
    }
}
