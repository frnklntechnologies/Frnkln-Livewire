<?php

namespace App\Tables;

use App\Models\Page;
use App\Models\Setting;
use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;

class PagesTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'pages';

    protected string $defaultSort = '-id';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return Page::query()->select('id', 'uuid', 'title', 'slug', 'template', 'status', 'created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('id')->hidden(),
            Column::make('title')->label(__('pages.fields.title'))->searchable()->sortable(),
            Column::make('slug')->hidden(),
            Column::make('is_homepage')->hidden()->format(fn ($v, $row) => $row->slug === null || $row->slug === '' || (string) $row->id === (string) Setting::getValue('theme.homepage_id')),
            Column::make('is_blog_page')->hidden()->format(function ($v, $row) {
                $blogPageId = Setting::getValue('blog.blog_page');

                return ! empty($blogPageId) && (string) $row->id === (string) $blogPageId;
            }),
            Column::make('template')->label(__('pages.fields.template'))->type(Column::TYPE_BADGE)
                ->options([
                    'default' => ['label' => __('pages.templates.default')],
                    'full_width' => ['label' => __('pages.templates.full_width')],
                    'without_layout' => ['label' => __('pages.templates.without_layout')],
                ]),
            Column::make('status')->label(__('pages.fields.status'))->type(Column::TYPE_STATUS)->sortable()
                ->options([
                    'published' => ['label' => __('pages.statuses.published'), 'color' => 'text-green-600'],
                    'draft' => ['label' => __('pages.statuses.draft'), 'color' => 'text-yellow-600'],
                ]),
            Column::make('created_at')->label(__('pages.fields.created_at'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->label(__('pages.fields.status'))
                ->icon('CheckmarkCircle02Icon')
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => 'published', 'label' => __('pages.statuses.published')],
                    ['value' => 'draft', 'label' => __('pages.statuses.draft')],
                ]),
            Filter::make('template')
                ->label(__('pages.fields.template'))
                ->icon('Layout2ColumnIcon')
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => 'default', 'label' => __('pages.templates.default')],
                    ['value' => 'full_width', 'label' => __('pages.templates.full_width')],
                    ['value' => 'without_layout', 'label' => __('pages.templates.without_layout')],
                ]),
        ];
    }

    public function actions(): array
    {
        $isVisualBuilderEnabled = filter_var(Setting::getValue('general.enable_visual_builder', true), FILTER_VALIDATE_BOOLEAN);
        $isVisualBuilderDefault = $isVisualBuilderEnabled && filter_var(Setting::getValue('general.default_visual_builder', false), FILTER_VALIDATE_BOOLEAN);

        $builderUrl = self::routeWithIdPlaceholder('pages.builder');
        $editUrl = self::routeWithIdPlaceholder('pages.edit');
        $deleteUrl = self::routeWithIdPlaceholder('pages.destroy');

        $rowActions = [];

        if ($isVisualBuilderDefault) {
            $rowActions[] = Action::row('builder')
                ->label(__('pages.builder.title') ?: 'Visual Builder')
                ->icon('WebDesign01Icon')
                ->url($builderUrl)
                ->method('get')
                ->permission('pages.edit');

            $rowActions[] = Action::row('edit')
                ->label(__('common.edit'))
                ->icon('PencilEdit01Icon')
                ->url($editUrl)
                ->method('get')
                ->permission('pages.edit');
        } else {
            if ($isVisualBuilderEnabled) {
                $rowActions[] = Action::row('builder')
                    ->label(__('pages.builder.title') ?: 'Visual Builder')
                    ->icon('WebDesign01Icon')
                    ->url($builderUrl)
                    ->method('get')
                    ->permission('pages.edit');
            }

            $rowActions[] = Action::row('edit')
                ->label(__('common.edit'))
                ->icon('PencilEdit01Icon')
                ->url($editUrl)
                ->method('get')
                ->permission('pages.edit');
        }

        return array_merge($rowActions, [
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('Delete02Icon')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('pages.delete'),
            Action::bulk('bulk_delete')
                ->label(__('common.delete_selected'))
                ->icon('Delete02Icon')
                ->url(route('pages.bulk-delete', [], false))
                ->method('post')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('pages.delete'),
            Action::bulk('bulk_status_published')
                ->label(__('pages.statuses.published'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('pages.bulk-update', [], false))
                ->method('post')
                ->payload(['field' => 'status', 'value' => 'published'])
                ->permission('pages.edit'),
            Action::bulk('bulk_status_draft')
                ->label(__('pages.statuses.draft'))
                ->icon('file-description')
                ->group(__('common.status'))
                ->url(route('pages.bulk-update', [], false))
                ->method('post')
                ->payload(['field' => 'status', 'value' => 'draft'])
                ->permission('pages.edit'),
        ]);
    }
}
