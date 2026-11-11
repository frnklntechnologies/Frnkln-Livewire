<?php

namespace App\Http\Requests\Platform;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('roles.create') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:'.config('permission.table_names.roles')],
            'description' => ['nullable', 'string', 'max:500'],
            'is_default' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:'.config('permission.table_names.permissions').',name'],
        ];
    }
}
