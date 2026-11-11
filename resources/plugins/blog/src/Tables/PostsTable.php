<?php

namespace Plugins\Blog\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;

class PostsTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'blog.posts';

    protected string $defaultSort = '-created_at';

    protected int $perPage = 10;

    /** When set, only posts linked to this category are listed (category edit page). */
    protected ?int $categoryId = null;

    /**
     * Limit the table to the posts of one category.
     */
    public function forCategory(Category $category): static
    {
        $this->categoryId = $category->id;

        return $this;
    }

    public function id(): string
    {
        return $this->categoryId === null ? parent::id() : 'CategoryPostsTable';
    }

    public function query(): Builder
    {
        return Post::query()
            ->with(['author', 'categories', 'tags'])
            ->when($this->categoryId !== null, fn (Builder $query) => $query->whereHas(
                'categories',
                fn (Builder $categories) => $categories->where('blog_categories.id', $this->categoryId),
            ));
    }

    public function columns(): array
    {
        return [
            Column::make('image')->label(__('blog::posts.fields.image'))->type(Column::TYPE_IMAGE),
            Column::make('title')->label(__('blog::posts.fields.title'))->searchable()->sortable(),
            Column::make('author_name')->label(__('blog::posts.fields.author'))
                ->format(fn ($v, $row) => $row->author?->name ?? '—'),
            Column::make('categories_list')->label(__('blog::posts.fields.categories'))
                ->format(fn ($v, $row) => $row->categories->pluck('name')->toArray()),
            Column::make('status')->label(__('blog::posts.fields.status'))->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'published' => ['label' => __('blog::posts.statuses.published'), 'color' => 'text-green-600'],
                    'draft' => ['label' => __('blog::posts.statuses.draft'), 'color' => 'text-yellow-600'],
                    'scheduled' => ['label' => __('blog::posts.statuses.scheduled'), 'color' => 'text-blue-600'],
                    'archived' => ['label' => __('blog::posts.statuses.archived'), 'color' => 'text-gray-400'],
                ]),
            Column::make('created_at')->label(__('blog::posts.fields.date'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->label(__('blog::posts.fields.status'))
                ->type(Filter::TYPE_MULTI_SELECT)
                ->options([
                    ['value' => 'published', 'label' => __('blog::posts.statuses.published')],
                    ['value' => 'draft', 'label' => __('blog::posts.statuses.draft')],
                    ['value' => 'scheduled', 'label' => __('blog::posts.statuses.scheduled')],
                    ['value' => 'archived', 'label' => __('blog::posts.statuses.archived')],
                ]),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('blog.posts.edit');
        $deleteUrl = self::routeWithIdPlaceholder('blog.posts.destroy');

        return [
            Action::row('edit')
                ->label(__('blog::posts.actions.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('blog.posts.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('blog.posts.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('blog.posts.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('blog.posts.delete'),
            Action::bulk('bulk_status_draft')
                ->label(__('blog::posts.statuses.draft'))
                ->icon('file-description')
                ->group(__('common.status'))
                ->url(route('blog.posts.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'draft'])
                ->permission('blog.posts.edit'),
            Action::bulk('bulk_status_published')
                ->label(__('blog::posts.statuses.published'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('blog.posts.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'published'])
                ->permission('blog.posts.edit'),
            Action::bulk('bulk_status_archived')
                ->label(__('blog::posts.statuses.archived'))
                ->icon('archive')
                ->group(__('common.status'))
                ->url(route('blog.posts.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'archived'])
                ->permission('blog.posts.edit'),
        ];
    }

    /**
     * Extend the base row transform to include extra relation data
     * for the frontend renderers.
     */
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

            // Extra data for custom renderers
            $out['author'] = $row->author ? [
                'name' => $row->author->name,
                'email' => $row->author->email,
                'avatar' => $row->author->avatar,
                'created_at' => $row->author->created_at?->toISOString(),
            ] : null;
            $out['categories'] = $row->categories->map(fn ($c) => ['id' => $c->uuid ?: $c->id, 'name' => $c->name])->toArray();
            $out['schedule_post'] = $row->schedule_post;

            return $out;
        }, $rows);
    }
}
