<?php

namespace App\Http\Requests\Kanban;

use Illuminate\Foundation\Http\FormRequest;

class ReorderKanbanTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tasks' => ['required', 'array', 'min:1'],
            'tasks.*.id' => ['required'],
            'tasks.*.column_id' => ['required'],
            'tasks.*.order' => ['required', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tasks' => 'tarefas',
            'tasks.*.id' => 'identificador da tarefa',
            'tasks.*.column_id' => 'coluna',
            'tasks.*.order' => 'ordem da tarefa',
        ];
    }
}
