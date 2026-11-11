<?php

namespace Frnkln\Tables\Columns;

use Closure;

/**
 * Declarative column definition consumed by TableAbstract and serialized
 * to the <x-smart-table> component as part of the schema payload.
 *
 * Fluent API — tables are defined like:
 *
 *     Column::make('title')->label('Title')->searchable()->sortable(),
 *     Column::make('status')->type('status')->options([...]),
 *     Column::make('created_at')->type('date')->format(fn($v) => $v->diffForHumans()),
 */
class Column
{
    public const TYPE_TEXT = 'text';

    public const TYPE_DATE = 'date';

    public const TYPE_DATETIME = 'datetime';

    public const TYPE_STATUS = 'status';

    public const TYPE_BOOLEAN = 'boolean';

    public const TYPE_IMAGE = 'image';

    public const TYPE_NUMBER = 'number';

    public const TYPE_BADGE = 'badge';

    public const TYPE_HTML = 'html';

    protected string $name;

    protected ?string $label = null;

    protected string $type = self::TYPE_TEXT;

    protected bool $searchable = false;

    protected bool $sortable = false;

    protected bool $hidden = false;

    protected ?Closure $formatter = null;

    protected array $options = [];

    protected ?string $width = null;

    protected ?string $align = null;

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

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function searchable(bool $value = true): static
    {
        $this->searchable = $value;

        return $this;
    }

    public function sortable(bool $value = true): static
    {
        $this->sortable = $value;

        return $this;
    }

    public function hidden(bool $value = true): static
    {
        $this->hidden = $value;

        return $this;
    }

    /**
     * Custom formatter: fn(mixed $value, object $row) => mixed. The return
     * value is sent to the frontend as-is, so it must be JSON-serializable.
     */
    public function format(Closure $formatter): static
    {
        $this->formatter = $formatter;

        return $this;
    }

    /**
     * Typed options — e.g. for status/badge columns, a map of
     * value => ['label' => ..., 'color' => ...].
     */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function width(string $width): static
    {
        $this->width = $width;

        return $this;
    }

    public function align(string $align): static
    {
        $this->align = $align;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function isSortable(): bool
    {
        return $this->sortable;
    }

    public function resolveValue(object $row): mixed
    {
        $raw = data_get($row, $this->name);

        if ($this->formatter) {
            return ($this->formatter)($raw, $row);
        }

        return $raw;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label ?? str_replace('_', ' ', ucfirst($this->name)),
            'type' => $this->type,
            'searchable' => $this->searchable,
            'sortable' => $this->sortable,
            'hidden' => $this->hidden,
            'options' => (object) $this->options,
            'width' => $this->width,
            'align' => $this->align,
        ];
    }
}
