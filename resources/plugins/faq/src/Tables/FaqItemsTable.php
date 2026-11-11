<?php

namespace Plugins\Faq\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;

class FaqItemsTable extends TableAbstract
{
    protected string $defaultSort = '-created_at';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return FaqItem::query()->with('category');
    }

    public function columns(): array
    {
        return [
            Column::make('question')->label(trans_fb('faq.items.fields.question', 'Pergunta'))->searchable()->sortable(),
            Column::make('category.name')->label(trans_fb('faq.items.fields.category', 'Categoria'))->sortable(),
            Column::make('order')->label(trans_fb('faq.items.fields.order', 'Ordem'))->sortable(),
            Column::make('status')
                ->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'draft' => ['label' => trans_fb('common.draft', 'Rascunho'), 'color' => 'text-yellow-600'],
                    'published' => ['label' => trans_fb('common.published', 'Publicado'), 'color' => 'text-green-600'],
                    'archived' => ['label' => trans_fb('common.archived', 'Arquivado'), 'color' => 'text-gray-400'],
                ]),
            Column::make('created_at')->label(trans_fb('faq.items.fields.created_at', 'Criado em'))->type(Column::TYPE_DATETIME)->sortable(),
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
            Filter::make('category_id')
                ->type(Filter::TYPE_SELECT)
                ->label(trans_fb('faq.items.fields.category', 'Categoria'))
                ->options(function () {
                    return FaqCategory::orderBy('name')->get()->map(fn ($cat) => [
                        'value' => (string) $cat->id,
                        'label' => $cat->name,
                    ])->toArray();
                }),
        ];
    }

    public function actions(): array
    {
        return [
            Action::row('edit')
                ->label(trans_fb('common.edit', 'Editar'))
                ->icon('pencil')
                ->url(self::routeWithIdPlaceholder('faq.items.edit'))
                ->permission('faq.items.edit'),

            Action::row('delete')
                ->label(trans_fb('common.delete', 'Excluir'))
                ->icon('trash')
                ->url(self::routeWithIdPlaceholder('faq.items.destroy'))
                ->method('delete')
                ->variant('destructive')
                ->confirm(trans_fb('faq.items.confirm_delete', 'Tem certeza de que deseja excluir esta pergunta?'))
                ->permission('faq.items.delete'),

            Action::bulk('delete')
                ->label(trans_fb('common.delete_selected', 'Excluir selecionados'))
                ->icon('trash')
                ->url(route('faq.items.bulk_destroy'))
                ->method('delete')
                ->variant('destructive')
                ->confirm(trans_fb('faq.items.confirm_bulk_delete', 'Excluir as perguntas selecionadas?'))
                ->permission('faq.items.delete'),
        ];
    }
}
