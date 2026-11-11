<?php

namespace App\Http\Requests\Kanban;

use Illuminate\Foundation\Http\FormRequest;

class StoreKanbanAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:10240', // 10MB
                'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,rar,7z',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => 'arquivo',
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'O arquivo deve ser uma imagem, documento ou arquivo compactado válido (jpg, png, webp, pdf, docx, xlsx, txt, zip, etc).',
            'file.max' => 'O arquivo não pode ser maior que 10MB.',
        ];
    }
}
