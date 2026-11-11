<?php

namespace Frnkln\Tables\Filters;

use Closure;

/**
 * Declarative filter for TableAbstract. Filters are exposed to the
 * frontend as part of the table schema; the selected values arrive back
 * on the request under `?filter[name]=...`.
 *
 * A filter can provide either:
 *   - a `column()`/`operator()` pair for a straight WHERE clause, or
 *   - an `apply()` closure for custom logic.
 */
class Filter
{
    public const TYPE_SELECT = 'select';

    public const TYPE_MULTI_SELECT = 'multi_select';

    public const TYPE_TEXT = 'text';

    public const TYPE_DATE = 'date';

    public const TYPE_DATE_RANGE = 'date_range';

    public const TYPE_BOOLEAN = 'boolean';

    protected string $name;

    protected ?string $label = null;

    protected ?string $icon = null;

    protected string $type = self::TYPE_SELECT;

    protected array|Closure $options = [];

    protected ?string $column = null;

    protected string $operator = '=';

    protected ?Closure $apply = null;

    protected mixed $default = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /** @param array<int, array{value:mixed,label:string,color?:string}>|Closure $options */
    public function options(array|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function column(string $column): static
    {
        $this->column = $column;

        return $this;
    }

    public function operator(string $operator): static
    {
        $this->operator = $operator;

        return $this;
    }

    public function apply(Closure $apply): static
    {
        $this->apply = $apply;

        return $this;
    }

    public function default(mixed $default): static
    {
        $this->default = $default;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Apply this filter to the query builder, given a value from the request.
     */
    public function applyTo(mixed $query, mixed $value): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }

        if (is_array($value)) {
            $value = array_values(array_filter($value, fn ($v) => $v !== null && $v !== ''));
            if (empty($value)) {
                return;
            }
        }

        if ($this->apply) {
            ($this->apply)($query, $value);

            return;
        }

        $column = $this->column ?? $this->name;

        match ($this->type) {
            self::TYPE_MULTI_SELECT => $query->whereIn($column, is_array($value) ? $value : explode(',', (string) $value)),
            self::TYPE_DATE_RANGE => $this->applyDateRange($query, $column, $value),
            self::TYPE_BOOLEAN => $query->where($column, (bool) $value),
            default => is_array($value)
                ? $query->whereIn($column, $value)
                : (str_contains((string) $value, ',')
                    ? $query->whereIn($column, array_filter(explode(',', (string) $value), fn ($v) => $v !== ''))
                    : $query->where($column, $this->operator, $value)),
        };
    }

    protected function applyDateRange(mixed $query, string $column, mixed $value): void
    {
        if (! is_array($value)) {
            return;
        }
        if (! empty($value['from'])) {
            $query->whereDate($column, '>=', $value['from']);
        }
        if (! empty($value['to'])) {
            $query->whereDate($column, '<=', $value['to']);
        }
    }

    public function getOptions(): array
    {
        $resolved = value($this->options);

        if (! is_array($resolved)) {
            return [];
        }

        $normalized = [];
        foreach ($resolved as $key => $item) {
            if (is_array($item) && isset($item['value'], $item['label'])) {
                $normalized[] = $item;
            } elseif (is_array($item) && isset($item['label'])) {
                $normalized[] = array_merge(['value' => $key], $item);
            } else {
                $normalized[] = [
                    'value' => (string) $key,
                    'label' => (string) $item,
                ];
            }
        }

        return $normalized;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label ?? str_replace('_', ' ', ucfirst($this->name)),
            'type' => $this->type,
            'icon' => $this->icon,
            'options' => $this->getOptions(),
            'default' => $this->default,
        ];
    }
}
