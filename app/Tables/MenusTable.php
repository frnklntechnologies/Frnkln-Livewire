<?php

namespace App\Tables;

use App\Models\Menu;
use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\TableAbstract;
use Frnkln\Themes\Theme;
use Illuminate\Database\Eloquent\Builder;

class MenusTable extends TableAbstract
{
    protected string $defaultSort = '-created_at';

    protected int $perPage = 10;

    public function query(): Builder
    {
        return Menu::query()->withCount('items');
    }

    public function columns(): array
    {
        return [
            Column::make('name')->label(__('menus.fields.name'))->searchable()->sortable(),
            Column::make('items_count')->label(__('menus.nodes'))->type(Column::TYPE_NUMBER)->sortable(),
            Column::make('location')->label(__('menus.fields.location'))->type(Column::TYPE_BADGE)
                ->options(array_map(fn (string $label): array => ['label' => $label], app(Theme::class)->menuLocations())),
            Column::make('is_active')->label(__('menus.fields.status'))->type(Column::TYPE_STATUS)
                ->options([
                    '1' => ['label' => __('menus.active'), 'color' => 'text-emerald-600'],
                    '0' => ['label' => __('menus.inactive'), 'color' => 'text-amber-600'],
                    'true' => ['label' => __('menus.active'), 'color' => 'text-emerald-600'],
                    'false' => ['label' => __('menus.inactive'), 'color' => 'text-amber-600'],
                ]),
            Column::make('created_at')->label(__('menus.fields.created_at'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('menus.edit');
        $deleteUrl = self::routeWithIdPlaceholder('menus.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('menus.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('menus.delete'),
        ];
    }
}
