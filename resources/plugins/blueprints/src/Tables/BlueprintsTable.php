<?php

namespace Plugins\Blueprints\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Blueprints\Models\Blueprint;

class BlueprintsTable extends TableAbstract
{
    protected string $defaultSort = '-created_at';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return Blueprint::query()->withCount('fields')->with('rules');
    }

    public function columns(): array
    {
        return [
            Column::make('title')->label(__('blueprints::blueprints.table.title'))->searchable()->sortable(),
            Column::make('rules_summary')->label(__('blueprints::blueprints.table.location'))->format(function ($v, $row) {
                if ($row->rules->isEmpty()) {
                    return '—';
                }

                $summaries = $row->rules->map(fn ($r) => ucfirst(str_replace('_', ' ', $r->subject)).' '.$r->operator.' '.$r->value)->unique()->values();

                return $summaries->implode(', ');
            }),
            Column::make('fields_count')->label(__('blueprints::blueprints.table.fields'))->format(fn ($v, $row) => (string) ($row->fields_count ?? 0)),
            Column::make('status')->label(__('blueprints::blueprints.table.status'))->type(Column::TYPE_STATUS)->sortable()->options([
                'active' => ['label' => __('blueprints::blueprints.status.active'), 'color' => 'text-green-600'],
                'draft' => ['label' => __('blueprints::blueprints.status.draft'), 'color' => 'text-yellow-600'],
            ]),
            Column::make('created_at')->label(__('blueprints::blueprints.table.created_at'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')->label(__('blueprints::blueprints.table.status'))->type(Filter::TYPE_SELECT)->options([
                ['value' => 'active', 'label' => __('blueprints::blueprints.status.active')],
                ['value' => 'draft', 'label' => __('blueprints::blueprints.status.draft')],
            ]),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('blueprints.edit');
        $deleteUrl = self::routeWithIdPlaceholder('blueprints.destroy');

        return [
            Action::row('edit')
                ->label(__('blueprints::blueprints.table.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('blueprints.edit'),
            Action::row('delete')
                ->label(__('blueprints::blueprints.table.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('blueprints::blueprints.table.delete_confirm'))
                ->permission('blueprints.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('blueprints.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('blueprints::blueprints.table.bulk_delete_confirm'))
                ->permission('blueprints.delete'),
            Action::bulk('bulk_status_active')
                ->label(__('blueprints::blueprints.status.active'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('blueprints.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'active'])
                ->permission('blueprints.edit'),
            Action::bulk('bulk_status_draft')
                ->label(__('blueprints::blueprints.status.draft'))
                ->icon('file-description')
                ->group(__('common.status'))
                ->url(route('blueprints.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'draft'])
                ->permission('blueprints.edit'),
        ];
    }
}
