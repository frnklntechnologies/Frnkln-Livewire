<?php

namespace App\Http\Requests\Kanban;

use Illuminate\Foundation\Http\FormRequest;

class ReorderKanbanColumnsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'columns' => ['required', 'array', 'min:1'],
            'columns.*.id' => ['required'],
            'columns.*.order' => ['required', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'columns' => 'colunas',
            'columns.*.id' => 'identificador da coluna',
            'columns.*.order' => 'ordem da coluna',
        ];
    }
}
