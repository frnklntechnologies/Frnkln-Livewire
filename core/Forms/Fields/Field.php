<?php

namespace Frnkln\Forms\Fields;

/**
 * Declarative form field. Consumed by FormAbstract and serialized to the
 * <x-smart-form> component as part of the schema payload.
 *
 * Fluent API:
 *
 *     Field::make('title')->label('Title')->required()->maxLength(255)->span(12),
 *     Field::make('status')->type('select')->options([...])->default('draft'),
 *     Field::make('content')->type('rich_text')->span(12),
 *
 * Custom field types: pass a type string that the frontend's `customFields`
 * prop knows how to render. Everything not matched by a built-in type falls
 * through to the custom registry.
 */
class Field
{
    public const TYPE_TEXT = 'text';

    public const TYPE_TEXTAREA = 'textarea';

    public const TYPE_EMAIL = 'email';

    public const TYPE_PASSWORD = 'password';

    public const TYPE_NUMBER = 'number';

    public const TYPE_SELECT = 'select';

    public const TYPE_MULTI_SELECT = 'multi_select';

    public const TYPE_CHECKBOX = 'checkbox';

    public const TYPE_TOGGLE = 'toggle';

    public const TYPE_DATE = 'date';

    public const TYPE_DATETIME = 'datetime';

    public const TYPE_HIDDEN = 'hidden';

    public const TYPE_SLUG = 'slug';

    public const TYPE_RADIO = 'radio';

    public const TYPE_RANGE = 'range';

    public const TYPE_COLOR = 'color';

    public const TYPE_URL = 'url';

    public const TYPE_CURRENCY = 'currency';

    public const TYPE_PHONE = 'phone';

    public const TYPE_IMAGE = 'image';

    public const TYPE_MEDIA = 'media';

    protected string $name;

    protected ?string $label = null;

    protected string $type = self::TYPE_TEXT;

    /** @var array<int, string|object> Laravel validation rules. */
    protected array $rules = [];

    protected mixed $default = null;

    protected ?string $placeholder = null;

    protected ?string $help = null;

    protected array|\Closure $options = [];

    protected int $span = 12;

    protected bool $hidden = false;

    protected bool $disabled = false;

    protected bool $readonly = false;

    protected array $extra = [];

    /** For slug fields: name of the field to auto-slugify from. */
    protected ?string $sourceField = null;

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

    /**
     * Set validation rules. Accepts a string ("required|max:255"), an array
     * (['required', 'max:255']), or a mix including rule objects.
     */
    public function rules(string|array $rules): static
    {
        $this->rules = is_string($rules) ? explode('|', $rules) : $rules;

        return $this;
    }

    public function required(bool $value = true): static
    {
        if ($value && ! in_array('required', $this->rules, true)) {
            $this->rules[] = 'required';
        } elseif (! $value) {
            $this->rules = array_values(array_filter($this->rules, fn ($r) => $r !== 'required'));
        }

        return $this;
    }

    public function maxLength(int $max): static
    {
        $this->rules[] = "max:{$max}";

        return $this;
    }

    public function default(mixed $default): static
    {
        $this->default = $default;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function help(string $help): static
    {
        $this->help = $help;

        return $this;
    }

    /** @param array<int, array{value:mixed,label:string}>|\Closure $options */
    public function options(array|\Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    /** Grid column span on a 12-col grid. */
    public function span(int $span): static
    {
        $this->span = max(1, min(12, $span));

        return $this;
    }

    public function hidden(bool $value = true): static
    {
        $this->hidden = $value;

        return $this;
    }

    public function disabled(bool $value = true): static
    {
        $this->disabled = $value;

        return $this;
    }

    public function readonly(bool $value = true): static
    {
        $this->readonly = $value;

        return $this;
    }

    /** For slug fields, name of the source field to derive from. */
    public function from(string $sourceField): static
    {
        $this->sourceField = $sourceField;

        return $this;
    }

    /**
     * Arbitrary extra props forwarded to the frontend component — useful
     * for custom field types to carry type-specific config.
     */
    public function extra(array $extra): static
    {
        $this->extra = [...$this->extra, ...$extra];

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getDefault(): mixed
    {
        return $this->default;
    }

    /** @return array<int, string|object> */
    public function getRules(): array
    {
        return $this->rules;
    }

    public function isRequired(): bool
    {
        return in_array('required', $this->rules, true);
    }

    public function getOptions(): array
    {
        return is_callable($this->options) ? (array) call_user_func($this->options) : (array) $this->options;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label ?? str_replace('_', ' ', ucfirst($this->name)),
            'type' => $this->type,
            'required' => $this->isRequired(),
            'default' => $this->default,
            'placeholder' => $this->placeholder,
            'help' => $this->help,
            'options' => is_callable($this->options) ? call_user_func($this->options) : $this->options,
            'span' => $this->span,
            'hidden' => $this->hidden,
            'disabled' => $this->disabled,
            'readonly' => $this->readonly,
            'source' => $this->sourceField,
            'extra' => (object) $this->extra,
        ];
    }
}
