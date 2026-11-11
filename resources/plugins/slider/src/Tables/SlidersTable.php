<?php

namespace Plugins\Slider\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Slider\Models\Slider;

class SlidersTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'slider.sliders';

    protected string $defaultSort = '-created_at';

    protected int $perPage = 10;

    public function query(): Builder
    {
        return Slider::query()->withCount('items');
    }

    public function columns(): array
    {
        return [
            Column::make('name')->label(__('slider::slider.fields.name'))->searchable()->sortable(),
            Column::make('key')->label(__('slider::slider.fields.key'))->searchable()->sortable(),
            Column::make('items_count')->label(__('slider::slider.fields.items'))->type(Column::TYPE_NUMBER),
            Column::make('status')->label(__('slider::slider.fields.status'))->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'published' => ['label' => __('slider::slider.status.published') ?: 'Publicado', 'color' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
                    'draft' => ['label' => __('slider::slider.status.draft') ?: 'Rascunho', 'color' => 'bg-amber-500/10 text-amber-600 border-amber-500/20'],
                ]),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->label(__('slider::slider.fields.status'))
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => 'published', 'label' => __('common.published')],
                    ['value' => 'draft', 'label' => __('common.draft')],
                ]),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('slider.edit');
        $deleteUrl = self::routeWithIdPlaceholder('slider.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('slider.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('slider.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('slider.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('slider.delete'),
            Action::bulk('bulk_status_published')
                ->label(__('common.published'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('slider.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'published'])
                ->permission('slider.edit'),
            Action::bulk('bulk_status_draft')
                ->label(__('common.draft'))
                ->icon('file-description')
                ->group(__('common.status'))
                ->url(route('slider.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'draft'])
                ->permission('slider.edit'),
        ];
    }

    protected function transformRows(array $rows): array
    {
        $columns = $this->getColumns();

        return array_map(function (object $row) use ($columns) {
            $identifier = $row->uuid ?: $row->id;
            $out = [];
            foreach ($columns as $column) {
                $out[$column->getName()] = $column->resolveValue($row);
            }
            $out['id'] = $identifier;
            $out['uuid'] = $row->uuid;
            $out['_id'] = $row->id;
            $out['description'] = $row->description ?? null;

            return $out;
        }, $rows);
    }
}
