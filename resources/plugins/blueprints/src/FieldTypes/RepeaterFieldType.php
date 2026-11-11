<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class RepeaterFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'repeater';
    }

    public function getLabel(): string
    {
        return 'Repeater';
    }

    public function getCategory(): string
    {
        return 'Advanced';
    }

    public function getIcon(): string
    {
        return 'IconListDetails';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'array';

        return $rules;
    }

    public function serialize(mixed $value, BlueprintField $field): ?string
    {
        if (empty($value) || ! is_array($value)) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function deserialize(?string $raw, BlueprintField $field): mixed
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    }
}
