<?php

namespace Plugins\Faq\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Faq\Models\FaqCategory;

class FaqCategoriesTable extends TableAbstract
{
    protected string $defaultSort = '-created_at';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return FaqCategory::query()->withCount('faqs');
    }

    public function columns(): array
    {
        return [
            Column::make('name')->label(trans_fb('faq.categories.fields.name', 'Nome'))->searchable()->sortable(),
            Column::make('slug')->label(trans_fb('faq.categories.fields.slug', 'Link Permanente'))->sortable(),
            Column::make('faqs_count')->label(trans_fb('faq.categories.fields.faqs_count', 'Qtd. Perguntas'))->sortable(),
            Column::make('order')->label(trans_fb('faq.categories.fields.order', 'Ordem'))->sortable(),
            Column::make('status')
                ->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'draft' => ['label' => trans_fb('common.draft', 'Rascunho'), 'color' => 'text-yellow-600'],
                    'published' => ['label' => trans_fb('common.published', 'Publicado'), 'color' => 'text-green-600'],
                    'archived' => ['label' => trans_fb('common.archived', 'Arquivado'), 'color' => 'text-gray-400'],
                ]),
            Column::make('created_at')->label(trans_fb('faq.categories.fields.created_at', 'Criado em'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->type(Filter::TYPE_MULTI_SELECT)
                ->label(trans_fb('common.status', 'Status'))
                ->options([
                    ['value' => 'draft', 'label' => trans_fb('common.draft', 'Rascunho')],
                    ['value' => 'published', 'label' => trans_fb('common.published', 'Publicado')],
                    ['value' => 'archived', 'label' => trans_fb('common.archived', 'Arquivado')],
                ]),
        ];
    }

    public function actions(): array
    {
        return [
            Action::row('edit')
                ->label(trans_fb('common.edit', 'Editar'))
                ->icon('pencil')
                ->url(self::routeWithIdPlaceholder('faq.categories.edit'))
                ->permission('faq.categories.edit'),

            Action::row('delete')
                ->label(trans_fb('common.delete', 'Excluir'))
                ->icon('trash')
                ->url(self::routeWithIdPlaceholder('faq.categories.destroy'))
                ->method('delete')
                ->variant('destructive')
                ->confirm(trans_fb('faq.categories.confirm_delete', 'Tem certeza de que deseja excluir esta categoria?'))
                ->permission('faq.categories.delete'),

            Action::bulk('delete')
                ->label(trans_fb('common.delete_selected', 'Excluir selecionados'))
                ->icon('trash')
                ->url(route('faq.categories.bulk_destroy'))
                ->method('delete')
                ->variant('destructive')
                ->confirm(trans_fb('faq.categories.confirm_bulk_delete', 'Excluir as categorias selecionadas?'))
                ->permission('faq.categories.delete'),
        ];
    }
}
