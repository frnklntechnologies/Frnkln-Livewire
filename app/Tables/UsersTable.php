<?php

namespace App\Tables;

use App\Models\User;
use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;

class UsersTable extends TableAbstract
{
    protected string $defaultSort = '-created_at';

    protected int $perPage = 10;

    public function query(): Builder
    {
        return User::query()
            ->select('id', 'uuid', 'name', 'email', 'avatar', 'is_active', 'created_at')
            ->with(['roles:id,name']);
    }

    protected function applySearch(Builder $query): void
    {
        $term = trim((string) $this->request->input('search', ''));
        if ($term === '') {
            return;
        }

        $driver = $query->getConnection()->getDriverName();
        $operator = $driver === 'pgsql' ? 'ilike' : 'like';

        $query->where(function (Builder $q) use ($term, $operator) {
            $q->where('name', $operator, "%{$term}%")
                ->orWhere('email', $operator, "%{$term}%");
        });
    }

    public function columns(): array
    {
        return [
            Column::make('id')->hidden(),
            Column::make('name')->label(__('platform.users.fields.name'))->searchable()->sortable(),
            Column::make('email')->label(__('platform.users.fields.email'))->searchable()->hidden(),
            Column::make('is_active')->label(__('platform.users.fields.status'))->type(Column::TYPE_STATUS)
                ->options([
                    '1' => ['label' => __('platform.users.statuses.active'), 'color' => 'text-green-600'],
                    '0' => ['label' => __('platform.users.statuses.inactive'), 'color' => 'text-red-600'],
                ]),
            Column::make('roles_list')->label(__('platform.users.fields.roles'))
                ->format(fn ($v, $row) => $row->roles->pluck('name')->toArray()),
            Column::make('created_at')->label(__('platform.users.fields.created_at'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('users.edit');
        $deleteUrl = self::routeWithIdPlaceholder('users.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('users.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('users.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('users.bulk.destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('platform.user_management.bulk_delete_warning'))
                ->permission('users.delete'),
            Action::bulk('bulk_activate')
                ->label(__('platform.user_management.activate'))
                ->icon('check')
                ->url(route('users.bulk.status', [], false))
                ->method('put')
                ->group(__('common.status'))
                ->payload(['is_active' => true])
                ->permission('users.edit'),
            Action::bulk('bulk_deactivate')
                ->label(__('platform.user_management.deactivate'))
                ->icon('x')
                ->url(route('users.bulk.status', [], false))
                ->method('put')
                ->group(__('common.status'))
                ->payload(['is_active' => false])
                ->permission('users.edit'),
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
            $out['email'] = $row->email;
            $out['avatar'] = $row->avatar;
            $out['roles'] = $row->roles->map(fn ($r) => ['id' => $r->uuid ?: $r->id, 'name' => $r->name])->toArray();

            return $out;
        }, $rows);
    }
}
