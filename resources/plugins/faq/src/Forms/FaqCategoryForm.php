<?php

namespace Plugins\Faq\Forms;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;

class FaqCategoryForm extends FormAbstract
{
    public function sections(): array
    {
        return [
            Section::make('content')
                ->title(trans_fb('faq.categories.details', 'Detalhes da Categoria'))
                ->description(trans_fb('faq.categories.details_description', 'Informações gerais, link permanente e status.'))
                ->fields([
                    Field::make('name')
                        ->label(trans_fb('faq.categories.fields.name', 'Nome da Categoria'))
                        ->placeholder(trans_fb('faq.categories.placeholders.name', 'ex: Pagamentos e Faturamento'))
                        ->required()
                        ->maxLength(255)
                        ->span(12),

                    Field::make('slug')
                        ->label(trans_fb('faq.categories.fields.slug', 'Link Permanente'))
                        ->type(Field::TYPE_SLUG)
                        ->from('name')
                        ->rules(['required', 'string', 'max:255'])
                        ->span(12),

                    Field::make('description')
                        ->label(trans_fb('faq.categories.fields.description', 'Descrição'))
                        ->placeholder(trans_fb('faq.categories.placeholders.description', 'Breve resumo dos tópicos abordados nesta categoria...'))
                        ->type(Field::TYPE_TEXTAREA)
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
                        ->label(trans_fb('faq.categories.fields.order', 'Ordem de Exibição'))
                        ->type(Field::TYPE_NUMBER)
                        ->default(0)
                        ->rules(['nullable', 'integer'])
                        ->span(6),
                ]),
        ];
    }
}
