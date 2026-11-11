<?php

namespace Plugins\Members\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Members\Models\Member;

class MembersTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'members';

    protected string $defaultSort = '-created_at';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return Member::query();
    }

    public function columns(): array
    {
        return [
            Column::make('name')->label(__('members::members.fields.name'))->searchable()->sortable(),
            Column::make('email')->label(__('members::members.fields.email'))->searchable()->sortable(),
            Column::make('phone')->label(__('members::members.fields.phone'))->searchable(),
            Column::make('is_active')->label(__('members::members.fields.status'))->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    '1' => ['label' => __('members::members.statuses.active'), 'color' => 'text-emerald-600'],
                    '0' => ['label' => __('members::members.statuses.inactive'), 'color' => 'text-red-600'],
                    'true' => ['label' => __('members::members.statuses.active'), 'color' => 'text-emerald-600'],
                    'false' => ['label' => __('members::members.statuses.inactive'), 'color' => 'text-red-600'],
                ]),
            Column::make('last_login_at')->label(__('members::members.fields.last_login'))->type(Column::TYPE_DATETIME)->sortable(),
            Column::make('created_at')->label(__('members::members.fields.created_at'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('is_active')
                ->label(__('members::members.fields.status'))
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => '1', 'label' => __('members::members.statuses.active')],
                    ['value' => '0', 'label' => __('members::members.statuses.inactive')],
                ]),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('members.edit');
        $deleteUrl = self::routeWithIdPlaceholder('members.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('members.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('members.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('members.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('members.delete'),
            Action::bulk('bulk_status_active')
                ->label(__('members::members.statuses.active'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('members.bulk_status', [], false))
                ->method('put')
                ->payload(['is_active' => true])
                ->permission('members.edit'),
            Action::bulk('bulk_status_inactive')
                ->label(__('members::members.statuses.inactive'))
                ->icon('x')
                ->group(__('common.status'))
                ->url(route('members.bulk_status', [], false))
                ->method('put')
                ->payload(['is_active' => false])
                ->permission('members.edit'),
        ];
    }

    protected function transformRows(array $rows): array
    {
        $columns = $this->getColumns();

        return array_map(function (object $row) use ($columns) {
            $identifier = data_get($row, 'uuid') ?: data_get($row, 'id');
            $out = [];
            foreach ($columns as $column) {
                $out[$column->getName()] = $column->resolveValue($row);
            }
            $out['id'] = $identifier;
            $out['uuid'] = data_get($row, 'uuid');
            $out['_id'] = data_get($row, 'id');
            $out['avatar'] = data_get($row, 'avatar');
            $out['bio'] = data_get($row, 'bio');
            $out['birthday'] = data_get($row, 'birthday');
            $out['is_active'] = (bool) data_get($row, 'is_active');

            return $out;
        }, $rows);
    }
}
