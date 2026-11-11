<?php

namespace Plugins\Blog\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Category;

class CategoriesTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'blog.categories';

    protected string $defaultSort = '-created_at';

    protected int $perPage = 15;

    public function query(): Builder
    {
        return Category::query()->withCount('posts');
    }

    public function columns(): array
    {
        return [
            Column::make('name')->label(__('blog::categories.fields.name'))->searchable()->sortable(),
            Column::make('description')->label(__('blog::categories.fields.description'))
                ->format(fn ($v) => $v ? Str::limit((string) $v, 60) : null),
            Column::make('status')->label(__('blog::categories.fields.status'))->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'published' => ['label' => __('blog::categories.statuses.published'), 'color' => 'text-green-600'],
                    'draft' => ['label' => __('blog::categories.statuses.draft'), 'color' => 'text-yellow-600'],
                ]),
            Column::make('created_at')->label(__('blog::categories.fields.date'))->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->label(__('blog::categories.fields.status'))
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => 'published', 'label' => __('blog::categories.statuses.published')],
                    ['value' => 'draft', 'label' => __('blog::categories.statuses.draft')],
                ]),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('blog.categories.edit');
        $deleteUrl = self::routeWithIdPlaceholder('blog.categories.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('blog.categories.edit'),
            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('blog.categories.delete'),
            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('blog.categories.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('blog.categories.delete'),
            Action::bulk('bulk_status_draft')
                ->label(__('blog::categories.statuses.draft'))
                ->icon('file-description')
                ->group(__('common.status'))
                ->url(route('blog.categories.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'draft'])
                ->permission('blog.categories.edit'),
            Action::bulk('bulk_status_published')
                ->label(__('blog::categories.statuses.published'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('blog.categories.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'published'])
                ->permission('blog.categories.edit'),
        ];
    }

    /**
     * Override to preserve hierarchical ordering (parents → children).
     */
    protected function paginate(): LengthAwarePaginator
    {
        $query = $this->query();
        $this->applySearch($query);
        $this->applyFilters($query);

        $all = $query->get();
        $sorted = $this->buildHierarchy($all);

        $perPage = $this->resolvePerPage();
        $page = (int) $this->request->input('page', 1);
        $slice = $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        return new Paginator(
            $slice,
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $this->request->url(), 'query' => $this->request->query()]
        );
    }

    private function buildHierarchy($categories, $parentId = null, int $depth = 0)
    {
        $result = collect();
        foreach ($categories->where('parent_id', $parentId)->sortByDesc('created_at') as $cat) {
            $cat->depth = $depth;
            $result->push($cat);
            $result = $result->merge($this->buildHierarchy($categories, $cat->id, $depth + 1));
        }

        return $result;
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
            $out['parent_id'] = $row->parent_id ?? null;
            $out['depth'] = $row->depth ?? 0;

            return $out;
        }, $rows);
    }
}
