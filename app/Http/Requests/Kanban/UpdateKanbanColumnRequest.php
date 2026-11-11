<?php

namespace App\Http\Requests\Kanban;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKanbanColumnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'color' => is_string($this->input('color')) ? trim($this->input('color')) : $this->input('color'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'color' => ['nullable', 'string', 'max:30', 'regex:/^(#[a-fA-F0-9]{3,8}|rgb\([0-9\s,.]+\)|rgba\([0-9\s,.]+\)|hsl\([0-9\s,.%]+\)|hsla\([0-9\s,.%]+\))$/i'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome da coluna',
            'color' => 'cor',
        ];
    }
}
