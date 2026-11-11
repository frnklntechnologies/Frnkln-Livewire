<?php

namespace App\Http\Requests\Kanban;

use Illuminate\Foundation\Http\FormRequest;

class StoreKanbanCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'content' => is_string($this->input('content')) ? trim($this->input('content')) : $this->input('content'),
        ]);
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'min:1', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'content' => 'conteúdo do comentário',
        ];
    }
}
