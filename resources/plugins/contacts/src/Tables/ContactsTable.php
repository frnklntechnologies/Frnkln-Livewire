<?php

namespace Plugins\Contacts\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Contacts\Models\Contact;

class ContactsTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'contacts';

    protected string $defaultSort = '-created_at';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return Contact::query()->with(['responder']);
    }

    public function columns(): array
    {
        return [
            Column::make('is_read')
                ->label(__('contacts::contacts.fields.read_status'))
                ->type(Column::TYPE_HTML)
                ->align('center')
                ->sortable()
                ->format(function ($val): string {
                    $isRead = (bool) $val;
                    $label = e(__($isRead ? 'contacts::contacts.fields.read' : 'contacts::contacts.fields.unread'));
                    $icon = $isRead
                        ? svg('hugeicons-mail-open-01', 'h-4 w-4 text-muted-foreground')
                        : svg('hugeicons-mail-01', 'h-4 w-4 text-primary');

                    return '<span class="inline-flex items-center justify-center" data-tooltip="'.$label.'" aria-label="'.$label.'" role="img">'.$icon->toHtml().'</span>';
                }),

            Column::make('name')
                ->label(__('contacts::contacts.fields.name'))
                ->type(Column::TYPE_HTML)
                ->searchable()
                ->sortable()
                ->format(function ($name, $row) {
                    $isRead = (bool) data_get($row, 'is_read');
                    $id = data_get($row, 'uuid') ?: data_get($row, 'id');
                    $url = route('contacts.show', $id);
                    $fontClass = $isRead ? 'font-medium text-foreground' : 'font-bold text-foreground';
                    $safeName = e($name ?: '—');
                    $email = e((string) data_get($row, 'email', ''));

                    return '<div class="flex flex-col"><a href="'.$url.'" class="hover:underline text-sm '.$fontClass.'">'.$safeName.'</a><span class="text-xs text-muted-foreground">'.$email.'</span></div>';
                }),

            Column::make('subject')
                ->label(__('contacts::contacts.fields.subject'))
                ->type(Column::TYPE_HTML)
                ->searchable()
                ->sortable()
                ->format(function ($subject, $row) {
                    $isRead = (bool) data_get($row, 'is_read');
                    $id = data_get($row, 'uuid') ?: data_get($row, 'id');
                    $url = route('contacts.show', $id);
                    $fontClass = $isRead ? 'text-muted-foreground' : 'font-semibold text-foreground';
                    $safeSubject = e($subject ?: '—');

                    return '<a href="'.$url.'" class="text-sm hover:underline block max-w-xs md:max-w-md truncate '.$fontClass.'">'.$safeSubject.'</a>';
                }),

            Column::make('status')
                ->label(__('contacts::contacts.fields.status'))
                ->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'new' => ['label' => __('contacts::contacts.statuses.new'), 'color' => 'bg-amber-500/10 text-amber-600 border-amber-500/20'],
                    'in_progress' => ['label' => __('contacts::contacts.statuses.in_progress'), 'color' => 'bg-blue-500/10 text-blue-600 border-blue-500/20'],
                    'replied' => ['label' => __('contacts::contacts.statuses.replied'), 'color' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
                    'archived' => ['label' => __('contacts::contacts.statuses.archived'), 'color' => 'bg-muted text-muted-foreground border-border'],
                ]),

            Column::make('created_at')
                ->label(__('contacts::contacts.fields.date'))
                ->type(Column::TYPE_DATETIME)
                ->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->label(__('contacts::contacts.fields.status'))
                ->type(Filter::TYPE_MULTI_SELECT)
                ->options([
                    ['value' => 'new', 'label' => __('contacts::contacts.statuses.new')],
                    ['value' => 'in_progress', 'label' => __('contacts::contacts.statuses.in_progress')],
                    ['value' => 'replied', 'label' => __('contacts::contacts.statuses.replied')],
                    ['value' => 'archived', 'label' => __('contacts::contacts.statuses.archived')],
                ]),

            Filter::make('is_read')
                ->label(__('contacts::contacts.fields.is_read'))
                ->icon('eye')
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => '0', 'label' => __('contacts::contacts.filters.unread_only')],
                    ['value' => '1', 'label' => __('contacts::contacts.filters.read_only')],
                ]),
        ];
    }

    public function actions(): array
    {
        $showUrl = self::routeWithIdPlaceholder('contacts.show');
        $deleteUrl = self::routeWithIdPlaceholder('contacts.destroy');

        return [
            Action::row('view')
                ->label(__('contacts::contacts.actions.view_and_reply'))
                ->icon('eye')
                ->url($showUrl)
                ->method('get')
                ->permission('contacts.view'),

            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('contacts::contacts.messages.confirm_delete'))
                ->permission('contacts.delete'),

            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('contacts.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('contacts::contacts.messages.confirm_bulk_delete'))
                ->permission('contacts.delete'),

            Action::bulk('bulk_status_archived')
                ->label(__('contacts::contacts.statuses.archived'))
                ->icon('archive')
                ->group(__('contacts::contacts.actions.change_status'))
                ->url(route('contacts.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'archived'])
                ->permission('contacts.update'),

            Action::bulk('bulk_status_in_progress')
                ->label(__('contacts::contacts.statuses.in_progress'))
                ->icon('clock')
                ->group(__('contacts::contacts.actions.change_status'))
                ->url(route('contacts.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'in_progress'])
                ->permission('contacts.update'),

            Action::bulk('bulk_status_replied')
                ->label(__('contacts::contacts.statuses.replied'))
                ->icon('check')
                ->group(__('contacts::contacts.actions.change_status'))
                ->url(route('contacts.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'replied'])
                ->permission('contacts.update'),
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
            $out['phone'] = data_get($row, 'phone');

            return $out;
        }, $rows);
    }
}
