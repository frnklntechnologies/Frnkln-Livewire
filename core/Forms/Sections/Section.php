<?php

namespace Frnkln\Forms\Sections;

use Frnkln\Forms\Fields\Field;

/**
 * A visual grouping of form fields. Sections map to Cards on the frontend
 * and can be placed in the main column or the sidebar. Collapsible sections
 * render with an accordion toggle.
 *
 * Sections own a list of Fields; the fields within a section are laid out
 * on a 12-column grid using each field's `span()`.
 */
class Section
{
    public const PLACEMENT_MAIN = 'main';

    public const PLACEMENT_SIDEBAR = 'sidebar';

    protected string $name;

    protected ?string $title = null;

    protected ?string $description = null;

    protected ?string $icon = null;

    /** @var array<int, Field> */
    protected array $fields = [];

    protected string $placement = self::PLACEMENT_MAIN;

    protected bool $collapsible = false;

    protected bool $collapsed = false;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Hugeicons name shown in the section card header (and in tabs built from sections).
     */
    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @param array<int, Field> $fields */
    public function fields(array $fields): static
    {
        $this->fields = $fields;

        return $this;
    }

    public function placement(string $placement): static
    {
        $this->placement = $placement;

        return $this;
    }

    public function sidebar(): static
    {
        return $this->placement(self::PLACEMENT_SIDEBAR);
    }

    public function collapsible(bool $value = true, bool $collapsed = false): static
    {
        $this->collapsible = $value;
        $this->collapsed = $collapsed;

        return $this;
    }

    /** @return array<int, Field> */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'title' => $this->title,
            'description' => $this->description,
            'icon' => $this->icon,
            'placement' => $this->placement,
            'collapsible' => $this->collapsible,
            'collapsed' => $this->collapsed,
            'fields' => array_map(fn (Field $f) => $f->toArray(), $this->fields),
        ];
    }
}
