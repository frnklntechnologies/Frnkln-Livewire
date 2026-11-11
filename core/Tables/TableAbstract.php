<?php

namespace Frnkln\Tables;

use App\Services\SettingsService;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\Locks\EditLockManager;
use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Base class for schema-driven tables. A concrete table declares its
 * query, columns, filters, and actions; this class handles request
 * parsing (search, filter, sort, page), applies them, and produces the
 * payload rendered by <x-smart-table>.
 */
abstract class TableAbstract
{
    /** @var string Default sort expression. Prefix with `-` for descending. */
    protected string $defaultSort = '-id';

    protected int $perPage = 15;

    /** @var array<int, int> Allowed per-page sizes exposed to the frontend. */
    protected array $perPageOptions = [10, 15, 25, 50, 100];

    protected Request $request;

    /** @var array<int, Column>|null */
    protected ?array $resolvedColumns = null;

    /** @var array<int, Filter>|null */
    protected ?array $resolvedFilters = null;

    /** @var array<int, Action>|null */
    protected ?array $resolvedActions = null;

    public function __construct(?Request $request = null)
    {
        $this->request = $request ?? request();
    }

    /** Build the base Eloquent query. Called once per request. */
    abstract public function query(): Builder;

    /** @return array<int, Column> */
    abstract public function columns(): array;

    /** @return array<int, Filter> */
    public function filters(): array
    {
        return [];
    }

    /** @return array<int, Action> */
    public function actions(): array
    {
        return [];
    }

    /**
     * Optional unique identifier for this table — used by the frontend
     * to namespace its URL params when multiple tables live on one page.
     */
    public function id(): string
    {
        return class_basename(static::class);
    }

    public function toArray(): array
    {
        $paginator = $this->paginate();
        $rawItems = $paginator->items();
        $transformedRows = $this->transformRows($rawItems);
        $rowsWithLocks = $this->attachLocksToRows($transformedRows, $rawItems);

        return [
            'id' => $this->id(),
            'options' => [
                'columnVisibility' => $this->hasColumnVisibility(),
                'export' => $this->hasExport(),
                'editLock' => $this->hasEditLock(),
            ],
            'schema' => [
                'columns' => array_map(fn (Column $c) => $c->toArray(), $this->getColumns()),
                'filters' => array_map(fn (Filter $f) => $f->toArray(), $this->getFilters()),
                'actions' => array_values(array_map(
                    fn (Action $a) => $a->toArray(),
                    array_filter($this->getActions(), fn (Action $a) => $a->isAuthorized())
                )),
                'defaultSort' => $this->defaultSort,
                'perPageOptions' => $this->perPageOptions,
            ],
            'rows' => $rowsWithLocks,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'state' => [
                'search' => (string) $this->request->input('search', ''),
                'filter' => (array) $this->request->input('filter', []),
                'sort' => (string) $this->request->input('sort', $this->defaultSort),
                'page' => (int) $this->request->input('page', 1),
                'per_page' => $this->resolvePerPage(),
            ],
        ];
    }

    protected function paginate(): LengthAwarePaginator
    {
        $query = $this->query();

        $this->applySearch($query);
        $this->applyFilters($query);
        $this->applySort($query);

        return $query->paginate($this->resolvePerPage())->withQueryString();
    }

    protected function applySearch(Builder $query): void
    {
        $term = trim((string) $this->request->input('search', ''));
        if ($term === '') {
            return;
        }

        $searchable = array_values(array_filter(
            $this->getColumns(),
            fn (Column $c) => $c->isSearchable()
        ));

        if (empty($searchable)) {
            return;
        }

        $driver = $query->getConnection()->getDriverName();
        $operator = $driver === 'pgsql' ? 'ilike' : 'like';

        // Treat typed % and _ literally. Backslash is the default LIKE escape on PostgreSQL and MySQL;
        // SQLite has no default escape character, so its search keeps the wildcard behavior.
        if ($driver !== 'sqlite') {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        }

        $query->where(function (Builder $q) use ($searchable, $term, $operator) {
            foreach ($searchable as $column) {
                $colName = $column->getName();
                if (str_contains($colName, '.')) {
                    [$relation, $field] = explode('.', $colName, 2);
                    $q->orWhereHas($relation, function (Builder $rq) use ($field, $term, $operator) {
                        $rq->where($field, $operator, '%'.$term.'%');
                    });
                } else {
                    $q->orWhere($colName, $operator, '%'.$term.'%');
                }
            }
        });
    }

    protected function applyFilters(Builder $query): void
    {
        $values = (array) $this->request->input('filter', []);

        foreach ($this->getFilters() as $filter) {
            $value = $values[$filter->getName()] ?? null;
            $filter->applyTo($query, $value);
        }
    }

    protected function applySort(Builder $query): void
    {
        $sort = (string) $this->request->input('sort', $this->defaultSort);
        if ($sort === '') {
            return;
        }

        $direction = 'asc';
        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $sort = substr($sort, 1);
        }

        $sortable = array_filter(
            $this->getColumns(),
            fn (Column $c) => $c->isSortable() && $c->getName() === $sort
        );

        if (! empty($sortable) || in_array($sort, ['created_at', 'id'], true)) {
            $query->orderBy($sort, $direction);
        }
    }

    protected function resolvePerPage(): int
    {
        $requested = (int) $this->request->input('per_page', $this->perPage);

        return in_array($requested, $this->perPageOptions, true) ? $requested : $this->perPage;
    }

    /**
     * Transform a collection of Eloquent rows to a plain array suitable
     * for JSON. Applies each column's formatter and always includes the
     * primary key so the frontend can key rows and target row actions.
     */
    protected function transformRows(array $rows): array
    {
        $columns = $this->getColumns();

        return array_map(function (object $row) use ($columns) {
            $identifier = data_get($row, 'uuid') ?: data_get($row, 'id');
            $rawId = data_get($row, 'id');
            $out = [];
            foreach ($columns as $column) {
                $out[$column->getName()] = $column->resolveValue($row);
            }

            $out['id'] = $identifier;
            $out['uuid'] = data_get($row, 'uuid');
            $out['_id'] = $rawId;

            return $out;
        }, $rows);
    }

    /**
     * Attach resolved lock metadata to transformed rows.
     *
     * @param  array<int, array>  $rows
     * @param  array<int, object>  $rawItems
     * @return array<int, array>
     */
    protected function attachLocksToRows(array $rows, array $rawItems): array
    {
        if (! $this->hasEditLock() || empty($rows)) {
            return $rows;
        }

        $lockBatch = $this->resolveBatchLocks($rawItems);
        if (empty($lockBatch)) {
            return $rows;
        }

        return array_map(function (array $row) use ($lockBatch) {
            $id = $row['id'] ?? null;
            $uuid = $row['uuid'] ?? null;
            $rawId = $row['_id'] ?? null;

            $lock = null;
            if ($uuid && isset($lockBatch[(string) $uuid])) {
                $lock = $lockBatch[(string) $uuid];
            } elseif ($id && isset($lockBatch[(string) $id])) {
                $lock = $lockBatch[(string) $id];
            } elseif ($rawId && isset($lockBatch[(string) $rawId])) {
                $lock = $lockBatch[(string) $rawId];
            }

            if ($lock) {
                $row['_lock'] = $lock;
            }

            return $row;
        }, $rows);
    }

    /**
     * Whether column visibility toggling is enabled for this table.
     */
    public function hasColumnVisibility(): bool
    {
        if (property_exists($this, 'showColumnVisibility')) {
            return (bool) $this->showColumnVisibility;
        }

        if (property_exists($this, 'enableColumnVisibility')) {
            return (bool) $this->enableColumnVisibility;
        }

        return app(SettingsService::class)->bool('tables.show_column_visibility', true);
    }

    /**
     * Whether data export button is enabled for this table.
     */
    public function hasExport(): bool
    {
        if (property_exists($this, 'showExportButton')) {
            return (bool) $this->showExportButton;
        }

        if (property_exists($this, 'enableExport')) {
            return (bool) $this->enableExport;
        }

        return app(SettingsService::class)->bool('tables.show_export_button', true);
    }

    /**
     * Whether editing lock is enabled for this table.
     */
    public function hasEditLock(): bool
    {
        if (! app(EditLockManager::class)->isEnabled()) {
            return false;
        }

        return property_exists($this, 'enableEditLock') ? (bool) $this->enableEditLock : false;
    }

    /**
     * The resource type string used for editing lock keys.
     */
    public function lockResourceType(): string
    {
        if (property_exists($this, 'lockResourceType') && $this->lockResourceType) {
            return $this->lockResourceType;
        }

        return $this->id();
    }

    /**
     * Batch resolve locks for the current page rows.
     *
     * @return array<string|int, array>
     */
    protected function resolveBatchLocks(array $rows): array
    {
        if (! $this->hasEditLock() || empty($rows)) {
            return [];
        }

        $type = $this->lockResourceType();
        $ids = [];
        foreach ($rows as $row) {
            $identifier = data_get($row, 'uuid') ?: data_get($row, 'id');
            if ($identifier !== null && $identifier !== '') {
                $ids[] = (string) $identifier;
            }
            $rawId = data_get($row, 'id');
            if ($rawId !== null && $rawId !== '') {
                $ids[] = (string) $rawId;
            }
        }

        return app(EditLockManager::class)->getBatch(
            $type,
            array_values(array_unique($ids)),
            $this->request->user()
        );
    }

    /** @return array<int, Column> */
    protected function getColumns(): array
    {
        if ($this->resolvedColumns === null) {
            $columns = $this->columns();
            $this->resolvedColumns = Hook::filter("table.columns.{$this->id()}", $columns, $this);
        }

        return $this->resolvedColumns;
    }

    /** @return array<int, Filter> */
    protected function getFilters(): array
    {
        if ($this->resolvedFilters === null) {
            $filters = $this->filters();
            $this->resolvedFilters = Hook::filter("table.filters.{$this->id()}", $filters, $this);
        }

        return $this->resolvedFilters;
    }

    /** @return array<int, Action> */
    protected function getActions(): array
    {
        if ($this->resolvedActions === null) {
            $actions = $this->actions();
            $this->resolvedActions = Hook::filter("table.actions.{$this->id()}", $actions, $this);
        }

        return $this->resolvedActions;
    }

    /**
     * Build a route URL with `{id}` as a literal placeholder for frontend
     * row-action substitution. Works around Laravel 12's recursive param
     * parsing which would reject a raw `{id}` string.
     */
    protected static function routeWithIdPlaceholder(string $name, array $params = [], bool $absolute = false): string
    {
        // Find the first route parameter name that should be substituted.
        // Convention: use the first required parameter.
        $route = app('router')->getRoutes()->getByName($name);
        $paramNames = $route ? $route->parameterNames() : [];
        $placeholder = '___ID___';

        // Fill the first param with a safe placeholder
        $merged = $params;
        if (! empty($paramNames)) {
            $first = $paramNames[0];
            if (! isset($merged[$first])) {
                $merged[$first] = $placeholder;
            }
        }

        return str_replace($placeholder, '{id}', route($name, $merged, $absolute));
    }
}
