<?php

namespace App\Http\Requests\Platform;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Role as SpatieRole;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('roles.edit') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var SpatieRole|string|int|null $role */
        $role = $this->route('role');
        $roleId = $role instanceof SpatieRole ? $role->id : Role::findByIdentifier($role)?->id;

        return [
            'name' => ['required', 'string', 'max:255', 'unique:'.config('permission.table_names.roles').',name,'.$roleId],
            'description' => ['nullable', 'string', 'max:500'],
            'is_default' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:'.config('permission.table_names.permissions').',name'],
        ];
    }
}
