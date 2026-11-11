<?php

namespace App\Http\Requests\Kanban;

use App\Models\KanbanColumn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateKanbanTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
        ]);
    }

    public function rules(): array
    {
        return [
            'column_id' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    if (empty($value)) {
                        return;
                    }

                    $exists = is_numeric($value)
                        ? KanbanColumn::where('id', (int) $value)->exists()
                        : (Str::isUuid($value) && KanbanColumn::where('uuid', $value)->exists());

                    if (! $exists) {
                        $fail('A coluna selecionada é inválida.');
                    }
                },
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', 'string', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'due_date' => ['nullable', 'date'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['string', 'uuid', 'exists:users,uuid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'column_id' => 'coluna',
            'title' => 'título',
            'description' => 'descrição',
            'priority' => 'prioridade',
            'due_date' => 'data de entrega',
            'assignee_ids' => 'responsáveis',
            'assignee_ids.*' => 'responsável',
        ];
    }
}
