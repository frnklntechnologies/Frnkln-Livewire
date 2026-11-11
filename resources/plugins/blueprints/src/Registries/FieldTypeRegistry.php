<?php

namespace Plugins\Blueprints\Registries;

use Plugins\Blueprints\Contracts\FieldTypeInterface;

class FieldTypeRegistry
{
    /** Display order of field type categories; unknown categories go last, in registration order. */
    public const CATEGORY_ORDER = ['Text & Rich Content', 'Number', 'Choice', 'Date & Time', 'Media', 'Advanced'];

    /** Display order of the built-in types inside their category; other types follow in registration order. */
    public const TYPE_ORDER = [
        'text', 'textarea', 'rich_text', 'email', 'url',
        'number', 'range',
        'select', 'radio', 'checkbox', 'switch', 'color',
        'date', 'datetime',
        'media',
        'repeater',
    ];

    /** @var array<string, FieldTypeInterface> */
    protected array $types = [];

    public function register(FieldTypeInterface $fieldType): void
    {
        $this->types[$fieldType->getName()] = $fieldType;
    }

    public function get(string $name): ?FieldTypeInterface
    {
        return $this->types[$name] ?? $this->types['text'] ?? null;
    }

    public function has(string $name): bool
    {
        return isset($this->types[$name]);
    }

    /**
     * @return array<string, FieldTypeInterface>
     */
    public function all(): array
    {
        return $this->types;
    }

    /**
     * Return all field types grouped by category for UI selects.
     *
     * @return array<string, array<int, array{value: string, label: string, icon: string, category: string}>>
     */
    public function grouped(): array
    {
        $types = $this->types;
        $position = fn (string $value, array $order): int => ($index = array_search($value, $order, true)) === false ? count($order) : $index;
        uasort($types, fn (FieldTypeInterface $a, FieldTypeInterface $b): int => [
            $position($a->getCategory(), self::CATEGORY_ORDER),
            $position($a->getName(), self::TYPE_ORDER),
        ] <=> [
            $position($b->getCategory(), self::CATEGORY_ORDER),
            $position($b->getName(), self::TYPE_ORDER),
        ]);

        $grouped = [];

        foreach ($types as $type) {
            $cat = $type->getCategory();
            $catLabel = __('blueprints::field_types.categories.'.$cat);
            if ($catLabel === 'blueprints::field_types.categories.'.$cat) {
                $catLabel = __('blueprints::blueprints.field_types.categories.'.$cat);
            }
            if ($catLabel === 'blueprints::blueprints.field_types.categories.'.$cat) {
                $catLabel = $cat;
            }

            $name = $type->getName();
            $label = __('blueprints::field_types.'.$name);
            if ($label === 'blueprints::field_types.'.$name) {
                $label = __('blueprints::blueprints.field_types.'.$name);
            }
            if ($label === 'blueprints::blueprints.field_types.'.$name) {
                $label = $type->getLabel();
            }

            $grouped[$catLabel][] = [
                'value' => $name,
                'label' => $label,
                'icon' => $type->getIcon(),
                'category' => $cat,
            ];
        }

        return $grouped;
    }
}
