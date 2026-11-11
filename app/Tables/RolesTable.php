<?php

namespace App\Tables;

use App\Models\Role;
use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;

class RolesTable extends TableAbstract
{
    protected string $defaultSort = 'name';

    protected int $perPage = 10;

    public function query(): Builder
    {
        return Role::query()
            ->withCount('users')
            ->with(['permissions:name']);
    }

    public function columns(): array
    {
        return [
            Column::make('id')->label('Id')->sortable()->width('80px'),
            Column::make('name')->label(__('platform.roles.fields.name'))->searchable()->sortable(),
            Column::make('permissions_count')->label(__('platform.roles.fields.permissions'))
                ->type(Column::TYPE_NUMBER)
                ->format(fn ($v, $row) => $row->permissions->count()),
            Column::make('users_count')->label(__('platform.roles.fields.users'))
                ->type(Column::TYPE_NUMBER),
            Column::make('created_at')->label(__('platform.roles.fields.created_at'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('roles.edit');
        $deleteUrl = self::routeWithIdPlaceholder('roles.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('roles.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('roles.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('roles.bulk.destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('roles.delete'),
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
            $out['permissions'] = $row->permissions->pluck('name')->toArray();
            $out['users_count'] = $row->users_count;
            $out['is_default'] = (bool) ($row->is_default ?? false);

            return $out;
        }, $rows);
    }
}
