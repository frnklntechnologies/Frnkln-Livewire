<?php

namespace Plugins\Faq\Forms;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;
use Plugins\Faq\Models\FaqCategory;

class FaqItemForm extends FormAbstract
{
    public function sections(): array
    {
        return [
            Section::make('content')
                ->title(trans_fb('faq.items.details', 'Conteúdo da Pergunta'))
                ->description(trans_fb('faq.items.details_description', 'Pergunta, categoria, resposta e status de publicação.'))
                ->fields([
                    Field::make('question')
                        ->label(trans_fb('faq.items.fields.question', 'Pergunta'))
                        ->placeholder(trans_fb('faq.items.placeholders.question', 'ex: Como acompanhar o envio do meu pedido?'))
                        ->required()
                        ->maxLength(500)
                        ->span(12),

                    Field::make('category_id')
                        ->label(trans_fb('faq.items.fields.category', 'Categoria'))
                        ->type(Field::TYPE_SELECT)
                        ->rules(['nullable', 'integer'])
                        ->options(function () {
                            return FaqCategory::orderBy('name')->get()->map(fn ($cat) => [
                                'value' => (string) $cat->id,
                                'label' => $cat->name,
                            ])->toArray();
                        })
                        ->span(12),

                    Field::make('answer')
                        ->label(trans_fb('faq.items.fields.answer', 'Resposta Completa'))
                        ->placeholder(trans_fb('faq.items.placeholders.answer', 'Digite a resposta com todos os detalhes e orientações ao cliente...'))
                        ->type(Field::TYPE_TEXTAREA)
                        ->required()
                        ->span(12),

                    Field::make('status')
                        ->label(trans_fb('common.status', 'Status'))
                        ->type(Field::TYPE_SELECT)
                        ->required()
                        ->default('published')
                        ->options([
                            ['value' => 'published', 'label' => trans_fb('common.published', 'Publicado')],
                            ['value' => 'draft', 'label' => trans_fb('common.draft', 'Rascunho')],
                            ['value' => 'archived', 'label' => trans_fb('common.archived', 'Arquivado')],
                        ])
                        ->span(6),

                    Field::make('order')
                        ->label(trans_fb('faq.items.fields.order', 'Ordem de Exibição'))
                        ->type(Field::TYPE_NUMBER)
                        ->default(0)
                        ->rules(['nullable', 'integer'])
                        ->span(6),
                ]),
        ];
    }
}
